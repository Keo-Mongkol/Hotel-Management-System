// Editorial scroll reveal & navbar elevation for guest pages
(function () {
    const nav = document.querySelector('.guest-navbar');
    if (nav) {
        const onScroll = () => nav.classList.toggle('is-scrolled', window.scrollY > 24);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
        return;
    }

    const targets = document.querySelectorAll('.hotel-card, .section-panel, .stats-strip .col-4');
    const io = new IntersectionObserver((entries) => {
        let batchIdx = 0;
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            const el = entry.target;
            el.style.transitionDelay = `${Math.min(batchIdx * 60, 240)}ms`;
            el.classList.add('is-visible');
            io.unobserve(el);
            batchIdx++;
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -30px 0px' });

    targets.forEach((el) => {
        el.classList.add('reveal');
        io.observe(el);
    });
})();
