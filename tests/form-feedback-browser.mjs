import assert from 'node:assert/strict';
import { writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { waitForKeyboard } from './keyboard-flows-browser.mjs';

export async function auditFormFeedback({ sql, call, evaluate, go, login, waitFor, directory, visit }) {
    const key = async (name, code, modifiers = 0) => {
        for (const type of ['rawKeyDown', ...(name === 'Enter' ? ['char'] : []), 'keyUp']) {
            await call('Input.dispatchKeyEvent', { type, key: name, code: name, windowsVirtualKeyCode: code, modifiers, ...(type === 'char' ? { text: '\r' } : {}) });
        }
        await evaluate('new Promise(resolve => setTimeout(resolve, 80))');
    };
    const contrast = [];
    async function checkContrast(label) {
        contrast.push(...await evaluate(`(() => {
            const parse=value=>(value.match(/[\\d.]+/g)||[]).map(Number);
            const light=rgb=>{const [r,g,b]=rgb.map(v=>{v/=255;return v<=.03928?v/12.92:((v+.055)/1.055)**2.4});return .2126*r+.7152*g+.0722*b;};
            const found={};
            const walker=document.createTreeWalker(document.body,NodeFilter.SHOW_TEXT);
            while(walker.nextNode()) {
                const node=walker.currentNode.parentElement, text=walker.currentNode.textContent.trim();
                if(!text||!node.checkVisibility({opacityProperty:true,visibilityProperty:true})||node.closest('[disabled],script,style,.sr-only,[aria-hidden=true]')) continue;
                const layers=[];let image=false;
                for(let parent=node;parent;parent=parent.parentElement) {const style=getComputedStyle(parent);if(style.backgroundImage!=='none')image=true;const c=parse(style.backgroundColor);if(c.length&&(c[3]??1)>0)layers.push(c);if((c[3]??1)===1&&c.length)break;}
                if(image) continue;
                const back=layers.reverse().reduce((under,c)=>c.slice(0,3).map((v,i)=>v*(c[3]??1)+under[i]*(1-(c[3]??1))),[255,255,255]);
                const style=getComputedStyle(node),fore=parse(style.color);
                const front=fore.slice(0,3).map((v,i)=>v*(fore[3]??1)+back[i]*(1-(fore[3]??1)));
                const [a,b]=[light(front),light(back)].sort((x,y)=>y-x),ratio=(a+.05)/(b+.05),size=parseFloat(style.fontSize);
                const needed=size>=24||(size>=18.66&&Number(style.fontWeight)>=700)?3:4.5;
                if(ratio<needed) found[node.className+style.color]={label:${JSON.stringify(label)},text:text.slice(0,40),ratio:Number(ratio.toFixed(2)),color:style.color,className:String(node.className).slice(0,90)};
            }
            return Object.values(found);
        })()`));
    }
    async function page(path, label) {
        await go(path, 'Boolean(document.querySelector("main"))');
        await evaluate('new Promise(resolve => setTimeout(resolve, 300))');
        await checkContrast(label);
        for (const width of [375, 1440]) {
            await call('Emulation.setDeviceMetricsOverride', { width, height: 900, deviceScaleFactor: 1, mobile: false });
            await evaluate('new Promise(resolve => setTimeout(resolve, 200))');
            const screenshot = await call('Page.captureScreenshot', { format: 'png' });
            writeFileSync(join(directory, `form-${label}-${width}.png`), Buffer.from(screenshot.data, 'base64'));
        }
    }
    const focusRing = () => evaluate('(() => { const style = getComputedStyle(document.activeElement); return style.outlineStyle !== "none" && parseFloat(style.outlineWidth) > 0 || style.boxShadow !== "none"; })()');

    await evaluate('document.body.insertAdjacentHTML("beforeend", "<p id=contrast-probe style=color:#91a29e;background:#fff>Contoh pucat</p>")');
    await checkContrast('probe');
    const probe = contrast.splice(0);
    assert.equal(probe.filter(row => row.text === 'Contoh pucat')[0]?.ratio, 2.67, `The contrast check detects pale text: ${JSON.stringify(probe)}`);

    await page(`/doctor/visits/${visit.id}`, 'rme');
    await page('/doctor/medical-records', 'medical-records');
    await page('/doctor/dashboard', 'doctor-dashboard');

    await login('admin');
    await page('/admin/dashboard', 'admin-dashboard');
    await go('/admin/services/create', 'Boolean(document.querySelector("#duration_minutes"))');
    await evaluate('(() => { const form = document.querySelector("main form"); form.noValidate = true; form.querySelector("#duration_minutes").value = "1"; window.__pending = true; form.requestSubmit(); })()');
    await waitFor('!window.__pending && document.activeElement?.matches("[data-field-errors]")');
    const linked = await evaluate(`Object.fromEntries(['name', 'price', 'duration_minutes', 'description'].map(id => {
        const field = document.getElementById(id);
        return [id, [field.getAttribute('aria-invalid'), (field.getAttribute('aria-describedby') ?? '').split(' ').filter(Boolean).map(ref => document.getElementById(ref)?.innerText).join(' ')]];
    }))`);
    assert.deepEqual(linked.name, ['true', 'Nama wajib diisi.']);
    assert.deepEqual(linked.duration_minutes, ['true', 'Durasi harus bernilai minimal 5.']);
    assert.deepEqual(linked.description, [null, '']);
    assert.equal(await evaluate('document.querySelectorAll("main form [data-input-error]").length'), 3, 'Existing messages are reused, not duplicated');
    await checkContrast('service-errors');
    const screenshot = await call('Page.captureScreenshot', { format: 'png' });
    writeFileSync(join(directory, 'form-service-errors-1440.png'), Buffer.from(screenshot.data, 'base64'));

    // Synthetic submits exercise the lock without leaving the page.
    const lock = await evaluate(`(async () => {
        const submit = form => form.dispatchEvent(new SubmitEvent('submit', { bubbles: true, cancelable: true, submitter: form.querySelector('button') }));
        const make = attributes => { const form = document.createElement('form'); form.innerHTML = '<input name="method"><button>Kirim</button>'; for (const [name, value] of Object.entries(attributes)) form.setAttribute(name, value); document.body.append(form); return form; };
        const normal = make({ method: 'POST' }), cancelled = make({ method: 'POST', onsubmit: 'return false' }), print = make({ method: 'POST', target: '_blank' }), search = make({ method: 'GET' });
        const result = { first: submit(normal), second: submit(normal) };
        for (const form of [cancelled, print, search]) submit(form);
        await new Promise(resolve => setTimeout(resolve, 20));
        const disabled = form => form.querySelector('button').disabled;
        Object.assign(result, { normal: disabled(normal), busy: normal.querySelector('button').getAttribute('aria-busy'), cancelled: disabled(cancelled), print: disabled(print), search: disabled(search) });
        window.dispatchEvent(new PageTransitionEvent('pageshow', { persisted: true }));
        result.restored = disabled(normal);
        result.again = submit(normal);
        return result;
    })()`);
    assert.deepEqual(lock, { first: true, second: false, normal: true, busy: 'true', cancelled: false, print: false, search: false, restored: false, again: true });

    await login('receptionist');
    await page('/receptionist/dashboard', 'receptionist-dashboard');
    await page('/receptionist/queues', 'queues');
    await page('/receptionist/appointments', 'appointments');
    await page('/receptionist/patients/create', 'patient-create');
    await go('/receptionist/appointments/create', 'Boolean(document.querySelector("#doctor_id_search")?._x_attributeCleanups?.["@keydown.down.prevent"])');
    await waitForKeyboard({ call, evaluate });
    await evaluate('document.querySelector("#doctor_id_search").focus()');
    await key('ArrowDown', 40);
    await waitFor('document.activeElement.getAttribute("role") === "option"');
    assert.ok(await focusRing(), 'Focused option has a visible ring');
    const first = await evaluate('document.activeElement.innerText');
    await key('ArrowDown', 40);
    await waitFor(`document.activeElement.innerText !== ${JSON.stringify(first)}`);
    await key('ArrowUp', 38);
    await waitFor(`document.activeElement.innerText === ${JSON.stringify(first)}`);
    await key('Enter', 13);
    await waitFor('Boolean(document.querySelector("[name=doctor_id]").value) && document.activeElement.getAttribute("aria-expanded") === "false"');
    assert.deepEqual(await evaluate('[document.activeElement.id, document.activeElement.value, document.activeElement.getAttribute("aria-expanded"), Boolean(document.querySelector("[name=doctor_id]").value)]'), ['doctor_id_search', first, 'false', true]);
    await key('ArrowDown', 40);
    await waitFor('document.activeElement.getAttribute("role") === "option"');
    await key('Escape', 27);
    await waitFor('document.activeElement.id === "doctor_id_search" && document.activeElement.getAttribute("aria-expanded") === "false"');
    await key('ArrowDown', 40);
    await waitFor('document.activeElement.getAttribute("role") === "option"');
    await key('Tab', 9);
    await waitFor('document.querySelector("#doctor_id_search").getAttribute("aria-expanded") === "false"');

    const clinic = sql.prepare("SELECT slug FROM clinics WHERE id = (SELECT clinic_id FROM users WHERE email = 'receptionist@clinicos.test')").get();
    await login('patient');
    await page('/patient/dashboard', 'patient-dashboard');
    await page('/patient/appointments', 'patient-appointments');
    await page(`/clinic/${clinic.slug}/booking`, 'public-booking');
    await waitForKeyboard({ call, evaluate });
    await evaluate('document.activeElement?.blur()');
    await evaluate('window.scrollTo(0, 0)');
    await key('Tab', 9);
    assert.equal(await evaluate('document.activeElement.getAttribute("href")'), '#main-content', 'Public pages start with the skip link');
    for (let step = 0; step < 4; step++) {
        await key('Tab', 9);
        assert.ok(await focusRing(), `Public booking focus is visible: ${await evaluate('document.activeElement.outerHTML.slice(0, 120)')}`);
    }
    await evaluate('(() => { const form = document.querySelector("main form"); form.noValidate = true; form.querySelector("#name").value = ""; window.__pending = true; form.requestSubmit(); })()');
    await waitFor('!window.__pending && document.activeElement?.matches("[data-field-errors]")');
    assert.deepEqual(await evaluate('["name", "doctor_id_search"].map(id => [document.getElementById(id).getAttribute("aria-invalid"), document.getElementById(document.getElementById(id).getAttribute("aria-describedby"))?.innerText])'), [['true', 'Nama wajib diisi.'], ['true', 'Dokter wajib diisi.']]);
    await page(`/display/${clinic.slug}`, 'display');

    writeFileSync(join(directory, 'form-contrast.json'), JSON.stringify(contrast, null, 2));
    assert.deepEqual(contrast, [], 'Text must meet WCAG AA contrast; see form-contrast.json');
}
