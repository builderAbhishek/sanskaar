/**
 * Sanskaar ERP v2.1 — Phase 6: Independent Real Browser E2E Audit
 * Headless Google Chrome via Chrome DevTools Protocol (CDP) & Native WebSockets
 */

const { spawn, execSync } = require('child_process');
const http = require('http');
const fs = require('fs');
const path = require('path');

const CHROME_PATH = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const USER_DATA_DIR = 'C:\\tmp\\phase6_chrome_audit';
const EVIDENCE_DIR = path.join(__dirname, 'phase6_browser_evidence');
const BASE_URL = 'http://127.0.0.1:8088';
const PHP_PATH = 'C:\\tools\\php\\php.exe';

if (!fs.existsSync(EVIDENCE_DIR)) {
  fs.mkdirSync(EVIDENCE_DIR, { recursive: true });
}

function sleep(ms) {
  return new Promise(resolve => setTimeout(resolve, ms));
}

function resetFixtures() {
  execSync(`"${PHP_PATH}" "${path.join(__dirname, 'phase6_reset_fixtures.php')}"`, { stdio: 'ignore' });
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
    this.exceptions = [];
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
        } else if (msg.method === 'Runtime.consoleAPICalled') {
          const text = msg.params.args.map(a => a.value || a.description || '').join(' ');
          this.consoleLogs.push({ type: msg.params.type, text, timestamp: Date.now() });
        } else if (msg.method === 'Runtime.exceptionThrown') {
          this.exceptions.push({ text: msg.params.exceptionDetails.text, details: msg.params.exceptionDetails });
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

  async setCheckbox(selector, checked) {
    for (let i = 0; i < 40; i++) {
      try {
        const ok = await this.eval(`(() => {
          const el = document.querySelector('${selector}');
          if (el) { 
            el.checked = ${checked}; 
            if (!${checked}) el.removeAttribute('required');
            return true; 
          }
          return false;
        })()`);
        if (ok) return;
      } catch (e) {}
      await sleep(100);
    }
    throw new Error('Checkbox not found: ' + selector);
  }

  async waitForUrl(predicate, timeout = 10000) {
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

  async captureScreenshot(filename) {
    const screenshot = await this.send('Page.captureScreenshot', { format: 'png' });
    const fullPath = path.join(EVIDENCE_DIR, filename);
    fs.writeFileSync(fullPath, Buffer.from(screenshot.data, 'base64'));
    return fullPath;
  }

  async clearBrowserCookies() {
    await this.send('Network.clearBrowserCookies');
  }

  close() {
    if (this.ws) this.ws.close();
  }
}

async function runAudit() {
  console.log('====================================================================');
  console.log('SANSKAAR ERP v2.1 — PHASE 6: INDEPENDENT BROWSER E2E AUDIT');
  console.log('====================================================================');

  const envCheck = await new Promise((resolve) => {
    http.get(`${BASE_URL}/scratch/test_env_web.php`, (res) => {
      let data = '';
      res.on('data', c => data += c);
      res.on('end', () => resolve(data));
    }).on('error', () => resolve(''));
  });

  if (!envCheck.includes('sanskaar_test_db')) {
    throw new Error('Isolated server at ' + BASE_URL + ' is not connected to sanskaar_test_db!');
  }
  console.log('[SECURITY PRE-FLIGHT] Verified: Connected to isolated test DB (sanskaar_test_db).\n');

  console.log('Spawning Headless Chrome Instance on port 9333...');
  try {
    if (fs.existsSync(USER_DATA_DIR)) fs.rmSync(USER_DATA_DIR, { recursive: true, force: true });
  } catch (e) {}
  const chromeProcess = spawn(CHROME_PATH, [
    '--headless=new',
    '--remote-debugging-port=9333',
    `--user-data-dir=${USER_DATA_DIR}`,
    '--disable-gpu',
    '--no-first-run'
  ], { stdio: 'ignore' });

  await sleep(1500);
  const versionInfo = await getJson('http://localhost:9333/json/version');
  const targets = await getJson('http://localhost:9333/json/list');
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

  const roleSpecs = [
    {
      role: 'Super Admin',
      portal: 'admin',
      identifier: 'admin@test.sanskaar.local',
      schoolCode: null,
      tempPass: 'Adm!TempInit#901',
      ackSelector: 'input[name="acknowledge_obligations"]',
      dashboardName: 'index.php'
    },
    {
      role: 'School Manager',
      portal: 'school',
      identifier: 'manager.alpha@test.sanskaar.local',
      schoolCode: 'TEST-SCH-01',
      tempPass: 'Mgr!TempInit#902',
      ackSelector: 'input[name="acknowledge_school"]',
      dashboardName: 'index.php'
    },
    {
      role: 'Principal',
      portal: 'principal',
      identifier: 'principal.alpha@test.sanskaar.local',
      schoolCode: 'TEST-SCH-01',
      tempPass: 'Prn!TempInit@903',
      ackSelector: 'input[name="acknowledge_principal"]',
      dashboardName: 'index.php'
    },
    {
      role: 'Accountant',
      portal: 'accountant',
      identifier: 'accountant.alpha@test.sanskaar.local',
      schoolCode: 'TEST-SCH-01',
      tempPass: 'Acc!TempInit@904',
      ackSelector: 'input[name="acknowledge_finance"]',
      dashboardName: 'index.php'
    },
    {
      role: 'Teacher',
      portal: 'teacher',
      identifier: 'tch.math@test.sanskaar.local',
      schoolCode: 'TEST-SCH-01',
      tempPass: 'Tch!TempInit@905',
      ackSelector: 'input[name="acknowledge_faculty"]',
      dashboardName: 'index.php'
    },
    {
      role: 'Student',
      portal: 'student',
      identifier: 'STU-101-01',
      schoolCode: 'TEST-SCH-01',
      tempPass: 'Stu!TempInit@906',
      ackSelector: 'input[name="acknowledge_student"]',
      dashboardName: 'index.php'
    }
  ];

  const auditLog = [];

  for (const spec of roleSpecs) {
    console.log(`\n====================================================================`);
    console.log(`AUDITING ROLE: ${spec.role.toUpperCase()} (Portal: /${spec.portal}/)`);
    console.log(`====================================================================`);

    for (const vp of viewports) {
      console.log(`\n--- Viewport: ${vp.name.toUpperCase()} (${vp.width}x${vp.height}) ---`);

      // 1. Reset fixture before run to guarantee fresh onboarding state
      resetFixtures();
      await cdp.clearBrowserCookies();

      await cdp.send('Emulation.setDeviceMetricsOverride', {
        width: vp.width,
        height: vp.height,
        deviceScaleFactor: 1,
        mobile: vp.mobile
      });

      // Stage A: Login Page
      const loginUrl = `${BASE_URL}/${spec.portal}/login.php`;
      await cdp.send('Page.navigate', { url: loginUrl });
      await cdp.waitForUrl(u => u.includes('login.php'));
      await sleep(600);

      const loginOverflow = await cdp.eval('document.documentElement.scrollWidth > window.innerWidth');
      const loginShot = await cdp.captureScreenshot(`01_login_${spec.portal}_${vp.name}.png`);
      console.log(`  [A] Login Page: ${path.basename(loginShot)} (Overflow: ${loginOverflow})`);

      // Fill login credentials
      await cdp.fill('input[name="identifier"]', spec.identifier);
      if (spec.schoolCode) {
        await cdp.fill('input[name="school_code"]', spec.schoolCode);
      }
      await cdp.fill('input[name="password"]', spec.tempPass);

      // Submit login
      await cdp.click('form button[type="submit"]');

      // Stage B: Mandatory Password Setup
      const cpUrl = await cdp.waitForUrl(u => u.includes('change-password.php'));
      await sleep(600);
      const cpOverflow = await cdp.eval('document.documentElement.scrollWidth > window.innerWidth');
      const cpShot = await cdp.captureScreenshot(`02_stepper_change_password_${spec.portal}_${vp.name}.png`);
      console.log(`  [B] Mandatory Password Setup: ${path.basename(cpShot)} (URL: ${cpUrl}, Overflow: ${cpOverflow})`);

      // Validation Error Test in Primary Viewport (Desktop only to prevent redundant runs)
      if (vp.name === 'desktop') {
        await cdp.fill('input[name="current_password"]', spec.tempPass);
        await cdp.fill('input[name="new_password"]', 'NewSecure@2026!' + spec.portal);
        await cdp.fill('input[name="confirm_password"]', 'MISMATCH_PASSWORD_TEST');
        await cdp.click('form button[type="submit"]');
        await sleep(800);

        const valErrShot = await cdp.captureScreenshot(`03_password_validation_error_${spec.portal}.png`);
        console.log(`  [B.1] Password Validation Error Banner: ${path.basename(valErrShot)}`);
      }

      // Submit Valid Password
      const validNewPw = 'NewSecure@2026!' + spec.portal;
      await cdp.fill('input[name="current_password"]', spec.tempPass);
      await cdp.fill('input[name="new_password"]', validNewPw);
      await cdp.fill('input[name="confirm_password"]', validNewPw);
      await cdp.click('form button[type="submit"]');

      // Stage C: Profile Verification
      const ovUrl = await cdp.waitForUrl(u => u.includes('onboarding-verify.php'));
      await sleep(600);
      const ovOverflow = await cdp.eval('document.documentElement.scrollWidth > window.innerWidth');
      const ovShot = await cdp.captureScreenshot(`04_profile_verify_${spec.portal}_${vp.name}.png`);
      console.log(`  [C] Profile Verification: ${path.basename(ovShot)} (URL: ${ovUrl}, Overflow: ${ovOverflow})`);

      // Validation Error Test for Missing Acknowledgment in Primary Viewport
      if (vp.name === 'desktop') {
        // Uncheck required acknowledgment to test server-side enforcement
        await cdp.setCheckbox(spec.ackSelector, false);
        await cdp.click('form button[type="submit"]');
        await sleep(800);

        const valAckShot = await cdp.captureScreenshot(`05_verify_validation_error_${spec.portal}.png`);
        console.log(`  [C.1] Missing Acknowledgment Error Banner: ${path.basename(valAckShot)}`);
      }

      // Check acknowledgment and complete onboarding
      await cdp.setCheckbox(spec.ackSelector, true);
      await cdp.click('form button[type="submit"]');

      // Stage D: Post-Onboarding Dashboard Access
      const dashUrl = await cdp.waitForUrl(u => u.includes('index.php'));
      await sleep(600);
      const dashOverflow = await cdp.eval('document.documentElement.scrollWidth > window.innerWidth');
      const dashShot = await cdp.captureScreenshot(`06_dashboard_${spec.portal}_${vp.name}.png`);
      console.log(`  [D] Dashboard Unlocked: ${path.basename(dashShot)} (URL: ${dashUrl}, Overflow: ${dashOverflow})`);

      // Stage E: Subsequent Voluntary Password Change (Desktop)
      if (vp.name === 'desktop') {
        await cdp.send('Page.navigate', { url: `${BASE_URL}/${spec.portal}/change-password.php` });
        await cdp.waitForUrl(u => u.includes('change-password.php'));
        await sleep(500);

        const cancelLinkExists = await cdp.eval('Boolean(document.querySelector("a[href*=\'index.php\']"))');
        const volShot = await cdp.captureScreenshot(`07_voluntary_change_password_${spec.portal}.png`);
        console.log(`  [E] Voluntary Password Change: ${path.basename(volShot)} (Cancel & Return: ${cancelLinkExists})`);
      }

      auditLog.push({
        role: spec.role,
        portal: spec.portal,
        viewport: vp.name,
        width: vp.width,
        height: vp.height,
        loginSuccess: true,
        passwordSetupSuccess: true,
        profileVerifySuccess: true,
        dashboardSuccess: true,
        horizontalOverflow: dashOverflow
      });
    }
  }

  console.log('\n====================================================================');
  console.log('PHASE 6 REAL BROWSER AUDIT SUMMARY');
  console.log('====================================================================');
  console.log(`Total Audit Sessions Completed: ${auditLog.length}`);
  console.log(`Total Console Messages Logged:  ${cdp.consoleLogs.length}`);
  console.log(`Total Uncaught Exceptions:      ${cdp.exceptions.length}`);
  console.log(`Total Evidence Screenshots:     ${fs.readdirSync(EVIDENCE_DIR).length}`);

  cdp.close();
  chromeProcess.kill();

  fs.writeFileSync(path.join(__dirname, 'phase6_browser_results.json'), JSON.stringify({
    totalSessions: auditLog.length,
    sessions: auditLog,
    consoleLogCount: cdp.consoleLogs.length,
    exceptionCount: cdp.exceptions.length,
    evidenceFiles: fs.readdirSync(EVIDENCE_DIR)
  }, null, 2));

  console.log('Results written to phase6_browser_results.json');
}

runAudit().catch(err => {
  console.error('\n[FATAL AUDIT FAILURE]:', err);
  process.exit(1);
});
