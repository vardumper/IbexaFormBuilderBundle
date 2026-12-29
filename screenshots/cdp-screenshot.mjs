// CDP screenshot: login, then screenshot the edit page.
// Usage: node cdp-screenshot.mjs <ws-url> <out.png>
const wsUrl = process.argv[2];
const outPath = process.argv[3];
const ws = new WebSocket(wsUrl);
let id = 0;
const pending = new Map();
const send = (method, params = {}) => new Promise((resolve, reject) => {
    const msgId = ++id;
    pending.set(msgId, { resolve, reject });
    ws.send(JSON.stringify({ id: msgId, method, params }));
});
ws.onmessage = (ev) => {
    const msg = JSON.parse(ev.data);
    if (msg.id && pending.has(msg.id)) {
        const { resolve, reject } = pending.get(msg.id);
        pending.delete(msg.id);
        msg.error ? reject(new Error(JSON.stringify(msg.error))) : resolve(msg.result);
    }
};
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const evalJs = async (expression) => {
    const r = await send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
    if (r.exceptionDetails) throw new Error(r.exceptionDetails.exception?.description || 'JS error');
    return r.result.value;
};
await new Promise((resolve) => { ws.onopen = resolve; });
await send('Page.enable');
await send('Runtime.enable');
await send('Network.enable');
// Login page
await send('Page.navigate', { url: 'https://ibexa6-oss.ddev.site/admin/login' });
await sleep(4000);
await evalJs(`(() => {
    document.querySelector('input[name="_username"]').value = 'admin';
    document.querySelector('input[name="_password"]').value = 'Admin12345';
    document.querySelector('form').submit();
    return true;
})()`);
await sleep(6000);
console.log('after login URL:', await evalJs('location.href'));
console.log('after login title:', await evalJs('document.title'));
// Edit page (URL from argv[4], default: form 54 draft v1)
await send('Page.navigate', { url: process.argv[4] || 'https://ibexa6-oss.ddev.site/admin/content/edit/draft/54/1/eng-GB' });
await sleep(12000);
console.log('edit URL:', await evalJs('location.href'));
console.log('edit title:', await evalJs('document.title'));
console.log('has fb layout:', await evalJs(`!!document.querySelector('.fb-editor-layout')`));
console.log('field rows:', await evalJs(`document.querySelectorAll('.ibexa-field-edit').length`));
console.log('script loaded:', await evalJs(`!!document.querySelector('script[src*="field-editor-grouping"]')`));
await send('Emulation.setDeviceMetricsOverride', { width: 1600, height: 1200, deviceScaleFactor: 1, mobile: false });
await sleep(2000);
const shot = await send('Page.captureScreenshot', { format: 'png' });
const fs = await import('node:fs');
fs.writeFileSync(outPath, Buffer.from(shot.data, 'base64'));
console.log('wrote', outPath);
ws.close();
process.exit(0);
