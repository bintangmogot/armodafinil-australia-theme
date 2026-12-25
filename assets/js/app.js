/**
 * Armodafinil Australia — Main JavaScript
 *
 * =====================================================
 * 🔰 JS GUIDE:
 * =====================================================
 * This is plain JavaScript — no jQuery needed!
 * WordPress loads this file in the footer (see inc/enqueue.php).
 *
 * Add any interactive features here:
 * - Mobile menu toggle (already done below)
 * - Scroll animations
 * - GSAP animations
 * - Modal popups
 * etc.
 * =====================================================
 */

document.addEventListener('DOMContentLoaded', () => {

    // ── Waklert-Style Mobile Nav Drawer & Submenu Accordion ───────
    const menuOpen = document.getElementById('mobile-menu-open');
    const menuClose = document.getElementById('mobile-menu-close');
    const menuDrawer = document.getElementById('mobile-menu-drawer');
    const menuOverlay = document.getElementById('mobile-menu-overlay');

    function openMenu() {
        if (!menuDrawer || !menuOverlay) return;
        menuOverlay.classList.remove('hidden');
        menuOverlay.classList.add('block');
        menuOverlay.setAttribute('aria-hidden', 'false');
        menuDrawer.classList.remove('-translate-x-full');
        menuDrawer.classList.add('translate-x-0');
        menuDrawer.setAttribute('aria-hidden', 'false');
        if (menuOpen) menuOpen.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
    }

    function closeMenu() {
        if (!menuDrawer || !menuOverlay) return;
        menuOverlay.classList.add('hidden');
        menuOverlay.classList.remove('block');
        menuOverlay.setAttribute('aria-hidden', 'true');
        menuDrawer.classList.add('-translate-x-full');
        menuDrawer.classList.remove('translate-x-0');
        menuDrawer.setAttribute('aria-hidden', 'true');
        if (menuOpen) menuOpen.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
    }

    if (menuOpen) menuOpen.addEventListener('click', openMenu);
    if (menuClose) menuClose.addEventListener('click', closeMenu);
    if (menuOverlay) menuOverlay.addEventListener('click', closeMenu);

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && menuDrawer && menuDrawer.classList.contains('translate-x-0')) {
            closeMenu();
        }
    });

    // Mobile Navigation Submenu Accordion
    document.querySelectorAll('.mobile-nav .menu-item-has-children').forEach((item) => {
        const toggleBtn = item.querySelector('.mobile-submenu-toggle');
        const subMenu = item.querySelector('.sub-menu');
        const link = item.querySelector('a');

        if (!subMenu) return;

        function toggleSubmenu(e) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }
            const isOpen = subMenu.classList.contains('is-open');
            subMenu.classList.toggle('is-open', !isOpen);
            if (toggleBtn) {
                toggleBtn.classList.toggle('is-active', !isOpen);
                toggleBtn.setAttribute('aria-expanded', String(!isOpen));
            }
        }

        if (toggleBtn) {
            toggleBtn.addEventListener('click', toggleSubmenu);
        }

        if (link) {
            const href = (link.getAttribute('href') || '').trim();
            if (!href || href === '#' || href === 'javascript:void(0)') {
                link.addEventListener('click', toggleSubmenu);
            }
        }
    });

    // ── Header Shadow on Scroll ─────────────────────────
    const header = document.getElementById('site-header');

    if (header) {
        window.addEventListener('scroll', () => {
            if (window.scrollY > 10) {
                header.classList.add('shadow-md');
            } else {
                header.classList.remove('shadow-md');
            }
        }, { passive: true });
    }

    // ── Excerpt Read More Toggle ─────────────────────────
    document.addEventListener('click', (e) => {
        const toggleBtn = e.target.closest('.read-more-toggle');
        if (!toggleBtn) return;

        e.preventDefault();
        e.stopPropagation();

        const parent = toggleBtn.closest('.product-excerpt');
        if (!parent) return;

        const shortSpan = parent.querySelector('.excerpt-short');
        const fullSpan = parent.querySelector('.excerpt-full');

        if (shortSpan && fullSpan) {
            const isHidden = fullSpan.classList.contains('hidden');
            if (isHidden) {
                fullSpan.classList.remove('hidden');
                shortSpan.classList.add('hidden');
                toggleBtn.textContent = 'Read less <<';
            } else {
                fullSpan.classList.add('hidden');
                shortSpan.classList.remove('hidden');
                toggleBtn.textContent = 'Read more >>';
            }
        }
    }, true);

    // ── Auto-inject AOS to major sections for all pages ──
    const animateElements = document.querySelectorAll('main section:not(.hero), .woocommerce-products-header, ul.products > li.product, .woocommerce-cart-form, .cart-collaterals, form.checkout > *, .woocommerce-order, article.post, .woocommerce-MyAccount-content');
    
    // Find the first major element on the page
    let firstSection = null;
    if (animateElements.length > 0) {
        firstSection = animateElements[0];
    }

    animateElements.forEach((el) => {
        // If this is the very first section on the page, give it a cascading entrance
        if (el === firstSection && !el.classList.contains('product')) {
            let innerContainer = el.querySelector('.max-w-7xl, .max-w-4xl, .container');
            if (!innerContainer) innerContainer = el;
            
            let delay = 0;
            Array.from(innerContainer.children).forEach((child) => {
                if (!['SCRIPT', 'STYLE', 'BR'].includes(child.tagName) && !child.hasAttribute('data-aos')) {
                    child.setAttribute('data-aos', 'fade-up');
                    child.setAttribute('data-aos-delay', delay.toString());
                    delay += 100;
                    if (delay > 600) delay = 600;
                }
            });
        } else {
            // For all other sections down the page, just fade the whole block up
            if (!el.hasAttribute('data-aos')) {
                el.setAttribute('data-aos', 'fade-up');
                el.setAttribute('data-aos-offset', '50');
            }
        }
    });

    // ── Initialize AOS Animations ────────────────────────
    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 800,
            once: true, // whether animation should happen only once - while scrolling down
            offset: 50, // lower offset so things trigger easier
            easing: 'ease-out-cubic',
        });
        
        // Ensure animations at the very top trigger immediately on load
        // Sometimes images take a moment to load and push content around, blocking AOS from firing.
        window.addEventListener('load', () => {
            AOS.refresh();
            // Force a scroll event just in case
            window.dispatchEvent(new Event('scroll'));
        });
    }

    // ── Auto-fix Email Links (ensures mailto: instead of 404 relative URLs) ──
    const emailPattern = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
    
    // 1. Scan and normalize existing <a> tags in DOM
    document.querySelectorAll('a[href]').forEach((link) => {
        const href = (link.getAttribute('href') || '').trim();
        if (emailPattern.test(href)) {
            link.setAttribute('href', `mailto:${href}`);
        }
    });

    // 2. Event delegation catch-all for any clicked link
    document.addEventListener('click', (e) => {
        const link = e.target.closest('a');
        if (!link) return;
        const href = (link.getAttribute('href') || '').trim();
        if (emailPattern.test(href)) {
            link.setAttribute('href', `mailto:${href}`);
        }
    });

});
