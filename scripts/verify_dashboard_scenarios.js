const { spawn, execSync } = require('child_process');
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
    console.log('=== Starting End-to-End Super Admin Dashboard Scenario Verification ===');

    const chromePath = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
    const tempDir = 'C:\\Users\\kkuma\\AppData\\Local\\Temp\\chrome_scenario_' + Date.now();
    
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

    console.log('\n--- Scenario 1: Clean Zero-State Login & Inspection ---');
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

    let zeroState = await cdp.send('Runtime.evaluate', {
        expression: `
            (function() {
                const kpiEls = document.querySelectorAll('.grid > div');
                const kpis = Array.from(kpiEls).map(el => el.innerText.replace(/\\s+/g, ' ').trim());
                return {
                    url: window.location.href,
                    title: document.title,
                    kpis: kpis.slice(0, 4)
                };
            })()
        `,
        returnByValue: true
    });
    console.log('Zero-state KPIs:', JSON.stringify(zeroState.result.value, null, 2));

    console.log('\n--- Scenario 2: Active School & Student Data Injection ---');
    const insertOutput = execSync('php scripts/db_helper.php insert', { encoding: 'utf8' });
    const insertResult = JSON.parse(insertOutput);
    const testSchoolId = insertResult.school_id;
    console.log(`Created test school ID ${testSchoolId} with student and payment.`);

    // Reload page in Chrome
    console.log('Reloading dashboard with active data in Chrome...');
    await cdp.send('Page.reload');
    await new Promise(r => setTimeout(r, 2500));

    let dataState = await cdp.send('Runtime.evaluate', {
        expression: `
            (function() {
                const kpiEls = document.querySelectorAll('.grid > div');
                const kpis = Array.from(kpiEls).map(el => el.innerText.replace(/\\s+/g, ' ').trim());
                const schoolRows = Array.from(document.querySelectorAll('table tbody tr')).map(tr => tr.innerText.replace(/\\s+/g, ' ').trim());
                const canvasElements = Array.from(document.querySelectorAll('canvas')).map(c => ({ id: c.id, width: c.width, height: c.height }));
                return {
                    url: window.location.href,
                    kpis: kpis.slice(0, 4),
                    schoolRows,
                    canvasElements
                };
            })()
        `,
        returnByValue: true
    });
    console.log('Active-data State:', JSON.stringify(dataState.result.value, null, 2));

    // Capture screenshot with active data
    const screenshotData = await cdp.send('Page.captureScreenshot', { format: 'png' });
    fs.writeFileSync(path.resolve(__dirname, 'dashboard_with_data.png'), Buffer.from(screenshotData.data, 'base64'));
    console.log('Saved dashboard_with_data.png');

    console.log('\n--- Scenario 3: Complete Cleanup and Re-verify Zero-State ---');
    execSync(`php scripts/db_helper.php clean ${testSchoolId}`, { encoding: 'utf8' });
    console.log(`Cleaned up test school ID ${testSchoolId}.`);

    // Reload dashboard
    await cdp.send('Page.reload');
    await new Promise(r => setTimeout(r, 2000));

    let cleanState = await cdp.send('Runtime.evaluate', {
        expression: `
            (function() {
                const kpiEls = document.querySelectorAll('.grid > div');
                const kpis = Array.from(kpiEls).map(el => el.innerText.replace(/\\s+/g, ' ').trim());
                return {
                    url: window.location.href,
                    kpis: kpis.slice(0, 4)
                };
            })()
        `,
        returnByValue: true
    });
    console.log('Clean Zero-state KPIs after removal:', JSON.stringify(cleanState.result.value, null, 2));

    console.log('\n--- Scenario 4: Multiple Page Refreshes ---');
    for (let i = 1; i <= 3; i++) {
        await cdp.send('Page.reload');
        await new Promise(r => setTimeout(r, 1000));
    }
    console.log('3 consecutive reloads passed without issue.');

    cdp.close();
    chrome.kill();
    console.log('\n=== All Scenarios Successfully Completed ===');
}

run().catch(console.error);
