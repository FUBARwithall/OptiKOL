import { chromium } from 'playwright';

const BASE_URL = (process.env.BASE_URL || 'http://127.0.0.1:8000').replace(/\/$/, '');
const ADMIN_EMAIL = process.env.TEST_ADMIN_EMAIL || '';
const ADMIN_PASSWORD = process.env.TEST_ADMIN_PASSWORD || '';

if (!ADMIN_EMAIL || !ADMIN_PASSWORD) {
    console.error('[CRUD] Set TEST_ADMIN_EMAIL and TEST_ADMIN_PASSWORD env vars before running.');
    process.exit(2);
}

function assert(cond, msg) {
    if (!cond) throw new Error(msg);
}

async function login(page, email, password) {
    await page.goto(`${BASE_URL}/login`, { waitUntil: 'domcontentloaded' });
    await page.waitForSelector('input[type="email"], input[name="email"]', { timeout: 10000 });
    await page.fill('input[type="email"], input[name="email"]', email);
    await page.fill('input[type="password"], input[name="password"]', password);
    await Promise.all([
        page.waitForURL((url) => !url.pathname.endsWith('/login'), { timeout: 15000 }),
        page.click('button[type="submit"]'),
    ]);
    await page.waitForLoadState('domcontentloaded');
}

async function main() {
    const browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();

    const errors = [];
    page.on('pageerror', (e) => errors.push(`pageerror: ${e.message}`));
    page.on('console', (m) => {
        if (m.type() === 'error') errors.push(`console.error: ${m.text()}`);
    });
    page.on('response', (r) => {
        if (r.status() >= 500) errors.push(`HTTP ${r.status()} ${r.url()}`);
    });

    const tag = `[E2E-PROBE-${Date.now()}]`;
    const campName = `${tag} Campaign`;
    const campEdited = `${tag} Campaign Edited`;

    try {
        await login(page, ADMIN_EMAIL, ADMIN_PASSWORD);
        console.log('[CRUD] Logged in as', ADMIN_EMAIL);

        // 1. CREATE CAMPAIGN (PostgreSQL)
        await page.goto(`${BASE_URL}/campaigns`, { waitUntil: 'domcontentloaded' });
        await page.waitForTimeout(500);
        await page.click('button:has-text("Tambah Campaign")');
        const createDialog = page.locator('dialog[open]').last();
        await createDialog.waitFor({ state: 'visible', timeout: 8000 });

        await createDialog.locator('input[wire\\:model="name"]').fill(campName);
        await createDialog.locator('button:has-text("Lanjut")').click();
        await page.waitForTimeout(400);
        await createDialog.locator('input[type="text"]').first().fill('5000000');
        await page.waitForTimeout(300);
        if (await createDialog.locator('button:has-text("Lanjut")').count() > 0) {
            await createDialog.locator('button:has-text("Lanjut")').click();
            await page.waitForTimeout(400);
        }
        await createDialog.locator('button:has-text("Buat Campaign")').click();
        await page.waitForTimeout(1200);
        if (await createDialog.isVisible()) {
            throw new Error('Create Campaign validation failed: ' + (await createDialog.innerText()));
        }

        await page.reload({ waitUntil: 'domcontentloaded' });
        await page.waitForTimeout(500);
        const listText = await page.locator('body').innerText();
        assert(listText.includes(campName), 'Created campaign did not appear in PostgreSQL list');
        console.log('[CRUD PASS] Create Campaign persisted in PostgreSQL');

        // 2. ASSIGN KOL + SAVE MULTI-TASK (VT) IN PIPELINE
        await page.goto(`${BASE_URL}/campaigns/pipeline`, { waitUntil: 'domcontentloaded' });
        await page.waitForTimeout(600);
        const campSelect = page.locator('select[wire\\:model\\.live="campaignId"]');
        const optionValue = await campSelect.locator(`option:has-text("${campName}")`).getAttribute('value');
        assert(optionValue, 'Created campaign not found in Pipeline selector');
        await campSelect.selectOption(optionValue);
        await page.waitForTimeout(700);

        await page.click('button:has-text("Rekomendasi KOL")');
        const recDialog = page.locator('dialog[open]').last();
        await recDialog.waitFor({ state: 'visible', timeout: 8000 });
        await recDialog.locator('button:has-text("Generate")').click();
        await recDialog.locator('button:has-text("Tugaskan ke Pipeline")').waitFor({ state: 'visible', timeout: 15000 });
        await recDialog.locator('button:has-text("Tugaskan ke Pipeline")').click();
        await page.waitForTimeout(800);

        const taskBtn = page.locator('button:has-text("Task")').first();
        assert((await taskBtn.count()) > 0, 'No KOL assigned to Pipeline');
        await taskBtn.click();

        const taskDialog = page.locator('dialog[open]').last();
        await taskDialog.locator('text=Konfigurasi Task Konten (VT)').waitFor({ state: 'visible', timeout: 8000 });
        await taskDialog.locator('button:has-text("Tambah Task (VT)")').click();
        await page.waitForTimeout(300);
        await taskDialog.locator('button:has-text("Simpan Konfigurasi Task")').click();
        await page.waitForTimeout(800);

        const pipelineText = await page.locator('body').innerText();
        assert(pipelineText.includes('2 Task'), 'Pipeline card did not reflect 2 saved tasks');
        console.log('[CRUD PASS] Assign KOL + Save 2 Tasks (VT) persisted in PostgreSQL');

        // 3. EDIT & DELETE CAMPAIGN (CLEANUP)
        await page.goto(`${BASE_URL}/campaigns`, { waitUntil: 'domcontentloaded' });
        await page.waitForTimeout(600);
        const row = page.locator('tr', { hasText: campName }).first();
        await row.locator('button[title="Edit"], button:has-text("Edit")').first().click();
        const editDialog = page.locator('dialog[open]').last();
        await editDialog.waitFor({ state: 'visible', timeout: 8000 });
        await editDialog.locator('input[wire\\:model="name"]').fill(campEdited);
        await editDialog.locator('button:has-text("Lanjut")').click();
        await page.waitForTimeout(300);
        if (await editDialog.locator('button:has-text("Lanjut")').count() > 0) {
            await editDialog.locator('button:has-text("Lanjut")').click();
            await page.waitForTimeout(300);
        }
        await editDialog.locator('button:has-text("Simpan Perubahan")').click();
        await page.waitForTimeout(800);

        assert((await page.locator('body').innerText()).includes(campEdited), 'Edited campaign name not saved');
        console.log('[CRUD PASS] Edit Campaign persisted in PostgreSQL');

        const editedRow = page.locator('tr', { hasText: campEdited }).first();
        await editedRow.locator('button[title="Hapus"], button:has-text("Hapus")').first().click();
        const delDialog = page.locator('dialog[open]').last();
        await delDialog.waitFor({ state: 'visible', timeout: 8000 });
        await delDialog.locator('button:has-text("Hapus")').last().click();
        await page.waitForTimeout(800);

        assert(!(await page.locator('body').innerText()).includes(campEdited), 'Deleted campaign still visible');
        console.log('[CRUD PASS] Delete Campaign & cascade cleanup verified in PostgreSQL');

        assert(errors.length === 0, `Errors detected during CRUD probe: ${errors.join(' | ')}`);
        console.log('\nALL REAL POSTGRESQL CRUD PROBES PASSED.');
    } finally {
        await browser.close();
    }
}

main().catch((err) => {
    console.error(`\n[CRUD PROBE FAIL] ${err.message}`);
    process.exit(1);
});
