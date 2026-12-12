import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import { pos } from './pos';
import { scanner } from './scanner';

window.Chart = Chart;
window.Alpine = Alpine;

const setCookie = (k, v) => (document.cookie = `${k}=${v};path=/;max-age=31536000;SameSite=Lax`);
window.setCookie = setCookie;

// UI preferences kept in the browser: dark mode, font scale, sidebar, mobile preview.
Alpine.store('ui', {
    dark: localStorage.getItem('dark') !== null ? localStorage.getItem('dark') === '1' : document.documentElement.dataset.darkDefault === '1',
    scale: parseFloat(localStorage.getItem('scale') || '1'),
    sidebar: window.innerWidth >= 1024 ? localStorage.getItem('sidebar') !== '0' : false,
    mobile: localStorage.getItem('mobilePreview') === '1',
    init() { this.apply(); },
    apply() {
        document.documentElement.classList.toggle('dark', this.dark);
        document.documentElement.style.setProperty('--scale', this.scale);
        document.documentElement.classList.toggle('mobile-preview', this.mobile);
    },
    toggleDark() { this.dark = !this.dark; localStorage.setItem('dark', this.dark ? '1' : '0'); this.apply(); },
    font(step) { this.scale = step === 0 ? 1 : Math.min(1.3, Math.max(0.85, +(this.scale + step).toFixed(2))); localStorage.setItem('scale', this.scale); this.apply(); },
    toggleSidebar() { this.sidebar = !this.sidebar; if (window.innerWidth >= 1024) localStorage.setItem('sidebar', this.sidebar ? '1' : '0'); },
    toggleMobile() { this.mobile = !this.mobile; localStorage.setItem('mobilePreview', this.mobile ? '1' : '0'); this.apply(); },
});

window.toggleNumerals = (current) => { setCookie('numerals', current === 'bn' ? 'en' : 'bn'); location.reload(); };
window.setLang = (l) => { setCookie('lang', l); location.reload(); };

// Bangla digits + lakh grouping on the client (POS totals etc.)
const BN = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
window.numMode = document.documentElement.dataset.numerals || 'bn';
window.bn = (v) => (window.numMode === 'bn' ? String(v).replace(/\d/g, (d) => BN[d]) : String(v));
window.taka = (v, dec = 2) => {
    const n = Number(v || 0), neg = n < 0;
    let [i, f] = Math.abs(n).toFixed(dec).split('.');
    if (i.length > 3) i = i.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',') + ',' + i.slice(-3);
    return (neg ? '-' : '') + (document.documentElement.dataset.currency || '৳') + window.bn(i + (dec ? '.' + f : ''));
};
window.toEnDigits = (s) => String(s ?? '').replace(/[০-৯]/g, (d) => BN.indexOf(d));

window.copyText = async (t, el) => {
    try { await navigator.clipboard.writeText(t); if (el) { const o = el.innerText; el.innerText = '✓'; setTimeout(() => (el.innerText = o), 1200); } } catch (e) { prompt('Copy:', t); }
};

Alpine.data('pos', pos);
Alpine.data('scanner', scanner);

// Simple confirm for delete forms: <form data-confirm="...">
document.addEventListener('submit', (e) => {
    const msg = e.target.dataset?.confirm;
    if (msg && !confirm(msg)) e.preventDefault();
});

Alpine.start();

if ('serviceWorker' in navigator && location.protocol === 'https:') {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}
