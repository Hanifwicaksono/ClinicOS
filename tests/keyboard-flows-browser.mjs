import assert from 'node:assert/strict';
import { writeFileSync } from 'node:fs';
import { join } from 'node:path';

/** A freshly loaded page ignores key events until Chrome has drawn it. */
export async function waitForKeyboard({ call, evaluate }) {
    await call('Page.captureScreenshot', { format: 'png' });
    await evaluate('window.__keys = 0; addEventListener("keydown", () => window.__keys++, true); 0');
    for (let attempt = 0; attempt < 30; attempt++) {
        for (const type of ['rawKeyDown', 'keyUp']) await call('Input.dispatchKeyEvent', { type, key: 'Shift', code: 'ShiftLeft', windowsVirtualKeyCode: 16 });
        await evaluate('new Promise(resolve => setTimeout(resolve, 100))');
        if (await evaluate('window.__keys')) return;
    }
    throw new Error(`Chrome tidak menerima tombol di ${await evaluate('location.pathname')}`);
}

/** Runs the five core flows with real Chrome key events only: no mouse, no element.focus(), no form.submit(). */
export async function auditKeyboardFlows({ sql, call, evaluate, go, waitFor, directory, visit, secret }) {
    const report = [];
    let flow;
    const codes = { Tab: 9, Enter: 13, Escape: 27, ArrowLeft: 37, ArrowUp: 38, ArrowDown: 40, ' ': 32 };
    const settle = (ms = 60) => evaluate(`new Promise(resolve => setTimeout(resolve, ${ms}))`).catch(() => {});

    async function key(name, modifiers = 0) {
        const event = { key: name, code: name === ' ' ? 'Space' : name, windowsVirtualKeyCode: codes[name], modifiers };
        await call('Input.dispatchKeyEvent', { type: 'rawKeyDown', ...event });
        if (name === 'Enter' || name === ' ') await call('Input.dispatchKeyEvent', { type: 'char', ...event, text: name === 'Enter' ? '\r' : ' ' });
        await call('Input.dispatchKeyEvent', { type: 'keyUp', ...event });
        await settle();
    }
    async function type(text) {
        for (const character of text) {
            await call('Input.dispatchKeyEvent', { type: 'keyDown', key: character, text: character, unmodifiedText: character });
            await call('Input.dispatchKeyEvent', { type: 'keyUp', key: character });
        }
        await settle();
    }
    const describe = () => evaluate(`(async () => {
        const node = document.activeElement;
        for (let last = null, still = 0, tries = 0; still < 3 && tries < 60; tries++) {
            const top = node.getBoundingClientRect().top;
            still = top === last ? still + 1 : 0;
            last = top;
            await new Promise(resolve => setTimeout(resolve, 20));
        }
        const name = (node.getAttribute('aria-label') || node.labels?.[0]?.innerText || node.innerText || node.name || node.tagName).replace(/\\s+/g, ' ').trim().slice(0, 60);
        if (node === document.body) return { name: 'BODY', body: true };
        const style = getComputedStyle(node), box = node.getBoundingClientRect();
        const ring = (style.outlineStyle !== 'none' && parseFloat(style.outlineWidth) > 0) || style.boxShadow.replace(/rgba\\(0, 0, 0, 0\\)[^,]*/g, '').match(/rgba?\\(/) !== null;
        const points = [[.5, .5], [.1, .5], [.9, .5], [.5, .2], [.5, .8]].map(([x, y]) => document.elementFromPoint(box.left + box.width * x, box.top + box.height * y));
        return { name, tag: node.tagName, ring, size: [Math.round(box.width), Math.round(box.height)],
            covered: !points.some(hit => hit && (node.contains(hit) || hit.contains(node) || node.labels && [...node.labels].some(label => label.contains(hit)))) };
    })()`);

    async function walk(steps, modifiers = 0) {
        for (let step = 0; step < steps; step++) {
            await key('Tab', modifiers);
            const stop = await describe();
            flow.stops.push(stop.name);
            if (stop.body) continue;
            if (!stop.ring) flow.problems.push(`Fokus tidak terlihat: ${stop.tag} ${stop.name}`);
            if (stop.covered) flow.problems.push(`Fokus tertutup elemen lain: ${stop.tag} ${stop.name}`);
        }
    }
    /** Tab forward until the target has focus, recording every stop on the way. */
    async function tabTo(selector, limit = 90) {
        const reached = `Boolean(document.activeElement?.matches(${JSON.stringify(selector)}))`;
        for (let step = 0; step < limit; step++) {
            if (await evaluate(reached)) return;
            if (step === 0) await waitForKeyboard({ call, evaluate });
            await walk(1);
        }
        throw new Error(`${flow.name}: ${selector} tidak tercapai dengan Tab. Urutan: ${flow.stops.slice(-limit).join(' > ')}`);
    }
    async function replace(selector, text) {
        await tabTo(selector);
        await evaluate('document.activeElement.select?.()');
        await type(text);
    }
    async function typeDate(selector, iso) {
        await tabTo(selector);
        const [year, month, day] = iso.split('-');
        const value = () => evaluate(`document.querySelector(${JSON.stringify(selector)}).value`);
        // Segment order follows the operating system, so retry with day and month swapped.
        await type(month + day + year);
        if (await value() !== iso) {
            await key('ArrowLeft');
            await key('ArrowLeft');
            await type(day + month + year);
        }
        assert.equal(await value(), iso);
    }
    async function choose(name) {
        await tabTo(`#${name}_search`);
        await key('ArrowDown');
        await waitFor('document.activeElement.getAttribute("role") === "option"');
        await key('Enter');
        await waitFor(`Boolean(document.querySelector("[name=${name}]").value)`);
    }
    async function pick(selector, character) {
        await tabTo(selector);
        await type(character);
        assert.ok(await evaluate(`Boolean(document.querySelector(${JSON.stringify(selector)}).value)`), `${selector} accepts a typed choice`);
    }
    async function signIn(prefix) {
        await call('Page.navigate', { url: 'about:blank' });
        await waitFor('location.href === "about:blank" && document.readyState === "complete"');
        await call('Network.clearBrowserCookies');
        await go(prefix === 'patient' ? '/login' : '/admin', 'Boolean(window.Livewire && document.querySelector("#email"))');
        await waitForKeyboard({ call, evaluate });
        await replace('#email', `${prefix}@clinicos.test`);
        await replace('#password', secret);
        await key('Enter');
        await waitFor('location.pathname.includes("dashboard") && document.readyState === "complete"');
    }
    async function run(name, steps) {
        flow = { name, stops: [], problems: [] };
        report.push(flow);
        try { await steps(); flow.completed = true; } catch (error) { flow.completed = false; flow.error = error.message.slice(0, 1500); }
        const shot = await call('Page.captureScreenshot', { format: 'png' });
        writeFileSync(join(directory, `keyboard-${report.length}.png`), Buffer.from(shot.data, 'base64'));
        flow.problems = [...new Set(flow.problems)];
        writeFileSync(join(directory, 'keyboard-flows.json'), JSON.stringify(report, null, 2));
    }
    const status = (table, id) => sql.prepare(`SELECT status FROM ${table} WHERE id = ?`).get(id)?.status;
    await call('Emulation.setDeviceMetricsOverride', { width: 1280, height: 800, deviceScaleFactor: 1, mobile: false });

    await run('1. Login pasien dan staf', async () => {
        await signIn('patient');
        await signIn('receptionist');
    });

    const clinic = sql.prepare("SELECT c.id, c.slug FROM clinics c JOIN users u ON u.clinic_id = c.id WHERE u.email = 'receptionist@clinicos.test'").get();
    const date = new Date(Date.now() + 7 * 86400000).toISOString().slice(0, 10);
    await run('2. Pasien booking, lihat status, batal', async () => {
        await signIn('patient');
        await go(`/clinic/${clinic.slug}/booking`, 'Boolean(document.querySelector("#doctor_id_search")?._x_attributeCleanups?.["@keydown.down.prevent"])');
        await choose('doctor_id');
        await typeDate('[name=appointment_date]', date);
        await choose('service_id');
        await choose('doctor_schedule_id');
        for (const [selector, value] of [['#name', 'Pasien Keyboard'], ['#phone', '081200001111'], ['#address', 'Jalan Uji 1']]) await replace(selector, value);
        await tabTo('main form button[type=submit]');
        await key('Enter');
        await waitFor('/booking\\/\\d+\\/status/.test(location.pathname) && document.readyState === "complete"');
        const id = Number((await evaluate('location.pathname')).match(/\d+/)[0]);
        assert.equal(status('appointments', id), 'BOOKED');
        await tabTo('form[action*="/cancel"] button');
        await key('Enter');
        await waitFor('document.readyState === "complete" && !document.querySelector("form[action*=\\"/cancel\\"]")');
        assert.equal(status('appointments', id), 'CANCELLED');
    });

    await run('3. Resepsionis daftar pasien, check-in, panggil', async () => {
        await signIn('receptionist');
        await go('/receptionist/patients/create', 'Boolean(window.Alpine && document.querySelector("[data-duplicate-review]"))');
        await replace('#name', 'Pasien Papan Ketik');
        await typeDate('#birth_date', '1988-03-09');
        await pick('#gender', 'P');
        await replace('#phone', '081377778888');
        await tabTo('main form button[type=submit]:not([data-duplicate-review] *), main form button:not([type])');
        await key('Enter');
        await waitFor('/receptionist\\/patients\\/\\d+$/.test(location.pathname)');

        const queue = sql.prepare("SELECT q.id FROM queues q WHERE q.clinic_id = ? AND q.status = 'BOOKED' AND date(q.queue_date) = (SELECT date(MIN(queue_date)) FROM queues WHERE status = 'WAITING' AND clinic_id = ?) LIMIT 1").get(clinic.id, clinic.id);
        assert.ok(queue, 'Fixture must have a booked queue today');
        // Calling is refused while this session still has an active patient, so call from a free session.
        const busy = sql.prepare("SELECT o.id, o.status FROM queues o JOIN queues q ON q.doctor_schedule_id = o.doctor_schedule_id WHERE q.id = ? AND o.status IN ('CALLED', 'IN_PROGRESS')").all(queue.id);
        for (const row of busy) sql.prepare("UPDATE queues SET status = 'SKIPPED' WHERE id = ?").run(row.id);
        await go('/receptionist/queues', `Boolean(document.querySelector('form[action$="/queues/${queue.id}/check-in"]'))`);
        await tabTo(`form[action$="/queues/${queue.id}/check-in"] button`, 150);
        await key('Enter');
        await waitFor(`Boolean(document.querySelector('form[action$="/queues/${queue.id}/call"]'))`);
        assert.equal(status('queues', queue.id), 'WAITING');
        assert.equal(await evaluate('document.activeElement.dataset.queueId'), String(queue.id), 'Focus stays on the queue card after check-in');
        await walk(20, 8);
        await tabTo(`form[action$="/queues/${queue.id}/call"] button`, 150);
        await key('Enter');
        await settle(1500);
        flow.callResult = [status('queues', queue.id), await evaluate('document.querySelector("[data-queue-action-feedback]")?.innerText')];
        assert.equal(flow.callResult[0], 'CALLED', String(flow.callResult[1]));
        assert.equal(await evaluate('document.activeElement.dataset.queueId'), String(queue.id), 'Focus stays on the queue card after calling');
        sql.prepare("UPDATE queues SET status = 'SKIPPED' WHERE id = ?").run(queue.id);
        for (const row of busy) sql.prepare('UPDATE queues SET status = ? WHERE id = ?').run(row.status, row.id);
    });

    await run('4. Dokter periksa dan finalisasi', async () => {
        await signIn('doctor');
        await go(`/doctor/visits/${visit.id}`, 'Boolean(document.querySelector("[data-rme-form]")?.rmeAutosave)');
        const acknowledged = await evaluate('document.querySelector("#critical_allergies_acknowledged")?.checked ?? null');
        if (acknowledged === false) { await tabTo('#critical_allergies_acknowledged', 150); await key(' '); }
        for (const field of ['subjective', 'assessment', 'plan']) {
            if (await evaluate(`Boolean(document.querySelector('textarea[name=${field}]'))`)) await replace(`textarea[name=${field}]`, `Uji ${field} dengan keyboard`);
        }
        await waitFor('!document.querySelector("[data-rme-form]").rmeAutosave.unsaved');
        await tabTo('[data-rme-review]', 200);
        await walk(25, 8);
        await tabTo('[data-rme-review]', 200);
        await key('Enter');
        await waitFor('Boolean(document.activeElement.closest("[role=dialog]"))');
        await key('Escape');
        await waitFor('document.activeElement.matches("[data-rme-review]")');
        await key('Enter');
        await waitFor('Boolean(document.activeElement.closest("[role=dialog]"))');
        await tabTo('button[formaction$="/complete"]', 20);
        await key('Enter');
        for (let attempt = 0; attempt < 50 && status('visits', visit.id) !== 'COMPLETED'; attempt++) await settle(200);
        assert.equal(status('visits', visit.id), 'COMPLETED', await evaluate('document.querySelector("[data-field-errors], [role=alert]:not(:empty)")?.innerText'));
    });

    await run('5. Kasir catat pembayaran', async () => {
        await signIn('receptionist');
        const appointment = sql.prepare('SELECT appointment_id AS id FROM visits WHERE id = ?').get(visit.id);
        await go(`/receptionist/appointments/${appointment.id}`, 'Boolean(document.querySelector("form[action$=\\"/open\\"]"))');
        await tabTo('form[action$="/open"] button');
        await key('Enter');
        await waitFor('/patient-billing\\/bills\\/\\d+/.test(location.pathname) && document.readyState === "complete"');
        const bill = Number((await evaluate('location.pathname')).match(/\d+/)[0]);
        await replace('form[action$="/transactions"] [name=amount]', '10000');
        await tabTo('form[action$="/transactions"] [name=funds_received_confirmed]');
        await key(' ');
        await tabTo('form[action$="/transactions"] button');
        await key('Enter');
        const count = () => sql.prepare('SELECT COUNT(*) AS n FROM patient_transactions WHERE patient_bill_id = ?').get(bill).n;
        for (let attempt = 0; attempt < 40 && count() === 0; attempt++) await settle(200);
        assert.equal(count(), 1, await evaluate('[...document.querySelectorAll("[data-care-error],[role=alert]")].map(node => node.innerText).join(" ")'));
    });

    for (const row of report) console.log(`Keyboard ${row.name}: ${row.completed ? 'selesai' : 'GAGAL ' + row.error} | ${row.stops.length} Tab | ${row.problems.join('; ') || 'tanpa masalah fokus'}`);
    assert.deepEqual(report.filter(row => !row.completed || row.problems.length).map(row => row.name), [], 'Every flow must work with the keyboard; see keyboard-flows.json');
}
