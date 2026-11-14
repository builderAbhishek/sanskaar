const { spawn } = require('child_process');
const http = require('http');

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
    const tempDir = 'C:\\Users\\kkuma\\AppData\\Local\\Temp\\chrome_inspect_' + Date.now();
    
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

    const analysis = await cdp.send('Runtime.evaluate', {
        expression: `
            (function() {
                function getElInfo(el, name) {
                    if (!el) return { name, exists: false };
                    const rect = el.getBoundingClientRect();
                    const style = window.getComputedStyle(el);
                    return {
                        name,
                        exists: true,
                        tagName: el.tagName,
                        id: el.id,
                        className: el.className,
                        rect: { x: rect.x, y: rect.y, width: rect.width, height: rect.height, top: rect.top, bottom: rect.bottom },
                        style: {
                            display: style.display,
                            position: style.position,
                            visibility: style.visibility,
                            opacity: style.opacity,
                            overflow: style.overflow,
                            overflowY: style.overflowY,
                            height: style.height,
                            maxHeight: style.maxHeight,
                            zIndex: style.zIndex
                        },
                        scrollHeight: el.scrollHeight,
                        clientHeight: el.clientHeight,
                        offsetHeight: el.offsetHeight,
                        scrollTop: el.scrollTop,
                        childElementCount: el.childElementCount
                    };
                }

                const shell = document.getElementById('app-shell');
                const flexHScreen = shell ? shell.firstElementChild : null;
                const sidebar = document.getElementById('app-sidebar');
                const wrapper = document.getElementById('main-wrapper');
                const topbar = wrapper ? wrapper.querySelector('header, .border-b') : document.querySelector('header');
                const main = document.querySelector('main');
                const footer = document.querySelector('footer');
                const maxW7xl = main ? main.querySelector('.max-w-7xl') : null;
                const kpiGrid = document.querySelector('.grid');

                // Inspect children of wrapper
                const wrapperChildren = wrapper ? Array.from(wrapper.children).map(c => ({
                    tagName: c.tagName,
                    id: c.id,
                    className: c.className.substring(0, 50),
                    rect: c.getBoundingClientRect()
                })) : [];

                // Inspect children of flexHScreen
                const flexChildren = flexHScreen ? Array.from(flexHScreen.children).map(c => ({
                    tagName: c.tagName,
                    id: c.id,
                    className: c.className.substring(0, 50),
                    rect: c.getBoundingClientRect()
                })) : [];

                return {
                    shell: getElInfo(shell, 'shell'),
                    flexHScreen: getElInfo(flexHScreen, 'flexHScreen'),
                    sidebar: getElInfo(sidebar, 'sidebar'),
                    wrapper: getElInfo(wrapper, 'wrapper'),
                    topbar: getElInfo(topbar, 'topbar'),
                    main: getElInfo(main, 'main'),
                    maxW7xl: getElInfo(maxW7xl, 'maxW7xl'),
                    kpiGrid: getElInfo(kpiGrid, 'kpiGrid'),
                    footer: getElInfo(footer, 'footer'),
                    wrapperChildren,
                    flexChildren
                };
            })()
        `,
        returnByValue: true
    });

    console.log(JSON.stringify(analysis.result.value, null, 2));

    cdp.close();
    chrome.kill();
}

run().catch(console.error);
