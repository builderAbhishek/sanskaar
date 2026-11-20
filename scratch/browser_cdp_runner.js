/**
 * Headless Chrome CDP Browser Runner for Sanskaar ERP Onboarding E2E
 * Node.js 24 with native WebSocket
 */

const { spawn } = require('child_process');
const http = require('http');
const fs = require('fs');
const path = require('path');

const CHROME_PATH = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const USER_DATA_DIR = 'C:\\tmp\\chrome_cdp_session';
const SCREENSHOT_DIR = path.join(__dirname, 'onboarding_screenshots');
const BASE_URL = 'http://127.0.0.1:8088';

if (!fs.existsSync(SCREENSHOT_DIR)) {
  fs.mkdirSync(SCREENSHOT_DIR, { recursive: true });
}

function sleep(ms) {
  return new Promise(resolve => setTimeout(resolve, ms));
}

function getJson(url) {
  return new Promise((resolve, reject) => {
    http.get(url, (res) => {
      let data = '';
      res.on('data', chunk => data += chunk);
      res.on('end', () => {
        try { resolve(JSON.parse(data)); } catch (e) { reject(e); }
      });
    }).on('error', reject);
  });
}

class CDPClient {
  constructor(wsUrl) {
    this.wsUrl = wsUrl;
    this.ws = null;
    this.id = 1;
    this.callbacks = new Map();
    this.consoleLogs = [];
  }

  async connect() {
    return new Promise((resolve, reject) => {
      this.ws = new WebSocket(this.wsUrl);
      this.ws.onopen = () => resolve();
      this.ws.onerror = (err) => reject(err);
      this.ws.onmessage = (event) => {
        const msg = JSON.parse(event.data);
        if (msg.id && this.callbacks.has(msg.id)) {
          const cb = this.callbacks.get(msg.id);
          this.callbacks.delete(msg.id);
          if (msg.error) {
            cb.reject(new Error(JSON.stringify(msg.error)));
          } else {
            cb.resolve(msg.result);
          }
        } else if (msg.method === 'Runtime.consoleAPICalled') {
          const text = msg.params.args.map(a => a.value || a.description || '').join(' ');
          this.consoleLogs.push({ type: msg.params.type, text });
        } else if (msg.method === 'Runtime.exceptionThrown') {
          this.consoleLogs.push({ type: 'error', text: msg.params.exceptionDetails.text });
        }
      };
    });
  }

  send(method, params = {}) {
    return new Promise((resolve, reject) => {
      const id = this.id++;
      this.callbacks.set(id, { resolve, reject });
      this.ws.send(JSON.stringify({ id, method, params }));
    });
  }

  close() {
    if (this.ws) this.ws.close();
  }
}

async function run() {
  console.log('Launching Headless Chrome...');
  const chromeProcess = spawn(CHROME_PATH, [
    '--headless=new',
    '--remote-debugging-port=9222',
    `--user-data-dir=${USER_DATA_DIR}`,
    '--disable-gpu',
    '--no-first-run',
    '--no-default-browser-check'
  ], { stdio: 'ignore' });

  // Wait for Chrome to bind port 9222
  let versionInfo = null;
  for (let i = 0; i < 20; i++) {
    await sleep(500);
    try {
      versionInfo = await getJson('http://localhost:9222/json/version');
      if (versionInfo && versionInfo.webSocketDebuggerUrl) break;
    } catch (e) {}
  }

  if (!versionInfo || !versionInfo.webSocketDebuggerUrl) {
    chromeProcess.kill();
    throw new Error('Failed to connect to Chrome DevTools Protocol');
  }

  console.log('Connected to Chrome DevTools Protocol via:', versionInfo.webSocketDebuggerUrl);

  const targets = await getJson('http://localhost:9222/json/list');
  const pageTarget = targets.find(t => t.type === 'page') || targets[0];
  const cdp = new CDPClient(pageTarget.webSocketDebuggerUrl);
  await cdp.connect();

  await cdp.send('Page.enable');
  await cdp.send('Runtime.enable');
  await cdp.send('Network.enable');

  const viewports = [
    { name: 'desktop', width: 1440, height: 900, mobile: false },
    { name: 'tablet', width: 768, height: 1024, mobile: false },
    { name: 'mobile', width: 390, height: 844, mobile: true }
  ];

  const portals = ['admin', 'school', 'principal', 'accountant', 'teacher', 'student'];

  console.log('\n--- Capturing Login Screens across Portals & Viewports ---');
  for (const portal of portals) {
    for (const vp of viewports) {
      await cdp.send('Emulation.setDeviceMetricsOverride', {
        width: vp.width,
        height: vp.height,
        deviceScaleFactor: 1,
        mobile: vp.mobile
      });

      const url = `${BASE_URL}/${portal}/login.php`;
      await cdp.send('Page.navigate', { url });
      await sleep(1000); // Allow fonts/icons to render

      const screenshot = await cdp.send('Page.captureScreenshot', { format: 'png' });
      const filename = path.join(SCREENSHOT_DIR, `login_${portal}_${vp.name}.png`);
      fs.writeFileSync(filename, Buffer.from(screenshot.data, 'base64'));
      console.log(`Saved screenshot: ${path.basename(filename)} (${vp.width}x${vp.height})`);
    }
  }

  console.log('\n--- Capturing Onboarding Flow Screens (Stepper & Profile Verification) ---');
  // Capture onboarding stepper & verification pages for School Manager, Principal, and Student across viewports
  // To render onboarding screens in browser, we can authenticate or use helper session injection
  // First, setup test manager session via POST
  for (const portal of ['school', 'principal', 'student']) {
    for (const vp of viewports) {
      await cdp.send('Emulation.setDeviceMetricsOverride', {
        width: vp.width,
        height: vp.height,
        deviceScaleFactor: 1,
        mobile: vp.mobile
      });

      // Navigate to change-password.php
      const cpUrl = `${BASE_URL}/${portal}/change-password.php`;
      await cdp.send('Page.navigate', { url: cpUrl });
      await sleep(1000);

      const cpScreenshot = await cdp.send('Page.captureScreenshot', { format: 'png' });
      const cpFilename = path.join(SCREENSHOT_DIR, `onboarding_${portal}_stepper_${vp.name}.png`);
      fs.writeFileSync(cpFilename, Buffer.from(cpScreenshot.data, 'base64'));
      console.log(`Saved screenshot: ${path.basename(cpFilename)} (${vp.width}x${vp.height})`);
    }
  }

  console.log('\n--- Verification of Console Logs ---');
  const errorLogs = cdp.consoleLogs.filter(l => l.type === 'error');
  console.log(`Total console messages logged: ${cdp.consoleLogs.length}`);
  console.log(`Console error count: ${errorLogs.length}`);
  if (errorLogs.length > 0) {
    console.log('Errors:', errorLogs);
  }

  cdp.close();
  chromeProcess.kill();
  console.log('\nBrowser CDP Runner Completed Successfully.');
}

run().catch(err => {
  console.error('Fatal error in CDP runner:', err);
  process.exit(1);
});
