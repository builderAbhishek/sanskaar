const { spawn } = require('child_process');
const http = require('http');
const fs = require('fs');
const path = require('path');

class SimpleCDP {
    constructor(wsUrl) {
        this.ws = new WebSocket(wsUrl);
        this.id = 1;
        this.callbacks = new Map();
        this.errors = [];
    }
    async init() {
        return new Promise((resolve, reject) => {
            this.ws.onopen = resolve;
            this.ws.onerror = reject;
            this.ws.onmessage = (event) => {
                const msg = JSON.parse(event.data);
                if (msg.id && this.callbacks.has(msg.id)) {
                    const cb = this.callbacks.get(msg.id);
                    this.callbacks.delete(msg.id);
                    if (msg.error) cb.reject(msg.error);
                    else cb.resolve(msg.result);
                } else if (msg.method === 'Runtime.exceptionThrown') {
                    console.error('[Browser Exception]', msg.params.exceptionDetails.text);
                    this.errors.push(msg.params.exceptionDetails);
                }
            };
        });
    }
    send(method, params = {}) {
        return new Promise((resolve, reject) => {
            const reqId = this.id++;
            this.callbacks.set(reqId, { resolve, reject });
            this.ws.send(JSON.stringify({ id: reqId, method, params }));
        });
    }
    close() { this.ws.close(); }
}

async function run() {
    const chromePath = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
    const tempDir = 'C:\\Users\\kkuma\\AppData\\Local\\Temp\\chrome_users_test_' + Date.now();
    
    const chrome = spawn(chromePath, [
        '--headless=new',
        '--remote-debugging-port=9222',
        '--user-data-dir=' + tempDir,
        '--disable-gpu',
        '--window-size=1440,900',
        'about:blank'
    ]);

    let wsUrl = null;
    for (let i = 0; i < 30; i++) {
        await new Promise(r => setTimeout(r, 200));
        try {
            const res = await new Promise((resolve, reject) => {
                http.get('http://127.0.0.1:9222/json/version', (res) => {
                    let data = '';
                    res.on('data', chunk => data += chunk);
                    res.on('end', () => resolve(JSON.parse(data)));
                }).on('error', reject);
            });
            if (res.webSocketDebuggerUrl) { wsUrl = res.webSocketDebuggerUrl; break; }
        } catch (e) {}
    }

    const pages = await new Promise((resolve, reject) => {
        http.get('http://127.0.0.1:9222/json/list', (res) => {
            let data = '';
            res.on('data', chunk => data += chunk);
            res.on('end', () => resolve(JSON.parse(data)));
        }).on('error', reject);
    });

    const cdp = new SimpleCDP(pages[0].webSocketDebuggerUrl);
    await cdp.init();

    await cdp.send('Page.enable');
    await cdp.send('Runtime.enable');

    console.log('1. Logging in as Super Admin...');
    await cdp.send('Page.navigate', { url: 'http://localhost/admin/login.php' });
    await new Promise(r => setTimeout(r, 1200));

    await cdp.send('Runtime.evaluate', {
        expression: `
            document.getElementById('identifier').value = 'admin@sanskaar.io';
            document.getElementById('password').value = 'SanskaarAdmin2083#';
            document.getElementById('loginForm').submit();
        `
    });
    await new Promise(r => setTimeout(r, 2500));

    console.log('2. Navigating to http://localhost/admin/users.php (Default View)...');
    await cdp.send('Page.navigate', { url: 'http://localhost/admin/users.php' });
    await new Promise(r => setTimeout(r, 2000));

    const defaultEval = await cdp.send('Runtime.evaluate', {
        expression: `
            (function() {
                const kpis = Array.from(document.querySelectorAll('.grid > div')).map(el => el.innerText.replace(/\\s+/g, ' ').trim());
                const rows = Array.from(document.querySelectorAll('table tbody tr')).map(tr => tr.innerText.replace(/\\s+/g, ' ').trim());
                const pagination = document.querySelector('.border-t.border-slate-100')?.innerText.replace(/\\s+/g, ' ').trim();
                return {
                    url: window.location.href,
                    title: document.title,
                    kpis,
                    rowCount: rows.length,
                    rows,
                    pagination
                };
            })()
        `,
        returnByValue: true
    });
    console.log('Default View Result:\n', JSON.stringify(defaultEval.result.value, null, 2));

    const defaultScreenshot = await cdp.send('Page.captureScreenshot', { format: 'png' });
    fs.writeFileSync(path.resolve(__dirname, 'users_page_default.png'), Buffer.from(defaultScreenshot.data, 'base64'));
    console.log('Saved users_page_default.png');

    console.log('\n3. Testing Search ("Bhartiya")...');
    await cdp.send('Page.navigate', { url: 'http://localhost/admin/users.php?search=Bhartiya' });
    await new Promise(r => setTimeout(r, 1500));

    const searchEval = await cdp.send('Runtime.evaluate', {
        expression: `
            (function() {
                const rows = Array.from(document.querySelectorAll('table tbody tr')).map(tr => tr.innerText.replace(/\\s+/g, ' ').trim());
                return { rows };
            })()
        `,
        returnByValue: true
    });
    console.log('Search "Bhartiya" Result:', searchEval.result.value.rows);

    console.log('\n4. Testing Role Filter ("Platform_Admin")...');
    await cdp.send('Page.navigate', { url: 'http://localhost/admin/users.php?role=Platform_Admin' });
    await new Promise(r => setTimeout(r, 1500));

    const roleEval = await cdp.send('Runtime.evaluate', {
        expression: `
            (function() {
                const rows = Array.from(document.querySelectorAll('table tbody tr')).map(tr => tr.innerText.replace(/\\s+/g, ' ').trim());
                return { rows };
            })()
        `,
        returnByValue: true
    });
    console.log('Filter "Platform_Admin" Result:', roleEval.result.value.rows);

    console.log('\n5. Testing Empty State ("nonexistent_query_xyz")...');
    await cdp.send('Page.navigate', { url: 'http://localhost/admin/users.php?search=nonexistent_query_xyz' });
    await new Promise(r => setTimeout(r, 1500));

    const emptyEval = await cdp.send('Runtime.evaluate', {
        expression: `
            (function() {
                const emptyCell = document.querySelector('table tbody tr td')?.innerText.replace(/\\s+/g, ' ').trim();
                return { emptyCell };
            })()
        `,
        returnByValue: true
    });
    console.log('Empty State Result:', emptyEval.result.value.emptyCell);

    const emptyScreenshot = await cdp.send('Page.captureScreenshot', { format: 'png' });
    fs.writeFileSync(path.resolve(__dirname, 'users_page_empty_state.png'), Buffer.from(emptyScreenshot.data, 'base64'));
    console.log('Saved users_page_empty_state.png');

    console.log('\nTotal Browser Exceptions captured:', cdp.errors.length);

    cdp.close();
    chrome.kill();
}

run().catch(console.error);
