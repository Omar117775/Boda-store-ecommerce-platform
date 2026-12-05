import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';

gsap.registerPlugin(ScrollTrigger);

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const EASE = 'power3.out';

/* ==========================================================================
   Smooth scroll — Lenis drives ScrollTrigger from the same RAF loop so the
   two never disagree about scroll position.
   ========================================================================== */

let lenis = null;

function initSmoothScroll() {
    if (prefersReducedMotion || window.innerWidth < 1024) return;

    lenis = new Lenis({
        duration: 1.05,
        easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
        smoothWheel: true,
        syncTouch: false,
    });

    lenis.on('scroll', ScrollTrigger.update);

    gsap.ticker.add((time) => lenis.raf(time * 1000));
    gsap.ticker.lagSmoothing(0);

    window.bodaLenis = lenis;
}

/* ==========================================================================
   Reveals — every [data-reveal] element animates in once, then is marked done.
   ========================================================================== */

function initReveals(root = document) {
    const targets = root.querySelectorAll('[data-reveal]:not([data-reveal-done])');

    targets.forEach((el) => {
        el.setAttribute('data-reveal-done', '');

        if (prefersReducedMotion) {
            gsap.set(el, { opacity: 1, y: 0, clipPath: 'none' });
            return;
        }

        const kind = el.getAttribute('data-reveal') || 'up';
        const delay = parseFloat(el.getAttribute('data-reveal-delay') || '0');

        const from =
            kind === 'clip'
                ? { clipPath: 'inset(0 0 100% 0)', opacity: 1 }
                : kind === 'fade'
                  ? { opacity: 0 }
                  : { opacity: 0, y: 36 };

        const to =
            kind === 'clip'
                ? { clipPath: 'inset(0 0 0% 0)', duration: 1.2, ease: EASE, delay }
                : { opacity: 1, y: 0, duration: 0.95, ease: EASE, delay };

        gsap.fromTo(el, from, {
            ...to,
            scrollTrigger: { trigger: el, start: 'top 88%', once: true },
        });
    });
}

/* Staggered groups: [data-reveal-group] animates its [data-reveal-item] children. */
function initRevealGroups(root = document) {
    root.querySelectorAll('[data-reveal-group]:not([data-reveal-done])').forEach((group) => {
        group.setAttribute('data-reveal-done', '');
        const items = group.querySelectorAll('[data-reveal-item]');
        if (!items.length) return;

        if (prefersReducedMotion) {
            gsap.set(items, { opacity: 1, y: 0 });
            return;
        }

        gsap.fromTo(
            items,
            { opacity: 0, y: 40 },
            {
                opacity: 1,
                y: 0,
                duration: 0.9,
                ease: EASE,
                stagger: parseFloat(group.getAttribute('data-reveal-stagger') || '0.08'),
                scrollTrigger: { trigger: group, start: 'top 85%', once: true },
            },
        );
    });
}

/* ==========================================================================
   Cinematic hero entrance
   ========================================================================== */

function initHero() {
    const hero = document.querySelector('[data-hero]');
    if (!hero) return;

    const lines = hero.querySelectorAll('[data-hero-line] > span');
    const fades = hero.querySelectorAll('[data-hero-fade]');
    const media = hero.querySelector('[data-hero-media]');
    const mediaInner = hero.querySelector('[data-hero-media] img, [data-hero-media] picture');

    if (prefersReducedMotion) {
        gsap.set([lines, fades], { opacity: 1, y: 0 });
        if (media) gsap.set(media, { clipPath: 'none' });
        return;
    }

    const tl = gsap.timeline({ defaults: { ease: EASE } });

    if (media) {
        tl.fromTo(
            media,
            { clipPath: 'inset(14% 14% 14% 14%)', scale: 1.12 },
            { clipPath: 'inset(0% 0% 0% 0%)', scale: 1, duration: 1.6 },
            0,
        );
    }

    tl.fromTo(lines, { yPercent: 115 }, { yPercent: 0, duration: 1.15, stagger: 0.09 }, 0.25)
        .fromTo(fades, { opacity: 0, y: 22 }, { opacity: 1, y: 0, duration: 0.8, stagger: 0.1 }, 0.9);

    // Subtle parallax on the hero image as the page leaves.
    if (mediaInner) {
        gsap.to(mediaInner, {
            yPercent: 11,
            ease: 'none',
            scrollTrigger: { trigger: hero, start: 'top top', end: 'bottom top', scrub: true },
        });
    }
}

/* ==========================================================================
   Parallax — any [data-parallax] element drifts against the scroll.
   ========================================================================== */

function initParallax(root = document) {
    if (prefersReducedMotion) return;

    root.querySelectorAll('[data-parallax]:not([data-parallax-done])').forEach((el) => {
        el.setAttribute('data-parallax-done', '');
        const amount = parseFloat(el.getAttribute('data-parallax') || '8');

        gsap.fromTo(
            el,
            { yPercent: -amount / 2 },
            {
                yPercent: amount / 2,
                ease: 'none',
                scrollTrigger: { trigger: el.closest('[data-parallax-scope]') || el, start: 'top bottom', end: 'bottom top', scrub: true },
            },
        );
    });
}

/* ==========================================================================
   Marquee — the craftsmanship strip
   ========================================================================== */

function initMarquee(root = document) {
    if (prefersReducedMotion) return;

    root.querySelectorAll('[data-marquee]:not([data-marquee-done])').forEach((el) => {
        el.setAttribute('data-marquee-done', '');
        const track = el.querySelector('[data-marquee-track]');
        if (!track) return;

        const speed = parseFloat(el.getAttribute('data-marquee') || '28');
        gsap.to(track, { xPercent: -50, duration: speed, ease: 'none', repeat: -1 });
    });
}

/* ==========================================================================
   Header — hides on scroll down, returns on scroll up
   ========================================================================== */

function initHeader() {
    const header = document.querySelector('[data-header]');
    if (!header) return;

    let last = window.scrollY;

    const update = () => {
        const y = window.scrollY;

        header.classList.toggle('is-scrolled', y > 24);

        if (!document.body.hasAttribute('data-lock-scroll')) {
            const goingDown = y > last && y > 240;
            header.classList.toggle('is-hidden', goingDown);
        }

        last = y;
    };

    window.addEventListener('scroll', update, { passive: true });
    update();
}

/* ==========================================================================
   Add-to-cart feedback: the product image flies to the cart button.
   ========================================================================== */

function flyToCart(sourceEl) {
    if (prefersReducedMotion || !sourceEl) return;

    const target = document.querySelector('[data-cart-trigger]');
    if (!target) return;

    const from = sourceEl.getBoundingClientRect();
    const to = target.getBoundingClientRect();

    const ghost = sourceEl.cloneNode(true);
    Object.assign(ghost.style, {
        position: 'fixed',
        left: `${from.left}px`,
        top: `${from.top}px`,
        width: `${from.width}px`,
        height: `${from.height}px`,
        objectFit: 'cover',
        zIndex: '95',
        pointerEvents: 'none',
        borderRadius: '2px',
    });
    document.body.appendChild(ghost);

    gsap.to(ghost, {
        left: to.left + to.width / 2,
        top: to.top + to.height / 2,
        width: 12,
        height: 12,
        opacity: 0.2,
        duration: 0.85,
        ease: 'power2.inOut',
        onComplete: () => ghost.remove(),
    });

    gsap.fromTo(target, { scale: 1 }, { scale: 1.22, duration: 0.22, yoyo: true, repeat: 1, ease: 'power2.out', delay: 0.6 });
}

/* ==========================================================================
   Boot
   ========================================================================== */

function boot(root = document) {
    initReveals(root);
    initRevealGroups(root);
    initParallax(root);
    initMarquee(root);
    ScrollTrigger.refresh();
}

// Browsers without cross-document view transitions get a plain fade instead.
// (`pagereveal` is not a reliable test: Chrome 124 has it without the transitions.)
if (!('CSSViewTransitionRule' in window)) {
    document.documentElement.classList.add('no-view-transitions');
}

document.addEventListener('DOMContentLoaded', () => {
    document.documentElement.classList.add('motion-ready');
    initSmoothScroll();
    initHeader();
    initHero();
    boot();
});

/* ==========================================================================
   Product image zoom. Delegated, so it also works for content added later
   (quick view, gallery swaps). Mouse hovers; touch taps.
   ========================================================================== */

function setZoom(frame, image, event) {
    const rect = frame.getBoundingClientRect();
    const percent = (value) => Math.min(100, Math.max(0, value * 100));

    image.style.transformOrigin = `${percent((event.clientX - rect.left) / rect.width)}% ${percent((event.clientY - rect.top) / rect.height)}%`;
    image.style.transform = 'scale(2)';
}

document.addEventListener('pointermove', (event) => {
    if (event.pointerType !== 'mouse') return;

    const frame = event.target.closest?.('[data-zoom]');
    const image = frame?.querySelector('img');
    if (!image) return;

    setZoom(frame, image, event);
});

/* Touch: tap to zoom, drag to look around, tap again to leave. */
document.addEventListener('click', (event) => {
    const frame = event.target.closest?.('[data-zoom]');
    if (!frame || !window.matchMedia('(pointer: coarse)').matches) return;

    const image = frame.querySelector('img');
    const zoomed = frame.toggleAttribute('data-zoomed');

    if (zoomed) {
        setZoom(frame, image, event);
    } else {
        image.style.removeProperty('transform');
    }
});

document.addEventListener('pointermove', (event) => {
    const frame = event.target.closest?.('[data-zoom][data-zoomed]');
    if (frame && event.pointerType !== 'mouse') setZoom(frame, frame.querySelector('img'), event);
});

document.addEventListener('pointerout', (event) => {
    const frame = event.target.closest?.('[data-zoom]');

    if (frame && !frame.contains(event.relatedTarget)) {
        frame.querySelector('img')?.style.removeProperty('transform');
    }
});

/* Body scroll lock, shared by the cart drawer, mobile nav and modals. */
function setScrollLock(locked) {
    document.body.toggleAttribute('data-lock-scroll', locked);
    document.body.style.overflow = locked ? 'hidden' : '';

    if (lenis) {
        locked ? lenis.stop() : lenis.start();
    }
}

window.boda = {
    gsap,
    ScrollTrigger,
    flyToCart,
    setScrollLock,
    refresh: () => ScrollTrigger.refresh(),
};

window.addEventListener('boda:added-to-cart', (event) => {
    flyToCart(event.detail?.image ?? null);
});
