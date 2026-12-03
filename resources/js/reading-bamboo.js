/*
 * Reading progress on article pages, drawn as a bamboo stalk along the top of
 * the screen. It grows with the article body (not the whole page, so comments
 * and related posts do not count as unread), and sprouts a leaf at the end.
 */

const bar = document.querySelector('[data-reading-bamboo]');
const body = bar && document.querySelector(bar.dataset.readingBamboo);

if (bar && body) {
    const stalk = bar.firstElementChild;
    let queued = false;

    const update = () => {
        queued = false;

        const rect = body.getBoundingClientRect();
        const total = rect.height - window.innerHeight * 0.6;
        const read = Math.min(Math.max(-rect.top / Math.max(total, 1), 0), 1);

        stalk.style.width = `${read * 100}%`;
        bar.classList.toggle('is-done', read >= 0.995);
    };

    const queue = () => {
        if (!queued) {
            queued = true;
            requestAnimationFrame(update);
        }
    };

    window.addEventListener('scroll', queue, { passive: true });
    window.addEventListener('resize', queue, { passive: true });
    update();
}
