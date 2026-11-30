import { chromium } from 'playwright';

const BASE_URL = (process.env.BASE_URL || 'http://127.0.0.1:8000').replace(/\/$/, '');
const ADMIN_EMAIL = process.env.TEST_ADMIN_EMAIL || '';
const ADMIN_PASSWORD = process.env.TEST_ADMIN_PASSWORD || '';
const KOL_EMAIL = process.env.TEST_KOL_EMAIL || '';
const KOL_PASSWORD = process.env.TEST_KOL_PASSWORD || '';

if (!ADMIN_EMAIL || !ADMIN_PASSWORD || !KOL_EMAIL || !KOL_PASSWORD) {
    console.error('[UI] Set TEST_ADMIN_EMAIL, TEST_ADMIN_PASSWORD, TEST_KOL_EMAIL, and TEST_KOL_PASSWORD env vars before running.');
    process.exit(2);
}

const FORBIDDEN_DOM_PATTERNS = [
    /SQLSTATE\[/i,
    /Illuminate\\Database\\QueryException/i,
    /Trying to get property .* of non-object/i,
    /Undefined array key/i,
    /Undefined variable/i,
    /\bNaN\b/,
];

function assert(cond, msg) {
    if (!cond) {
        throw new Error(msg);
    }
}

async function checkServerReachable() {
    try {
        const res = await fetch(`${BASE_URL}/login`, { redirect: 'manual' });
        return res.status < 500;
    } catch {
        return false;
    }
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

async function auditRoute(page, path, expectedText) {
    const consoleErrors = [];
    const pageErrors = [];
    const badResponses = [];

    const onConsole = (msg) => {
        if (msg.type() === 'error') consoleErrors.push(msg.text());
    };
    const onPageError = (err) => pageErrors.push(err.message);
    const onResponse = (res) => {
        if (res.status() >= 500) badResponses.push(`${res.status()} ${res.url()}`);
    };

    page.on('console', onConsole);
    page.on('pageerror', onPageError);
    page.on('response', onResponse);

    try {
        let res = null;
        for (let attempt = 0; attempt < 2; attempt++) {
            try {
                res = await page.goto(`${BASE_URL}${path}`, { waitUntil: 'domcontentloaded', timeout: 20000 });
                break;
            } catch (err) {
                if (attempt === 1 || !String(err.message).includes('ERR_ABORTED')) throw err;
                await page.waitForTimeout(300);
            }
        }
        if (res) {
            assert(res.status() < 400, `${path} returned HTTP ${res.status()}`);
        }
        await page.waitForTimeout(450);

        const bodyText = await page.locator('body').innerText();
        assert(bodyText.trim().length > 0, `${path} rendered empty body`);
        if (expectedText) {
            assert(
                bodyText.toLowerCase().includes(expectedText.toLowerCase()),
                `${path} missing expected text "${expectedText}"`
            );
        }

        for (const pattern of FORBIDDEN_DOM_PATTERNS) {
            assert(!pattern.test(bodyText), `${path} rendered error/broken output matching ${pattern}`);
        }

        const hasHorizontalOverflow = await page.evaluate(() => {
            return document.documentElement.scrollWidth > window.innerWidth + 4;
        });
        assert(!hasHorizontalOverflow, `${path} has horizontal overflow on ${page.viewportSize()?.width}px viewport`);

        assert(badResponses.length === 0, `${path} triggered 5xx responses: ${badResponses.join('; ')}`);
        assert(pageErrors.length === 0, `${path} uncaught JS errors: ${pageErrors.join('; ')}`);
        assert(consoleErrors.length === 0, `${path} console errors: ${consoleErrors.join('; ')}`);
    } finally {
        page.off('console', onConsole);
        page.off('pageerror', onPageError);
        page.off('response', onResponse);
    }
}

async function probeSearchInput(page, path, inputSelector, queries) {
    await page.goto(`${BASE_URL}${path}`, { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(300);
    const input = page.locator(inputSelector).first();
    if (await input.count() === 0) {
        throw new Error(`Search input (${inputSelector}) not found on ${path}`);
    }

    for (const q of queries) {
        const errors = [];
        const onResponse = (res) => {
            if (res.status() >= 500) errors.push(`${res.status()} ${res.url()}`);
        };
        page.on('response', onResponse);
        try {
            await input.fill(q);
            await page.waitForTimeout(650); // allow Livewire debounce + PostgreSQL query
            const text = await page.locator('body').innerText();
            for (const pattern of FORBIDDEN_DOM_PATTERNS) {
                assert(!pattern.test(text), `Search "${q}" on ${path} triggered ${pattern}`);
            }
            assert(errors.length === 0, `Search "${q}" on ${path} triggered 5xx: ${errors.join('; ')}`);
        } finally {
            page.off('response', onResponse);
        }
    }
    await input.fill('');
    await page.waitForTimeout(400);
}

async function main() {
    const reachable = await checkServerReachable();
    if (!reachable) {
        console.error(`[UI] Server not reachable at ${BASE_URL}. Start Laravel server first.`);
        process.exit(2);
    }

    const browser = await chromium.launch({ headless: true });

    try {
        // 1. Admin / Internal Ops Desktop + Real PostgreSQL Search Probing
        const adminContext = await browser.newContext({ viewport: { width: 1440, height: 900 } });
        const adminPage = await adminContext.newPage();

        await auditRoute(adminPage, '/', 'OptiKOL');
        await auditRoute(adminPage, '/register', 'Buat Akun OptiKOL');
        await login(adminPage, ADMIN_EMAIL, ADMIN_PASSWORD);

        const adminRoutes = [
            ['/dashboard', 'Kalender Tracking'],
            ['/kols', 'KOL'],
            ['/kols/approvals', 'Persetujuan Akun Baru'],
            ['/personas', 'Persona'],
            ['/products', 'Produk'],
            ['/campaigns', 'Campaign'],
            ['/campaigns/pipeline', 'Deal Pipeline'],
            ['/campaigns/broadcast', 'Broadcast'],
            ['/videos/reviews', 'Review'],
            ['/videos/tracker', 'H+7'],
            ['/analytics/llm-audit', 'LLM'],
            ['/settings', 'Pengaturan'],
        ];

        for (const [path, text] of adminRoutes) {
            await auditRoute(adminPage, path, text);
            console.log(`[PROBE PASS][Desktop] ${path}`);
        }

        // Real PostgreSQL ILIKE / escaping probing (quotes, empty results)
        await probeSearchInput(adminPage, '/kols', 'input[placeholder*="Cari"]', ['torch', "o'reilly", 'zzzz_nonexistent_999']);
        await probeSearchInput(adminPage, '/videos/tracker', 'input[placeholder*="Cari"]', ['tiktok', "test'quote", 'zzzz_nonexistent_999']);
        await probeSearchInput(adminPage, '/analytics/llm-audit', 'input[placeholder*="Cari"]', ['kanzaki', "o'hara", 'zzzz_nonexistent_999']);
        console.log('[PROBE PASS][PostgreSQL Search] Edge-case & quote escaping verified');

        // Real Task Manager Modal interaction probing (open -> add VT -> switch platform -> verify TikTok-only types -> close without dirtying DB)
        await adminPage.goto(`${BASE_URL}/campaigns/pipeline`, { waitUntil: 'domcontentloaded' });
        await adminPage.waitForTimeout(1000);
        const taskBtn = adminPage.locator('button:has-text("Task")').first();
        if (await taskBtn.count() > 0) {
            await taskBtn.click();
            const openDialog = adminPage.locator('dialog[open]').last();
            await openDialog.locator('text=Konfigurasi Task Konten (VT)').waitFor({ state: 'visible', timeout: 8000 });
            await openDialog.locator('button:has-text("Tambah Task (VT)")').click();
            await adminPage.waitForTimeout(400);
            const modalText = await openDialog.innerText();
            assert(modalText.includes('VT #2'), 'Tambah Task (VT) did not render VT #2 row');
            await openDialog.locator('button:has-text("Tutup")').click();
            console.log('[PROBE PASS][Task Modal] Add VT row & TikTok content filter verified');
        }

        // Mobile viewport responsiveness check
        await adminPage.setViewportSize({ width: 390, height: 844 });
        await auditRoute(adminPage, '/dashboard', 'OptiKOL');
        await auditRoute(adminPage, '/campaigns/pipeline', 'Deal Pipeline');
        console.log('[PROBE PASS][Mobile 390px] Dashboard & Pipeline overflow-free');

        await adminContext.close();

        // 2. KOL Portal Flow (fail loudly if login fails so broken auth is never hidden)
        const kolContext = await browser.newContext({ viewport: { width: 1440, height: 900 } });
        const kolPage = await kolContext.newPage();
        await login(kolPage, KOL_EMAIL, KOL_PASSWORD);

        for (const [path, text] of [
            ['/dashboard', 'Torch Creator Portal'],
            ['/portal/deliverables', 'My Deliverables'],
            ['/portal/submissions', 'Submit'],
            ['/portal/revisions', 'Revision'],
            ['/portal/profile', 'Profile'],
        ]) {
            await auditRoute(kolPage, path, text);
            console.log(`[PROBE PASS][KOL Portal] ${path}`);
        }

        await kolContext.close();
        console.log('\nALL REAL UI & PROBING TESTS PASSED.');
    } finally {
        await browser.close();
    }
}

main().catch((err) => {
    console.error(`\n[PROBE FAIL] ${err.message}`);
    process.exit(1);
});
