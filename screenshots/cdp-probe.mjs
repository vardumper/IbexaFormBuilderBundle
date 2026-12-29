const wsUrl = process.argv[2];
const ws = new WebSocket(wsUrl);
let id = 0; const pending = new Map();
const send = (method, params = {}) => new Promise((resolve, reject) => {
    const msgId = ++id; pending.set(msgId, { resolve, reject });
    ws.send(JSON.stringify({ id: msgId, method, params }));
});
ws.onmessage = (ev) => { const msg = JSON.parse(ev.data);
    if (msg.id && pending.has(msg.id)) { const p = pending.get(msg.id); pending.delete(msg.id);
        msg.error ? p.reject(new Error(JSON.stringify(msg.error))) : p.resolve(msg.result); } };
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const evalJs = async (expression) => {
    const r = await send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
    if (r.exceptionDetails) throw new Error(r.exceptionDetails.exception?.description || 'JS error');
    return r.result.value;
};
await new Promise((r) => { ws.onopen = r; });
await send('Page.enable'); await send('Runtime.enable');
await send('Page.navigate', { url: process.argv[3] });
await sleep(10000);
console.log('URL:', await evalJs('location.href'));
console.log('TITLE:', await evalJs('document.title'));
console.log('LINKS:', await evalJs(`[...document.querySelectorAll('a')].map(e => (e.getAttribute('href')||'') + ' :: ' + (e.textContent||'').trim().slice(0,40)).filter(x => x.includes('edit') || x.includes('draft')).slice(0,20).join(' || ')`));
console.log('FB LAYOUT:', await evalJs(`!!document.querySelector('.fb-editor-layout')`));
console.log('FIELD ROWS:', await evalJs(`document.querySelectorAll('.ibexa-field-edit').length`));
console.log('SCRIPTS:', await evalJs(`[...document.querySelectorAll('script[src]')].map(e=>e.src).filter(s=>s.includes('vardumper')||s.includes('field-editor')).join(' || ') || '(none)'`));
console.log('FORM COUNT:', await evalJs(`document.querySelectorAll('form').length`));
console.log('FIRST INPUT NAME:', await evalJs(`(document.querySelector('input[name*="form_builder_"]')||{}).name || '(none)'`));
ws.close(); process.exit(0);
