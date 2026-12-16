// Prime Fitness — app.js
// Handles: FAQ accordion, mobile menu, password visibility

document.addEventListener('DOMContentLoaded', function () {

    // ── FAQ Accordion ─────────────────────────────────────────────────────────
    document.querySelectorAll('.faq-item > button').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const item = this.closest('.faq-item');
            const isOpen = item.classList.contains('open');
            // Close all
            document.querySelectorAll('.faq-item').forEach(function (el) {
                el.classList.remove('open');
            });
            // Toggle clicked
            if (!isOpen) {
                item.classList.add('open');
            }
        });
    });

    // ── Mobile Menu Toggle ────────────────────────────────────────────────────
    const menuToggle = document.getElementById('menuToggle');
    const mobileNav  = document.getElementById('mobileNav') || document.querySelector('.site-header nav');
    if (menuToggle && mobileNav) {
        const closeMobileNav = function () {
            mobileNav.classList.remove('nav-open');
            menuToggle.setAttribute('aria-expanded', 'false');
        };

        menuToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            const isOpen = mobileNav.classList.toggle('nav-open');
            menuToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        // Close on nav link/button click
        mobileNav.querySelectorAll('a, button').forEach(function (el) {
            el.addEventListener('click', closeMobileNav);
        });

        // Close when tapping outside header
        document.addEventListener('click', function (e) {
            if (mobileNav.classList.contains('nav-open') && !e.target.closest('.site-header')) {
                closeMobileNav();
            }
        });
    }

    // ── Password Visibility Toggle ────────────────────────────────────────────
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = document.getElementById(this.dataset.togglePassword);
            if (!target) return;
            const isPassword = target.type === 'password';
            target.type = isPassword ? 'text' : 'password';
            const label = this.querySelector('.toggle-label');
            if (label) label.textContent = isPassword ? 'Tutup' : 'Lihat';
        });
    });

    // ── Smooth Scroll for anchor links ────────────────────────────────────────
    document.querySelectorAll('a[href^="#"]').forEach(function (anchor) {
        anchor.addEventListener('click', function (e) {
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth' });
            }
        });
    });

    // ── Auto dismiss flash messages ───────────────────────────────────────────
    document.querySelectorAll('.flash-message').forEach(function (el) {
        setTimeout(function () {
            el.style.opacity = '0';
            setTimeout(function () { el.remove(); }, 400);
        }, 4000);
    });

    // ── Navbar sticky scroll ──────────────────────────────────────────────────
    const header = document.querySelector('.site-header');
    if (header) {
        let lastScroll = 0;
        window.addEventListener('scroll', function () {
            const current = window.scrollY;
            if (current > 80) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
            lastScroll = current;
        });
    }
});
