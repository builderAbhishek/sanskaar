const { spawn } = require('child_process');
const http = require('http');
const fs = require('fs');
const path = require('path');

class SimpleCDP {
    constructor(wsUrl) {
        this.ws = new WebSocket(wsUrl);
        this.id = 1;
        this.callbacks = new Map();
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
    const tempDir = 'C:\\Users\\kkuma\\AppData\\Local\\Temp\\chrome_full_' + Date.now();
    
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

    await cdp.send('Page.navigate', { url: 'http://localhost/admin/login.php' });
    await new Promise(r => setTimeout(r, 1000));

    await cdp.send('Runtime.evaluate', {
        expression: `
            document.getElementById('identifier').value = 'admin@sanskaar.io';
            document.getElementById('password').value = 'SanskaarAdmin2083#';
            document.getElementById('loginForm').submit();
        `
    });

    await new Promise(r => setTimeout(r, 2500));

    // Scroll main down to show lower section
    await cdp.send('Runtime.evaluate', {
        expression: `
            const main = document.querySelector('main');
            if (main) main.scrollTop = 500;
        `
    });
    await new Promise(r => setTimeout(r, 500));

    // Capture screenshot of scrolled state
    const screenshot = await cdp.send('Page.captureScreenshot', { format: 'png' });
    const buffer = Buffer.from(screenshot.data, 'base64');
    const outPath = path.resolve(__dirname, 'dashboard_scrolled.png');
    fs.writeFileSync(outPath, buffer);
    console.log('Scrolled screenshot saved to:', outPath);

    cdp.close();
    chrome.kill();
}

run().catch(console.error);
