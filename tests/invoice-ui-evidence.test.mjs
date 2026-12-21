import test from 'node:test';
import assert from 'node:assert/strict';
import { spawn, execFileSync } from 'node:child_process';
import { mkdtempSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';

const enabled = process.env.CLINICOS_INVOICE_EVIDENCE === '1';

test('invoice UI evidence screenshots', { skip: !enabled, timeout: 600000 }, async () => {
    const { DatabaseSync } = await import('node:sqlite');
    const directory = resolve(import.meta.dirname, '..', 'docs', 'evidence', 'day1');
    mkdirSync(directory, { recursive: true });

    const tmp = mkdtempSync(join(tmpdir(), 'clinicos-invoice-evidence-'));
    const database = join(tmp, 'testing.sqlite');
    const root = resolve(import.meta.dirname, '..');
    const baseUrl = 'http://127.0.0.1:18948';
    const env = {
        ...process.env,
        APP_ENV: 'local', APP_DEBUG: 'false', APP_URL: baseUrl,
        LARAVEL_STORAGE_PATH: join(tmp, 'storage'),
        APP_CONFIG_CACHE: join(tmp, 'config.php'), APP_ROUTES_CACHE: join(tmp, 'routes.php'),
        DB_CONNECTION: 'sqlite', DB_DATABASE: database, DB_URL: '', QUEUE_CONNECTION: 'sync',
        BROADCAST_CONNECTION: 'null', CACHE_STORE: 'array', SESSION_DRIVER: 'database',
        SESSION_DOMAIN: 'null', SESSION_SECURE_COOKIE: 'false', MAIL_MAILER: 'array',
    };
    for (const path of ['framework/views', 'framework/cache', 'framework/sessions', 'logs', 'app/private', 'app/public']) {
        mkdirSync(join(env.LARAVEL_STORAGE_PATH, path), { recursive: true });
    }

    const php = ['-d', 'opcache.enable=0', '-d', 'opcache.enable_cli=0', '-d', 'variables_order=EGPCS', '-d', 'extension=pdo_sqlite', '-d', 'extension=sqlite3', '-d', 'extension=gd'];
    const phpBinary = process.env.PHP_BINARY || 'php';
    execFileSync(phpBinary, [...php, 'artisan', 'migrate', '--force', '--no-interaction'], { cwd: root, env, stdio: 'pipe' });
    execFileSync(phpBinary, [...php, 'artisan', 'db:seed', '--class=DemoSeeder', '--force', '--no-interaction'], { cwd: root, env, stdio: 'pipe' });

    const server = spawn(phpBinary, [...php, '-S', '127.0.0.1:18948', join(root, 'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')], { cwd: join(root, 'public'), env, stdio: ['ignore', 'ignore', 'pipe'] });
    const chrome = spawn(process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe', [
        '--headless=new', '--disable-gpu', '--no-first-run', '--remote-debugging-port=0', `--user-data-dir=${join(tmp, 'chrome')}`, 'about:blank',
    ], { stdio: ['ignore', 'ignore', 'pipe'] });

    const sql = new DatabaseSync(database);
    let socket;
    try {
        await new Promise(resolveStarted => setTimeout(resolveStarted, 750));

        const endpoint = await new Promise((resolveEndpoint, reject) => {
            const timeout = setTimeout(() => reject(new Error('Chrome tidak dapat dimulai')), 15000);
            chrome.stderr.on('data', chunk => {
                const match = chunk.toString().match(/DevTools listening on (ws:\/\/[^\s]+)/);
                if (match) { clearTimeout(timeout); resolveEndpoint(match[1]); }
            });
        });
        const targets = await (await fetch(`http://${new URL(endpoint).host}/json/list`)).json();
        socket = new WebSocket(targets.find(target => target.type === 'page').webSocketDebuggerUrl);
        await new Promise(resolveOpen => socket.addEventListener('open', resolveOpen, { once: true }));

        let nextId = 0;
        const pending = new Map();
        socket.addEventListener('message', event => {
            const message = JSON.parse(event.data);
            if (message.id && pending.has(message.id)) {
                const { resolve, reject } = pending.get(message.id);
                pending.delete(message.id);
                message.error ? reject(new Error(message.error.message)) : resolve(message.result);
            }
        });
        const call = (method, params = {}) => new Promise((resolveResult, reject) => {
            const id = ++nextId;
            pending.set(id, { resolve: resolveResult, reject });
            socket.send(JSON.stringify({ id, method, params }));
        });
        const evaluate = async expression => {
            const result = await call('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
            if (result.exceptionDetails) throw new Error(result.exceptionDetails.text);
            return result.result.value;
        };
        const go = async path => {
            await call('Page.navigate', { url: baseUrl + path });
            for (let i = 0; i < 100; i++) {
                try {
                    if (await evaluate('document.readyState === "complete" && Boolean(document.querySelector("main"))')) return;
                } catch { /* Navigasi masih berganti konteks. */ }
                await new Promise(resolveWait => setTimeout(resolveWait, 100));
            }
            throw new Error(`Halaman tidak siap: ${path}`);
        };
        const screenshot = async name => {
            const result = await call('Page.captureScreenshot', { format: 'png' });
            writeFileSync(join(directory, name), Buffer.from(result.data, 'base64'));
        };
        const setWidth = async width => {
            await call('Emulation.setDeviceMetricsOverride', { width, height: 900, deviceScaleFactor: 1, mobile: false });
            await evaluate('new Promise(resolve => setTimeout(resolve, 250))');
        };
        const assertResponsive = async label => {
            for (const width of [375, 768, 1024, 1440]) {
                await setWidth(width);
                assert.equal(await evaluate('document.documentElement.scrollWidth <= innerWidth + 1'), true, `${label}: overflow pada ${width}px`);
            }
        };

        await call('Page.enable');
        await call('Runtime.enable');
        await go('/admin');
        await evaluate(`(() => { const email=document.querySelector('#email'); const password=document.querySelector('#password'); email.value='admin@clinicos.test'; email.dispatchEvent(new Event('input',{bubbles:true})); password.value='password'; password.dispatchEvent(new Event('input',{bubbles:true})); document.querySelector('form').requestSubmit(); })()`);
        await new Promise(resolveWait => setTimeout(resolveWait, 1500));

        await go('/patient-billing');
        await assertResponsive('Daftar invoice');
        for (const [width, suffix] of [[1440, 'desktop'], [768, 'tablet']]) {
            await setWidth(width);
            await screenshot(`invoice-list-${suffix}.png`);
        }

        let bill = sql.prepare('SELECT id FROM patient_bills ORDER BY id LIMIT 1').get();
        if (!bill) {
            const appointment = sql.prepare('SELECT id, clinic_id, patient_id, service_name, service_price FROM appointments ORDER BY id LIMIT 1').get();
            assert.ok(appointment, 'Fixture appointment harus tersedia untuk invoice sintetis');
            const now = new Date().toISOString();
            const result = sql.prepare(`INSERT INTO patient_bills (clinic_id, patient_id, root_appointment_id, bill_number, service_name, original_basis_minor, finalized_at, lock_version, review_required, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, NULL, 0, 0, ?, ?)`).run(appointment.clinic_id, appointment.patient_id, appointment.id, 'INV-DEMO-DAY1-001', appointment.service_name, Math.round(Number(appointment.service_price) * 100), now, now);
            sql.prepare('INSERT OR IGNORE INTO patient_bill_appointments (appointment_id, patient_bill_id, created_at, updated_at) VALUES (?, ?, ?, ?)').run(appointment.id, Number(result.lastInsertRowid), now, now);
            bill = sql.prepare('SELECT id FROM patient_bills ORDER BY id LIMIT 1').get();
        }
        assert.ok(bill, 'Fixture invoice harus tersedia');
        await go(`/patient-billing/bills/${bill.id}`);
        await assertResponsive('Detail invoice');
        for (const [width, suffix] of [[1440, 'desktop'], [768, 'tablet']]) {
            await setWidth(width);
            await screenshot(`invoice-detail-${suffix}.png`);
        }

        const detailLoading = readFileSync(join(root, 'resources/views/components/invoice/state-detail-loading.blade.php'), 'utf8');
        await evaluate(`document.querySelector('main').innerHTML=${JSON.stringify(detailLoading)}`);
        for (const [width, suffix] of [[1440, 'desktop'], [768, 'tablet']]) {
            await setWidth(width);
            await screenshot(`invoice-detail-loading-${suffix}.png`);
        }

        await go('/patient-billing');
        await evaluate(`document.querySelector('#invoice-list-content')?.classList.add('hidden'); document.querySelector('#invoice-list-loading')?.classList.remove('hidden')`);
        for (const [width, suffix] of [[1440, 'desktop'], [768, 'tablet']]) {
            await setWidth(width);
            await screenshot(`invoice-loading-${suffix}.png`);
        }

        await go('/patient-billing');
        await evaluate(`const content=document.querySelector('#invoice-list-content'); if(content) content.innerHTML='<section class="clinic-card px-6 py-12 text-center" data-invoice-empty><h2 class="font-extrabold text-clinic-950">Tidak ada hasil untuk filter atau pencarian</h2><p class="mt-2 text-sm text-slate-500">Coba kata kunci lain atau reset filter untuk melihat seluruh invoice.</p><a class="clinic-button-secondary mt-5 inline-flex" href="/patient-billing">Reset filter</a></section>'`);
        for (const [width, suffix] of [[1440, 'desktop'], [768, 'tablet']]) {
            await setWidth(width);
            await screenshot(`invoice-empty-${suffix}.png`);
        }

        await go('/patient-billing');
        const errorHtml = readFileSync(join(root, 'resources/views/components/invoice/error.blade.php'), 'utf8').replaceAll('`', '&#96;');
        await evaluate(`document.querySelector('#invoice-list-content').innerHTML=${JSON.stringify(errorHtml)}`);
        for (const [width, suffix] of [[1440, 'desktop'], [768, 'tablet']]) {
            await setWidth(width);
            await screenshot(`invoice-error-${suffix}.png`);
        }

        await go('/patient-billing');
        const forbiddenHtml = readFileSync(join(root, 'resources/views/components/invoice/forbidden.blade.php'), 'utf8').replace('{{ route(\'patient-billing.index\') }}', '/patient-billing');
        await evaluate(`document.querySelector('main').innerHTML=${JSON.stringify(forbiddenHtml)}`);
        for (const [width, suffix] of [[1440, 'desktop'], [768, 'tablet']]) {
            await setWidth(width);
            await screenshot(`invoice-forbidden-${suffix}.png`);
        }

        console.log(`Invoice evidence: ${directory}`);
    } finally {
        socket?.close();
        chrome.kill();
        server.kill();
        sql.close();
    }
});
