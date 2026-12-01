import { onMounted, onUnmounted } from 'vue';

export function useScrollReveal() {
    let observer = null;
    let safetyTimer = null;

    onMounted(() => {
        const targets = document.querySelectorAll('.reveal');
        if (!targets.length) return;

        if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            targets.forEach((el) => el.classList.add('is-visible'));
            return;
        }

        observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.04, rootMargin: '0px 0px 20px 0px' }
        );

        targets.forEach((el) => {
            const rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight * 0.96) {
                el.classList.add('is-visible');
            } else {
                observer.observe(el);
            }
        });

        // Guarantee no visible element can ever remain stuck after anchor/SPA jumps
        safetyTimer = window.setTimeout(() => {
            targets.forEach((el) => {
                const rect = el.getBoundingClientRect();
                if (rect.top < window.innerHeight + 60) {
                    el.classList.add('is-visible');
                }
            });
        }, 700);
    });

    onUnmounted(() => {
        if (observer) observer.disconnect();
        if (safetyTimer) window.clearTimeout(safetyTimer);
    });
}
