// Homepage-only motion and controls. Content is visible without JavaScript.
(() => {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    if ('IntersectionObserver' in window && !prefersReducedMotion.matches) {
        const revealObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('clinic-revealed');
                observer.unobserve(entry.target);
            });
        }, { rootMargin: '0px 0px -5% 0px' });

        document.querySelectorAll('[data-home-reveal]').forEach(element => revealObserver.observe(element));
    }

    const topLink = document.querySelector('.clinic-top-link');
    const hero = document.querySelector('.clinic-hero');
    if (topLink && hero) {
        const showTopLink = () => {
            topLink.hidden = hero.getBoundingClientRect().bottom > 0;
        };

        window.addEventListener('scroll', showTopLink, { passive: true });
        topLink.addEventListener('click', event => {
            event.preventDefault();
            document.querySelector('.site-header .logo')?.focus({ preventScroll: true });
            window.scrollTo({ top: 0, behavior: prefersReducedMotion.matches ? 'auto' : 'smooth' });
            showTopLink();
        });
        showTopLink();
    }
})();
