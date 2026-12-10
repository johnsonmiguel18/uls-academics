// Mobile menu button. Printed inline in layouts/app.blade.php (App\Support\Asset::inlineScript, with the CSP nonce),
// so it works as soon as the header is parsed, also while site.js is loading, missing or stale. The production
// build obfuscates it like site.js; without a build the page gets this file as it is.
(() => {
    const toggle = document.querySelector('.ac-nav-toggle');
    if (! toggle) return;
    const setOpen = (open) => {
        document.body.classList.toggle('ac-nav-open', open);
        toggle.setAttribute('aria-expanded', open);
    };
    toggle.addEventListener('click', () => setOpen(! document.body.classList.contains('ac-nav-open')));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && document.body.classList.contains('ac-nav-open')) {
            setOpen(false);
            toggle.focus();
        }
    });
})();
