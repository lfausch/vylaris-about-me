// Progressive enhancement only; every page works without this file.
const reveal = new IntersectionObserver((entries) => {
    for (const entry of entries) {
        if (!entry.isIntersecting) continue;
        const el = entry.target;
        el.classList.add('shown', `anim-${el.dataset.animation}`);
        reveal.unobserve(el);
    }
}, { threshold: 0.1 });
document.querySelectorAll('[data-animation]').forEach((el) => {
    if (el.dataset.animation !== 'none') {
        el.classList.add('reveal');
        reveal.observe(el);
    }
});

document.querySelectorAll('[data-countdown]').forEach((el) => {
    const target = new Date(el.dataset.countdown).getTime();
    const tick = () => {
        const s = Math.max(0, Math.floor((target - Date.now()) / 1000));
        el.textContent = `${Math.floor(s / 86400)}d ${Math.floor(s / 3600) % 24}h ${Math.floor(s / 60) % 60}m ${s % 60}s`;
    };
    tick();
    setInterval(tick, 1000);
});

// window.vamTrack('newsletter', 'conversion')
window.vamTrack = (name, type = 'custom') => {
    const slug = document.body.dataset.slug;
    if (!slug) return;
    navigator.sendBeacon(`/e/${slug}`, new Blob([JSON.stringify({ name, type })], { type: 'application/json' }));
};
document.querySelectorAll('[data-track]').forEach((el) => el.addEventListener('click', () => window.vamTrack(el.dataset.track)));

// Consent gate: external trackers load only after an explicit yes.
const banner = document.querySelector('#consent');
if (banner) {
    const key = 'vam-consent';
    const read = () => { try { return localStorage.getItem(key); } catch { return null; } };
    const load = () => {
        const { ga4, gtm, matomo, site } = banner.dataset;
        const script = (src) => { const s = document.createElement('script'); s.async = true; s.src = src; s.nonce = banner.dataset.nonce; document.head.append(s); };
        window.dataLayer = window.dataLayer || [];
        if (ga4) {
            script(`https://www.googletagmanager.com/gtag/js?id=${ga4}`);
            const gtag = function () { window.dataLayer.push(arguments); };
            gtag('js', new Date());
            gtag('config', ga4, { anonymize_ip: true });
        }
        if (gtm) {
            window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' });
            script(`https://www.googletagmanager.com/gtm.js?id=${gtm}`);
        }
        if (matomo && Number(site)) {
            window._paq = [['disableCookies'], ['trackPageView'], ['setTrackerUrl', `${matomo.replace(/\/$/, '')}/matomo.php`], ['setSiteId', site]];
            script(`${matomo.replace(/\/$/, '')}/matomo.js`);
        }
    };
    const decide = (value) => {
        try { localStorage.setItem(key, value); } catch { /* storage unavailable */ }
        banner.hidden = true;
        if (value === 'yes') load();
    };
    banner.querySelectorAll('[data-consent]').forEach((b) => b.addEventListener('click', () => decide(b.dataset.consent)));
    if (read() === 'yes') load(); else if (read() === null) banner.hidden = false;
}
