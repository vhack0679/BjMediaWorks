// Asset version to apply to linked CSS/JS so cache-busting is consistent across pages.
const ASSET_VERSION = '1.2';

// Ensure the currently loaded script is the versioned one. If not, load the versioned script.
const currentScript = document.currentScript || (function(){ const scripts = document.getElementsByTagName('script'); return scripts[scripts.length-1]; })();
const isVersioned = currentScript && currentScript.src && currentScript.src.indexOf('?v=' + ASSET_VERSION) !== -1;
if (!isVersioned) {
  try {
    const vSrc = (currentScript && currentScript.src) ? (currentScript.src + '?v=' + ASSET_VERSION) : (('service-pages.js?v=' + ASSET_VERSION));
    const s = document.createElement('script');
    s.src = vSrc;
    s.defer = true;
    document.head.appendChild(s);
    // Also update any stylesheet link references to include the version
    document.querySelectorAll('link[rel="stylesheet"]').forEach(link => {
      try {
        if (link.href && link.href.indexOf('service-pages.css') !== -1 && link.href.indexOf('?v=') === -1) {
          link.href = link.href + '?v=' + ASSET_VERSION;
        }
      } catch (err) {}
    });
  } catch (err) {
    console.error('Failed to inject versioned assets', err);
  }
}

// If React isn't present on the page, dynamically load React + Framer Motion
// then inject the React service page nav bundle.
function ensureReactServiceNav() {
  if (window.__reactServiceNav) return Promise.resolve();

  var tailwindConfig = {
    theme: {
      extend: {
        colors: {
          brand: {
            black: '#050505',
            dark: '#0f0f0f',
            gold: '#fbbf24',
            amber: '#d97706',
            muted: '#9ca3af'
          }
        },
        fontFamily: {
          display: ['"Playfair Display"', 'serif'],
          sans: ['"Inter"', 'sans-serif']
        }
      }
    }
  };

  var motionLib = window.Motion || window.framerMotion || window.motion || window['framer-motion'];
  var tailwindLoaded = !!window.tailwind && (typeof window.tailwind === 'function' || typeof window.tailwind.config !== 'undefined');

  if (!tailwindLoaded) {
    window.tailwind = window.tailwind || {};
    window.tailwind.config = Object.assign(window.tailwind.config || {}, tailwindConfig);
  }

  if (tailwindLoaded && window.React && window.ReactDOM && motionLib) {
    var s = document.createElement('script');
    s.type = 'text/javascript';
    s.src = 'service-pages-react.umd.js?v=' + ASSET_VERSION;
    document.head.appendChild(s);
    return Promise.resolve();
  }

  var libs = [];
  if (!tailwindLoaded) libs.push({ src: 'https://cdn.tailwindcss.com' });
  if (!window.React) libs.push({ src: 'https://unpkg.com/react@18/umd/react.development.js', attrs: { crossorigin: true } });
  if (!window.ReactDOM) libs.push({ src: 'https://unpkg.com/react-dom@18/umd/react-dom.development.js', attrs: { crossorigin: true } });
  if (!motionLib) libs.push({ src: 'https://unpkg.com/framer-motion@10.16.4/dist/framer-motion.js' });

  return new Promise(function (resolve) {
    var loadNext = function () {
      if (!libs.length) {
        var s = document.createElement('script');
        s.type = 'text/javascript';
        s.src = 'service-pages-react.umd.js?v=' + ASSET_VERSION;
        s.onload = function () { return setTimeout(resolve, 200); };
        s.onerror = function () { return setTimeout(resolve, 200); };
        document.head.appendChild(s);
        return;
      }
      var lib = libs.shift();
      var tag = document.createElement('script');
      tag.src = lib.src;
      if (lib.attrs) Object.keys(lib.attrs).forEach(function (k) { return tag.setAttribute(k, lib.attrs[k]); });
      tag.onload = loadNext;
      tag.onerror = loadNext;
      document.head.appendChild(tag);
    };
    loadNext();
  });
}

ensureReactServiceNav();
