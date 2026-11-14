// Sanskaar ERP - Bilingual Localization Engine (English & Nepali)
window.SanskaarLanguage = (function() {
  function normalizeLang(lang) {
    if (lang === 'np_en' || lang === 'ne') return 'ne';
    return 'en';
  }

  let currentLang = (typeof window !== 'undefined' && window.SANSKAAR_DEFAULT_LANG) 
                    ? normalizeLang(window.SANSKAAR_DEFAULT_LANG) 
                    : 'en';

  function init() {
    if (typeof window !== 'undefined' && window.SANSKAAR_DEFAULT_LANG) {
      currentLang = normalizeLang(window.SANSKAAR_DEFAULT_LANG);
      localStorage.setItem('sanskaar_lang', currentLang);
    }
    applyLanguage(currentLang);
  }

  function getLang() {
    return currentLang;
  }

  function setLang(lang, syncBackend = true) {
    const normalized = normalizeLang(lang);
    const dbValue = (normalized === 'ne') ? 'np_en' : 'en_np';
    currentLang = normalized;
    if (typeof localStorage !== 'undefined') {
      localStorage.setItem('sanskaar_lang', normalized);
    }
    if (typeof document !== 'undefined') {
      document.cookie = "sanskaar_lang=" + normalized + "; path=/; max-age=31536000; SameSite=Lax";
    }
    applyLanguage(normalized);
    if (typeof window !== 'undefined' && typeof window.dispatchEvent === 'function') {
      window.dispatchEvent(new CustomEvent('sanskaar:languageChanged', { detail: { lang: normalized } }));
    }

    if (syncBackend && typeof fetch !== 'undefined') {
      let endpoint = '/admin/set-language.php';
      if (typeof window !== 'undefined' && window.location) {
        endpoint = window.location.pathname.indexOf('/admin/') !== -1 ? 'set-language.php' : '../admin/set-language.php';
      }
      if (typeof window !== 'undefined' && window.SanskaarConfig && window.SanskaarConfig.setLangUrl) {
        endpoint = window.SanskaarConfig.setLangUrl;
      }
      const csrf = (typeof window !== 'undefined' && window.SANSKAAR_CSRF_TOKEN) ? window.SANSKAAR_CSRF_TOKEN : '';

      const bodyData = 'ui_language=' + encodeURIComponent(dbValue) + 
                       '&lang=' + encodeURIComponent(normalized) +
                       (csrf ? '&csrf_token=' + encodeURIComponent(csrf) : '');

      fetch(endpoint, {
        method: 'POST',
        headers: { 
          'Content-Type': 'application/x-www-form-urlencoded',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: bodyData
      })
      .then(function(res) {
        return res.json().catch(function() { return {}; });
      })
      .then(function() {
        if (typeof window !== 'undefined') {
          window.location.reload();
        }
      })
      .catch(function() {
        if (typeof window !== 'undefined') {
          window.location.reload();
        }
      });
    }
  }

  function t(key, fallback = '') {
    const dict = (typeof window !== 'undefined' && window.SANSKAAR_TRANSLATIONS) ? window.SANSKAAR_TRANSLATIONS[currentLang] : null;
    if (dict && dict[key] !== undefined && dict[key] !== '') {
      return dict[key];
    }
    // Fallback to English if missing in Nepali
    if (typeof window !== 'undefined' && window.SANSKAAR_TRANSLATIONS && window.SANSKAAR_TRANSLATIONS.en && window.SANSKAAR_TRANSLATIONS.en[key] !== undefined && window.SANSKAAR_TRANSLATIONS.en[key] !== '') {
      return window.SANSKAAR_TRANSLATIONS.en[key];
    }
    if (fallback && fallback !== key) {
      return fallback;
    }
    // NEVER expose raw snake_case or slug keys to user
    return key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
  }

  function applyLanguage(lang) {
    if (typeof document === 'undefined') return;
    if (document.documentElement) {
      document.documentElement.lang = lang;
    }
    if (typeof window !== 'undefined') {
      window.SanskaarCurrentLang = lang;
    }
    
    // Update all elements with data-i18n
    const elements = document.querySelectorAll('[data-i18n]');
    elements.forEach(el => {
      const key = el.getAttribute('data-i18n');
      if (key) {
        const isInput = (el.tagName === 'INPUT' && (el.type === 'text' || el.type === 'search' || el.type === 'email'));
        const existingText = isInput ? (el.placeholder || '') : el.textContent.trim();
        const translated = t(key, existingText);
        // CRITICAL: NEVER overwrite with raw slug key
        if (translated && translated !== key) {
          if (isInput) {
            el.placeholder = translated;
          } else {
            el.textContent = translated;
          }
        }
      }
    });

    // Update placeholders
    const phElements = document.querySelectorAll('[data-i18n-placeholder]');
    phElements.forEach(el => {
      const key = el.getAttribute('data-i18n-placeholder');
      if (key) {
        const existingPh = el.placeholder || '';
        const translated = t(key, existingPh);
        if (translated && translated !== key) {
          el.placeholder = translated;
        }
      }
    });

    // Update titles
    const titleElements = document.querySelectorAll('[data-i18n-title]');
    titleElements.forEach(el => {
      const key = el.getAttribute('data-i18n-title');
      if (key) {
        const existingTitle = el.title || '';
        const translated = t(key, existingTitle);
        if (translated && translated !== key) {
          el.title = translated;
        }
      }
    });

    // Update active button state in language switcher
    const btnEn = document.getElementById('btn-lang-en');
    const btnNe = document.getElementById('btn-lang-ne');
    if (btnEn && btnNe) {
      if (lang === 'en') {
        btnEn.className = 'px-2 py-0.5 rounded text-[11px] font-bold bg-[#E8752F] text-white shadow-2xs';
        btnNe.className = 'px-2 py-0.5 rounded text-[11px] font-semibold text-slate-500 hover:text-slate-900';
      } else {
        btnNe.className = 'px-2 py-0.5 rounded text-[11px] font-bold bg-[#E8752F] text-white shadow-2xs';
        btnEn.className = 'px-2 py-0.5 rounded text-[11px] font-semibold text-slate-500 hover:text-slate-900';
      }
    }
  }

  window.toggleLang = function() {
    var cur = (window.SanskaarLanguage && window.SanskaarLanguage.getLang) ? window.SanskaarLanguage.getLang() : 'en';
    var next = (cur === 'ne') ? 'en_np' : 'np_en';
    if (window.SanskaarLanguage && window.SanskaarLanguage.setLang) {
      window.SanskaarLanguage.setLang(next);
    }
  };

  // Expose global shorthand t
  window.t = function(k, fb) {
    return t(k, fb);
  };

  return {
    init,
    getLang,
    setLang,
    t,
    applyLanguage
  };
})();

// Auto-run on DOMContentLoaded
document.addEventListener('DOMContentLoaded', () => {
  window.SanskaarLanguage.init();
});
