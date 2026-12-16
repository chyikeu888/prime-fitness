// Prime Fitness — app.js
// Handles: FAQ accordion, mobile menu, password visibility, scroll reveal, and kinetic micro-interactions

document.addEventListener('DOMContentLoaded', function () {
    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const canHover = window.matchMedia && window.matchMedia('(hover: hover)').matches;

    // ── FAQ Accordion ─────────────────────────────────────────────────────────
    document.querySelectorAll('.faq-item > button').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const item = this.closest('.faq-item');
            const isOpen = item.classList.contains('open');
            document.querySelectorAll('.faq-item').forEach(function (el) {
                el.classList.remove('open');
            });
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

        mobileNav.querySelectorAll('a, button').forEach(function (el) {
            el.addEventListener('click', closeMobileNav);
        });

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

    // ── Navbar sticky frosted glass on scroll ─────────────────────────────────
    const header = document.querySelector('.site-header');
    if (header) {
        const updateHeader = function () {
            header.classList.toggle('scrolled', window.scrollY > 72);
        };
        window.addEventListener('scroll', updateHeader, { passive: true });
        updateHeader();
    }

    // ── Scroll Reveal Staggered Entrance ──────────────────────────────────────
    if (!prefersReducedMotion && 'IntersectionObserver' in window) {
        const revealSelectors = [
            '.hero-feature',
            '.split-copy',
            '.cut-image',
            '.class-card',
            '.plan-card',
            '.quote-card',
            '.faq-item',
            '.cta-banner',
            '.membership-card',
            '.member-info-grid article',
            '.workout-filter-panel',
            '.workout-card',
            '.profile-hero',
            '.profile-stat-card',
            '.profile-card',
            '.payment-hero',
            '.payment-box',
        ].join(',');

        const revealTargets = Array.from(document.querySelectorAll(revealSelectors));
        revealTargets.forEach(function (el, idx) {
            el.classList.add('pf-reveal');
            el.style.setProperty('--reveal-delay', ((idx % 4) * 55) + 'ms');
        });

        const io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -24px 0px' });

        revealTargets.forEach(function (el) {
            const rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight * 0.96) {
                el.classList.add('is-visible');
            } else {
                io.observe(el);
            }
        });
    }

    // ── Count-up animation for pure numeric stat highlights ───────────────────
    if (!prefersReducedMotion) {
        document.querySelectorAll('.days-remaining > strong, .profile-stat-value > strong').forEach(function (el) {
            const raw = (el.textContent || '').trim();
            if (!/^\d+$/.test(raw)) return;
            const target = parseInt(raw, 10);
            if (target <= 0 || target > 9999) return;
            const duration = 520;
            const start = performance.now();
            const tick = function (now) {
                const progress = Math.min(1, (now - start) / duration);
                const eased = 1 - Math.pow(1 - progress, 3);
                el.textContent = String(Math.round(target * eased));
                if (progress < 1) {
                    requestAnimationFrame(tick);
                } else {
                    el.textContent = raw;
                }
            };
            requestAnimationFrame(tick);
        });
    }

    // ── Cursor radial spotlight tracking on interactive desktop cards ─────────
    if (canHover && !prefersReducedMotion) {
        const glowCards = document.querySelectorAll(
            '.class-card, .plan-card, .quote-card, .membership-card, .member-info-grid article, .workout-card, .profile-card, .profile-stat-card'
        );
        glowCards.forEach(function (card) {
            card.classList.add('pf-glow-card');
            card.addEventListener('pointermove', function (e) {
                const rect = card.getBoundingClientRect();
                card.style.setProperty('--mx', (e.clientX - rect.left) + 'px');
                card.style.setProperty('--my', (e.clientY - rect.top) + 'px');
            });
        });
    }
});
