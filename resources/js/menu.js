// Header menus: the phone menu button, the dropdowns in the menu (<details>, which open without JavaScript), and the
// Global pages' "Previous page" button.
// Printed inline in layouts/app.blade.php (App\Support\Asset::inlineScript, with the CSP nonce), so it works as soon
// as the header is parsed, also while site.js is loading, missing or stale. The production build obfuscates it like
// site.js; without a build the page gets this file as it is.
(() => {
    const toggle = document.querySelector('.ac-nav-toggle');
    const nav = document.getElementById(toggle?.getAttribute('aria-controls') || 'acNav');
    const isOpen = () => document.body.classList.contains('ac-nav-open');
    const setOpen = (open) => {
        document.body.classList.toggle('ac-nav-open', open);
        toggle?.setAttribute('aria-expanded', open);
    };
    const openDropdowns = () => (nav ? [...nav.querySelectorAll('details[open]')] : []);

    toggle?.addEventListener('click', () => setOpen(! isOpen()));

    // A tap or click anywhere else closes what is open. pointerdown, not click: iPhones send no click to the page
    // for taps on plain text or pictures.
    document.addEventListener('pointerdown', (event) => {
        if (isOpen() && ! nav?.contains(event.target) && ! toggle?.contains(event.target)) setOpen(false);
        openDropdowns().forEach((menu) => menu.contains(event.target) || menu.removeAttribute('open'));
    });

    // Choosing a link in the phone menu closes it, also a link to a section of the same page.
    nav?.addEventListener('click', (event) => {
        if (isOpen() && event.target.closest('a[href]')) setOpen(false);
    });

    // "Previous page" (Global pages' top bar): shown only when this tab has a page to go back to.
    document.querySelectorAll('[data-back]').forEach((button) => {
        if (window.history.length < 2) return;
        button.hidden = false;
        button.addEventListener('click', () => window.history.back());
    });

    // Escape closes the innermost open thing and puts the keyboard focus back on what opened it.
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        const [menu] = openDropdowns();
        if (menu) {
            menu.removeAttribute('open');
            menu.querySelector('summary')?.focus();
        } else if (isOpen()) {
            setOpen(false);
            toggle?.focus();
        }
    });
})();
