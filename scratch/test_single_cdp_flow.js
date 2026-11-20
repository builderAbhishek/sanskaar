const { spawn, execSync } = require('child_process');
const http = require('http');
const fs = require('fs');
const path = require('path');

const CHROME_PATH = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const USER_DATA_DIR = 'C:\\tmp\\test_cdp_single';
const BASE_URL = 'http://127.0.0.1:8088';
const PHP_PATH = 'C:\\tools\\php\\php.exe';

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
          if (msg.error) cb.reject(new Error(JSON.stringify(msg.error)));
          else cb.resolve(msg.result);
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

  async eval(expr) {
    const res = await this.send('Runtime.evaluate', { expression: expr, returnByValue: true, awaitPromise: true });
    if (res.exceptionDetails) {
      throw new Error(JSON.stringify(res.exceptionDetails));
    }
    return res.result ? res.result.value : null;
  }

  async fill(selector, value) {
    for (let i = 0; i < 40; i++) {
      try {
        const ok = await this.eval(`(() => {
          const el = document.querySelector('${selector}');
          if (el) { el.value = ${JSON.stringify(value)}; return true; }
          return false;
        })()`);
        if (ok) return;
      } catch (e) {}
      await sleep(100);
    }
    throw new Error('Element not found after polling: ' + selector);
  }

  async click(selector) {
    for (let i = 0; i < 40; i++) {
      try {
        const ok = await this.eval(`(() => {
          const el = document.querySelector('${selector}');
          if (el) { el.click(); return true; }
          return false;
        })()`);
        if (ok) return;
      } catch (e) {}
      await sleep(100);
    }
    throw new Error('Element to click not found: ' + selector);
  }

  async waitForUrl(predicate, timeout = 6000) {
    const start = Date.now();
    while (Date.now() - start < timeout) {
      try {
        const url = await this.eval('window.location.href');
        if (predicate(url)) return url;
      } catch (e) {}
      await sleep(150);
    }
    const finalUrl = await this.eval('window.location.href').catch(() => 'unknown');
    throw new Error(`Timeout waiting for URL predicate. Current URL: ${finalUrl}`);
  }

  close() {
    if (this.ws) this.ws.close();
  }
}

async function test() {
  execSync(`"${PHP_PATH}" "${path.join(__dirname, 'phase6_reset_fixtures.php')}"`, { stdio: 'inherit' });

  const chromeProcess = spawn(CHROME_PATH, [
    '--headless=new',
    '--remote-debugging-port=9222',
    `--user-data-dir=${USER_DATA_DIR}`,
    '--disable-gpu',
    '--no-first-run'
  ], { stdio: 'ignore' });

  await sleep(1500);
  const versionInfo = await getJson('http://localhost:9222/json/version');
  const targets = await getJson('http://localhost:9222/json/list');
  const pageTarget = targets.find(t => t.type === 'page') || targets[0];
  const cdp = new CDPClient(pageTarget.webSocketDebuggerUrl);
  await cdp.connect();

  await cdp.send('Page.enable');
  await cdp.send('Runtime.enable');
  await cdp.send('Network.enable');
  await cdp.send('Network.clearBrowserCookies');

  console.log('1. Navigating to admin/login.php...');
  await cdp.send('Page.navigate', { url: `${BASE_URL}/admin/login.php` });
  await cdp.waitForUrl(u => u.includes('login.php'));
  await sleep(500);

  console.log('2. Filling credentials...');
  await cdp.fill('input[name="identifier"]', 'admin@test.sanskaar.local');
  await cdp.fill('input[name="password"]', 'Adm!TempInit#901');

  console.log('3. Submitting login form...');
  await cdp.click('form button[type="submit"]');

  const urlAfterLogin = await cdp.waitForUrl(u => u.includes('change-password.php'));
  console.log('   URL after login (Mandatory Password Setup):', urlAfterLogin);
  await sleep(500);

  console.log('4. Filling new password on change-password.php...');
  await cdp.fill('input[name="current_password"]', 'Adm!TempInit#901');
  await cdp.fill('input[name="new_password"]', 'NewAdmin@2026!Secure');
  await cdp.fill('input[name="confirm_password"]', 'NewAdmin@2026!Secure');

  console.log('5. Submitting change password form...');
  await cdp.click('form button[type="submit"]');

  const urlAfterPw = await cdp.waitForUrl(u => u.includes('onboarding-verify.php'));
  console.log('   URL after password setup (Profile Verification):', urlAfterPw);
  await sleep(500);

  console.log('6. Checking acknowledgment on onboarding-verify.php...');
  await cdp.click('input[name="acknowledge_obligations"]');

  console.log('7. Submitting profile verification...');
  await cdp.click('form button[type="submit"]');

  const urlFinal = await cdp.waitForUrl(u => u.includes('index.php'));
  console.log('   Final URL after onboarding completion:', urlFinal);
  console.log('   Final Page Title:', await cdp.eval('document.title'));

  cdp.close();
  chromeProcess.kill();
  console.log('\nFULL ONBOARDING CHAIN VERIFIED IN REAL BROWSER SUCCESSFULLY!');
}

test().catch(console.error);
