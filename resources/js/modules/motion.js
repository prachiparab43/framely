document.addEventListener('DOMContentLoaded', () => {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const isTouchDevice = window.matchMedia('(pointer: coarse)').matches;

    // 1. Lightweight Scroll / Entrance Reveal via IntersectionObserver
    const revealEls = Array.from(document.querySelectorAll('[data-reveal]'));
    if (revealEls.length > 0) {
        if (prefersReducedMotion || !('IntersectionObserver' in window)) {
            revealEls.forEach((el) => el.classList.add('is-visible'));
        } else {
            const observer = new IntersectionObserver(
                (entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-visible');
                            observer.unobserve(entry.target);
                        }
                    });
                },
                { threshold: 0.08, rootMargin: '0px 0px -24px 0px' }
            );

            revealEls.forEach((el) => observer.observe(el));
        }
    }

    // 2. Subtle Desktop-Only CSS 3D Mouse Tilt (RAF-throttled for integrated GPUs)
    if (prefersReducedMotion || isTouchDevice) {
        return;
    }

    const tiltTargets = document.querySelectorAll('[data-tilt]');
    tiltTargets.forEach((card) => {
        const maxTilt = Number(card.dataset.tiltMax || 6);
        let rafId = null;
        let nextRx = 0;
        let nextRy = 0;

        const applyTransform = () => {
            rafId = null;
            card.style.transform = `rotateX(${nextRx.toFixed(2)}deg) rotateY(${nextRy.toFixed(2)}deg) translateY(-3px)`;
        };

        card.addEventListener('pointermove', (event) => {
            const rect = card.getBoundingClientRect();
            if (!rect.width || !rect.height) return;

            const px = (event.clientX - rect.left) / rect.width - 0.5;
            const py = (event.clientY - rect.top) / rect.height - 0.5;

            nextRy = px * (maxTilt * 2);
            nextRx = -py * (maxTilt * 2);

            if (rafId === null) {
                rafId = window.requestAnimationFrame(applyTransform);
            }
        });

        card.addEventListener('pointerleave', () => {
            if (rafId !== null) {
                window.cancelAnimationFrame(rafId);
                rafId = null;
            }
            card.style.transform = '';
        });
    });
});
