document.addEventListener('DOMContentLoaded', () => {
    // Load More Posts on /home
    const loadMoreBtn = document.getElementById('load-more-posts-btn');
    if (loadMoreBtn && window.framelyFetch) {
        loadMoreBtn.addEventListener('click', async () => {
            const nextPage = loadMoreBtn.dataset.nextPage;
            const baseUrl = loadMoreBtn.dataset.feedUrl;
            if (!nextPage) return;

            loadMoreBtn.disabled = true;
            loadMoreBtn.textContent = 'Loading...';

            try {
                const data = await window.framelyFetch(`${baseUrl}?page=${encodeURIComponent(nextPage)}`);
                const container = document.getElementById('feed-posts-container');
                if (container && data.html) {
                    container.insertAdjacentHTML('beforeend', data.html);
                }
                if (data.has_more && data.next_page) {
                    loadMoreBtn.dataset.nextPage = data.next_page;
                    loadMoreBtn.disabled = false;
                    loadMoreBtn.textContent = 'Load More Posts';
                } else {
                    document.getElementById('feed-pagination-wrapper')?.remove();
                }
            } catch (error) {
                loadMoreBtn.disabled = false;
                loadMoreBtn.textContent = 'Load More Posts';
            }
        });
    }

    // Avatar live preview on /profile/edit
    const avatarInput = document.getElementById('avatar');
    if (avatarInput) {
        avatarInput.addEventListener('change', (event) => {
            const file = event.target.files?.[0];
            if (!file) return;
            const preview = document.getElementById('avatarPreviewImg');
            const fallback = document.getElementById('avatarPreviewFallback');
            if (preview) {
                preview.src = URL.createObjectURL(file);
                preview.classList.remove('d-none');
            }
            if (fallback) {
                fallback.classList.add('d-none');
            }
        });
    }

    // Multi-media DOM-safe preview on /posts/create
    const postMediaInput = document.getElementById('media');
    const mediaPreviewGrid = document.getElementById('mediaPreviewGrid');
    if (postMediaInput && mediaPreviewGrid) {
        postMediaInput.addEventListener('change', (event) => {
            mediaPreviewGrid.replaceChildren();

            const files = Array.from(event.target.files || []);
            if (files.length === 0) {
                mediaPreviewGrid.classList.add('d-none');
                return;
            }

            mediaPreviewGrid.classList.remove('d-none');
            files.slice(0, 10).forEach((file) => {
                const col = document.createElement('div');
                col.className = 'col-4 col-md-3';

                const box = document.createElement('div');
                const url = URL.createObjectURL(file);

                if (file.type.startsWith('video/')) {
                    box.className = 'ratio ratio-1x1 bg-dark rounded overflow-hidden';
                    const video = document.createElement('video');
                    video.src = url;
                    video.className = 'w-100 h-100 object-fit-cover';
                    video.muted = true;
                    box.appendChild(video);
                } else {
                    box.className = 'ratio ratio-1x1 bg-light rounded overflow-hidden border';
                    const img = document.createElement('img');
                    img.src = url;
                    img.className = 'w-100 h-100 object-fit-cover';
                    img.alt = 'Preview';
                    box.appendChild(img);
                }

                col.appendChild(box);
                mediaPreviewGrid.appendChild(col);
            });
        });
    }
});
