import { chromium } from 'playwright';

const BASE_URL = (process.env.BASE_URL || 'http://127.0.0.1:8000').replace(/\/$/, '');
const CONCURRENCY = Math.max(1, parseInt(process.env.CONCURRENCY || '4', 10));
const REQUESTS_PER_ROUTE = Math.max(1, parseInt(process.env.REQUESTS_PER_ROUTE || '12', 10));
const MAX_P95_MS = parseFloat(process.env.MAX_P95_MS || '2000');
const MAX_ERROR_RATE = parseFloat(process.env.MAX_ERROR_RATE || '0.02');
const EMAIL = process.env.TEST_ADMIN_EMAIL || '';
const PASSWORD = process.env.TEST_ADMIN_PASSWORD || '';

if (!EMAIL || !PASSWORD) {
    console.error('[LOAD] Set TEST_ADMIN_EMAIL and TEST_ADMIN_PASSWORD env vars before running.');
    process.exit(2);
}

async function authenticate() {
    const browser = await chromium.launch({ headless: true });
    try {
        const context = await browser.newContext();
        const page = await context.newPage();
        await page.goto(`${BASE_URL}/login`, { waitUntil: 'domcontentloaded' });
        await page.waitForSelector('input[type="email"], input[name="email"]', { timeout: 10000 });
        await page.fill('input[type="email"], input[name="email"]', EMAIL);
        await page.fill('input[type="password"], input[name="password"]', PASSWORD);
        await Promise.all([
            page.waitForURL((url) => !url.pathname.endsWith('/login'), { timeout: 15000 }),
            page.click('button[type="submit"]'),
        ]);
        const cookies = await context.cookies();
        if (cookies.length === 0) {
            throw new Error('No session cookies captured after login');
        }
        return cookies.map((c) => `${c.name}=${c.value}`).join('; ');
    } finally {
        await browser.close();
    }
}

function percentile(sorted, p) {
    if (sorted.length === 0) return 0;
    const idx = Math.min(sorted.length - 1, Math.ceil((p / 100) * sorted.length) - 1);
    return sorted[idx];
}

async function runRouteLoad(path, cookieHeader) {
    const latencies = [];
    let okCount = 0;
    let errCount = 0;
    let nextIdx = 0;

    const startedAt = performance.now();

    async function worker() {
        while (true) {
            const idx = nextIdx++;
            if (idx >= REQUESTS_PER_ROUTE) break;

            const t0 = performance.now();
            try {
                const res = await fetch(`${BASE_URL}${path}`, {
                    headers: { Cookie: cookieHeader },
                    redirect: 'manual',
                });
                await res.arrayBuffer();
                const dt = performance.now() - t0;
                latencies.push(dt);
                if (res.status >= 200 && res.status < 400) {
                    okCount++;
                } else {
                    errCount++;
                }
            } catch {
                latencies.push(performance.now() - t0);
                errCount++;
            }
        }
    }

    await Promise.all(Array.from({ length: CONCURRENCY }, () => worker()));
    const totalSec = (performance.now() - startedAt) / 1000;

    latencies.sort((a, b) => a - b);
    const avg = latencies.reduce((a, b) => a + b, 0) / Math.max(1, latencies.length);

    return {
        path,
        total: REQUESTS_PER_ROUTE,
        ok: okCount,
        err: errCount,
        rps: REQUESTS_PER_ROUTE / Math.max(0.001, totalSec),
        avgMs: avg,
        p50Ms: percentile(latencies, 50),
        p95Ms: percentile(latencies, 95),
        p99Ms: percentile(latencies, 99),
    };
}

async function main() {
    try {
        const probe = await fetch(`${BASE_URL}/login`, { redirect: 'manual' });
        if (probe.status >= 500) throw new Error(`HTTP ${probe.status}`);
    } catch {
        console.error(`[LOAD] Server not reachable at ${BASE_URL}. Start Laravel server first (php artisan serve).`);
        process.exit(2);
    }

    const cookieHeader = await authenticate();
    const routes = [
        '/dashboard',
        '/kols',
        '/campaigns',
        '/campaigns/pipeline',
        '/videos/reviews',
        '/videos/tracker',
        '/analytics/llm-audit',
    ];

    console.log(`Load Test -> ${BASE_URL} | Concurrency=${CONCURRENCY} | Requests/Route=${REQUESTS_PER_ROUTE}\n`);
    const results = [];

    for (const route of routes) {
        const stats = await runRouteLoad(route, cookieHeader);
        results.push(stats);
        console.log(
            `${stats.path.padEnd(24)} | OK ${String(stats.ok).padStart(3)}/${stats.total} | ` +
            `RPS ${stats.rps.toFixed(1).padStart(5)} | avg ${stats.avgMs.toFixed(0).padStart(4)}ms | ` +
            `p50 ${stats.p50Ms.toFixed(0).padStart(4)}ms | p95 ${stats.p95Ms.toFixed(0).padStart(4)}ms | p99 ${stats.p99Ms.toFixed(0).padStart(4)}ms`
        );
    }

    const totalReq = results.reduce((s, r) => s + r.total, 0);
    const totalErr = results.reduce((s, r) => s + r.err, 0);
    const worstP95 = Math.max(...results.map((r) => r.p95Ms));
    const errRate = totalErr / Math.max(1, totalReq);

    console.log(`\nSummary: Total=${totalReq}, Errors=${totalErr} (${(errRate * 100).toFixed(2)}%), Worst p95=${worstP95.toFixed(0)}ms`);

    if (errRate > MAX_ERROR_RATE) {
        console.error(`[LOAD FAIL] Error rate ${(errRate * 100).toFixed(2)}% exceeds threshold ${(MAX_ERROR_RATE * 100).toFixed(2)}%`);
        process.exit(1);
    }
    if (worstP95 > MAX_P95_MS) {
        console.error(`[LOAD FAIL] Worst p95 ${worstP95.toFixed(0)}ms exceeds threshold ${MAX_P95_MS}ms`);
        process.exit(1);
    }

    console.log('PERFORMANCE / LOAD TEST PASSED.');
}

main().catch((err) => {
    console.error(`\n[LOAD FAIL] ${err.message}`);
    process.exit(1);
});
