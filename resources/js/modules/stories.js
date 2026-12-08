document.addEventListener('DOMContentLoaded', () => {
    // Story upload preview on /stories/create
    const mediaInput = document.getElementById('story-media');
    if (mediaInput) {
        mediaInput.addEventListener('change', (event) => {
            const file = event.target.files?.[0];
            const box = document.getElementById('story-preview-box');
            const img = document.getElementById('story-preview-img');
            const video = document.getElementById('story-preview-video');
            if (!box || !img || !video) return;

            if (!file) {
                box.classList.add('d-none');
                return;
            }

            const url = URL.createObjectURL(file);
            box.classList.remove('d-none');

            if (file.type.startsWith('video/')) {
                img.classList.add('d-none');
                video.src = url;
                video.classList.remove('d-none');
            } else {
                video.classList.add('d-none');
                img.src = url;
                img.classList.remove('d-none');
            }
        });
    }

    // Story viewer with progress bars and view tracking on /stories/{username}
    const viewer = document.getElementById('story-viewer');
    if (!viewer) return;

    const slides = Array.from(viewer.querySelectorAll('.js-story-slide'));
    const bars = Array.from(viewer.querySelectorAll('.js-story-progress-fill'));
    const viewerPanels = Array.from(document.querySelectorAll('.js-story-viewers-panel'));
    const prevBtn = document.getElementById('story-prev-btn');
    const nextBtn = document.getElementById('story-next-btn');
    const pauseBtn = document.getElementById('story-pause-btn');
    const counterEl = document.getElementById('story-counter');
    const timeEl = document.getElementById('story-timestamp');
    const ownerCountEl = document.getElementById('story-owner-views-count');

    if (slides.length === 0) return;

    const IMAGE_DURATION_MS = 5000;
    const recordedIds = new Set();
    let currentIndex = 0;
    let isPaused = false;
    let progressMs = 0;
    let timerId = null;
    let lastTick = performance.now();

    function stopTimer() {
        if (timerId) {
            clearInterval(timerId);
            timerId = null;
        }
    }

    async function markViewed(slide) {
        const storyId = slide.dataset.storyId;
        const viewUrl = slide.dataset.viewUrl;
        if (!storyId || !viewUrl || recordedIds.has(storyId) || !window.framelyFetch) return;
        recordedIds.add(storyId);

        try {
            await window.framelyFetch(viewUrl, { method: 'POST' });
        } catch (err) {
            console.error(err);
        }
    }

    function showSlide(index) {
        stopTimer();
        if (index < 0) index = 0;
        if (index >= slides.length) {
            window.location.href = viewer.dataset.homeUrl || '/home';
            return;
        }

        currentIndex = index;
        progressMs = 0;
        lastTick = performance.now();

        slides.forEach((slide, i) => {
            slide.classList.toggle('d-none', i !== currentIndex);
            const video = slide.querySelector('video');
            if (video) {
                video.pause();
                if (i === currentIndex) {
                    video.currentTime = 0;
                }
            }
        });

        bars.forEach((bar, i) => {
            if (i < currentIndex) bar.style.width = '100%';
            else bar.style.width = '0%';
        });

        viewerPanels.forEach((panel, i) => {
            panel.classList.toggle('d-none', i !== currentIndex);
        });

        const activeSlide = slides[currentIndex];
        if (counterEl) counterEl.textContent = `${currentIndex + 1} / ${slides.length}`;
        if (timeEl) timeEl.textContent = activeSlide.dataset.time || '';
        if (ownerCountEl) ownerCountEl.textContent = activeSlide.dataset.viewsCount || '0';

        markViewed(activeSlide);

        const mediaType = activeSlide.dataset.mediaType;
        const activeBar = bars[currentIndex];

        if (mediaType === 'video') {
            const video = activeSlide.querySelector('video');
            if (video) {
                video.play().catch(() => {});
                video.ontimeupdate = () => {
                    if (video.duration && activeBar) {
                        const pct = Math.min(100, (video.currentTime / video.duration) * 100);
                        activeBar.style.width = `${pct}%`;
                    }
                };
                video.onended = () => showSlide(currentIndex + 1);
            }
        } else {
            timerId = setInterval(() => {
                if (isPaused) {
                    lastTick = performance.now();
                    return;
                }
                const now = performance.now();
                progressMs += now - lastTick;
                lastTick = now;

                const pct = Math.min(100, (progressMs / IMAGE_DURATION_MS) * 100);
                if (activeBar) activeBar.style.width = `${pct}%`;

                if (progressMs >= IMAGE_DURATION_MS) {
                    showSlide(currentIndex + 1);
                }
            }, 50);
        }
    }

    prevBtn?.addEventListener('click', () => showSlide(currentIndex - 1));
    nextBtn?.addEventListener('click', () => showSlide(currentIndex + 1));

    pauseBtn?.addEventListener('click', () => {
        isPaused = !isPaused;
        pauseBtn.innerHTML = isPaused ? '<i class="bi bi-play-fill"></i>' : '<i class="bi bi-pause-fill"></i>';
        pauseBtn.setAttribute('aria-label', isPaused ? 'Resume story' : 'Pause story');
        const video = slides[currentIndex]?.querySelector('video');
        if (video) {
            if (isPaused) video.pause();
            else video.play().catch(() => {});
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') showSlide(currentIndex - 1);
        if (e.key === 'ArrowRight') showSlide(currentIndex + 1);
    });

    showSlide(0);
});
