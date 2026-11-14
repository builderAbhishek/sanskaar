const { spawn } = require('child_process');
const http = require('http');
const fs = require('fs');
const path = require('path');

class SimpleCDP {
    constructor(wsUrl) {
        this.ws = new WebSocket(wsUrl);
        this.id = 1;
        this.callbacks = new Map();
        this.events = [];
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
                } else if (msg.method) {
                    this.handleEvent(msg.method, msg.params);
                }
            };
        });
    }

    handleEvent(method, params) {
        this.events.push({ method, params });
        if (method === 'Runtime.consoleAPICalled') {
            console.log(`[Browser Console ${params.type}]`, ...params.args.map(a => a.value ?? a.description ?? ''));
        } else if (method === 'Runtime.exceptionThrown') {
            console.error(`[Browser Exception]`, params.exceptionDetails.text, params.exceptionDetails.exception?.description || '', params.exceptionDetails.stackTrace || '');
        } else if (method === 'Network.responseReceived') {
            const resp = params.response;
            if (resp.status >= 400) {
                console.warn(`[Network Error ${resp.status}] ${resp.url}`);
            }
        } else if (method === 'Network.loadingFailed') {
            console.warn(`[Network Failed] ${params.errorText} for ${params.requestId}`);
        }
    }

    send(method, params = {}) {
        return new Promise((resolve, reject) => {
            const reqId = this.id++;
            this.callbacks.set(reqId, { resolve, reject });
            this.ws.send(JSON.stringify({ id: reqId, method, params }));
        });
    }

    close() {
        this.ws.close();
    }
}

async function run() {
    const chromePath = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
    const tempDir = 'C:\\Users\\kkuma\\AppData\\Local\\Temp\\chrome_dev_sanskaar_' + Date.now();
    
    console.log('1. Launching Chrome...');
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
            if (res.webSocketDebuggerUrl) {
                wsUrl = res.webSocketDebuggerUrl;
                break;
            }
        } catch (e) {}
    }

    if (!wsUrl) {
        console.error('Failed to get WebSocket debugger URL');
        chrome.kill();
        process.exit(1);
    }

    // Get page targets
    const pages = await new Promise((resolve, reject) => {
        http.get('http://127.0.0.1:9222/json/list', (res) => {
            let data = '';
            res.on('data', chunk => data += chunk);
            res.on('end', () => resolve(JSON.parse(data)));
        }).on('error', reject);
    });

    const pageWsUrl = pages[0].webSocketDebuggerUrl;
    console.log('2. Connecting to page:', pageWsUrl);
    const cdp = new SimpleCDP(pageWsUrl);
    await cdp.init();

    await cdp.send('Page.enable');
    await cdp.send('Runtime.enable');
    await cdp.send('Network.enable');
    await cdp.send('Console.enable');

    console.log('3. Navigating to login page...');
    await cdp.send('Page.navigate', { url: 'http://localhost/admin/login.php' });
    await new Promise(r => setTimeout(r, 1500));

    // Fill login form
    console.log('4. Entering login credentials...');
    const loginResult = await cdp.send('Runtime.evaluate', {
        expression: `
            (function() {
                const idEl = document.getElementById('identifier');
                const passEl = document.getElementById('password');
                const formEl = document.getElementById('loginForm');
                if (!idEl || !passEl || !formEl) return { success: false, error: 'Elements not found' };
                idEl.value = 'admin@sanskaar.io';
                passEl.value = 'SanskaarAdmin2083#';
                formEl.submit();
                return { success: true };
            })()
        `,
        returnByValue: true
    });
    console.log('Login form submission:', loginResult.result.value);

    // Wait for redirect to dashboard
    await new Promise(r => setTimeout(r, 3000));

    // Get current URL
    const urlEval = await cdp.send('Runtime.evaluate', {
        expression: 'window.location.href',
        returnByValue: true
    });
    console.log('Current URL after login:', urlEval.result.value);

    // Evaluate DOM properties on whatever page we are on
    const domEval = await cdp.send('Runtime.evaluate', {
        expression: `
            (function() {
                const body = document.body;
                const shell = document.getElementById('app-shell');
                const sidebar = document.getElementById('app-sidebar');
                const wrapper = document.getElementById('main-wrapper');
                const main = document.querySelector('main');
                const kpiCards = document.querySelectorAll('.grid > div');
                const scripts = Array.from(document.querySelectorAll('script')).map(s => s.src || 'inline');
                
                return {
                    url: window.location.href,
                    title: document.title,
                    bodyHtmlLength: body ? body.innerHTML.length : 0,
                    bodyTextContent: body ? body.innerText.substring(0, 500) : '',
                    shellFound: !!shell,
                    shellRect: shell ? shell.getBoundingClientRect() : null,
                    shellComputedDisplay: shell ? window.getComputedStyle(shell).display : null,
                    sidebarFound: !!sidebar,
                    sidebarRect: sidebar ? sidebar.getBoundingClientRect() : null,
                    sidebarComputedDisplay: sidebar ? window.getComputedStyle(sidebar).display : null,
                    wrapperFound: !!wrapper,
                    wrapperRect: wrapper ? wrapper.getBoundingClientRect() : null,
                    wrapperComputedDisplay: wrapper ? window.getComputedStyle(wrapper).display : null,
                    mainFound: !!main,
                    mainRect: main ? main.getBoundingClientRect() : null,
                    mainComputedDisplay: main ? window.getComputedStyle(main).display : null,
                    mainComputedVisibility: main ? window.getComputedStyle(main).visibility : null,
                    mainComputedOpacity: main ? window.getComputedStyle(main).opacity : null,
                    kpiCardCount: kpiCards.length,
                    lucideIconsCount: document.querySelectorAll('svg.lucide').length,
                    scripts: scripts
                };
            })()
        `,
        returnByValue: true
    });

    console.log('5. DOM Inspection Results:');
    console.log(JSON.stringify(domEval.result.value, null, 2));

    // Capture screenshot
    console.log('6. Capturing screenshot...');
    const screenshot = await cdp.send('Page.captureScreenshot', { format: 'png' });
    const buffer = Buffer.from(screenshot.data, 'base64');
    const outPath = path.resolve(__dirname, 'dashboard_current_state.png');
    fs.writeFileSync(outPath, buffer);
    console.log('Screenshot saved to:', outPath);

    cdp.close();
    chrome.kill();
}

run().catch(console.error);
