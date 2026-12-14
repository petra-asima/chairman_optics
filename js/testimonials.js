(() => {
    const testimonials = document.querySelector('[data-testimonials]');
    const track = testimonials.querySelector('.clinic-testimonial-track');
    const controls = testimonials.querySelector('.clinic-testimonial-controls');
    const [previous, next] = controls.querySelectorAll('[data-testimonial-direction]');
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    const updateControls = () => {
        const remaining = track.scrollWidth - track.clientWidth;
        controls.hidden = remaining <= 1;
        previous.disabled = track.scrollLeft <= 1;
        next.disabled = track.scrollLeft >= remaining - 1;
    };

    [previous, next].forEach(button => {
        button.addEventListener('click', () => {
            const [first, second] = track.children;
            const step = second.getBoundingClientRect().left - first.getBoundingClientRect().left;
            track.scrollBy({
                left: step * Number(button.dataset.testimonialDirection),
                behavior: prefersReducedMotion.matches ? 'auto' : 'smooth',
            });
        });
    });

    track.addEventListener('scroll', updateControls, { passive: true });
    const observer = new ResizeObserver(updateControls);
    observer.observe(track);
    updateControls();
})();
