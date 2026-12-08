document.addEventListener('click', async (event) => {
    const likeBtn = event.target.closest('.js-like-btn');
    if (likeBtn) {
        event.preventDefault();
        if (likeBtn.disabled) return;
        likeBtn.disabled = true;

        try {
            const data = await window.framelyFetch(likeBtn.dataset.url, { method: 'POST' });
            const icon = likeBtn.querySelector('i');
            const countEl = likeBtn.querySelector('.js-like-count');

            if (icon) {
                icon.className = data.liked ? 'bi bi-heart-fill text-danger fs-5' : 'bi bi-heart fs-5';
            }
            if (countEl) {
                countEl.textContent = String(data.likes_count);
            }
            likeBtn.setAttribute('aria-pressed', data.liked ? 'true' : 'false');
        } catch (err) {
            console.error(err);
        } finally {
            likeBtn.disabled = false;
        }
        return;
    }

    const saveBtn = event.target.closest('.js-save-btn');
    if (saveBtn) {
        event.preventDefault();
        if (saveBtn.disabled) return;
        saveBtn.disabled = true;

        try {
            const data = await window.framelyFetch(saveBtn.dataset.url, { method: 'POST' });
            const icon = saveBtn.querySelector('i');
            if (icon) {
                icon.className = data.saved ? 'bi bi-bookmark-fill text-primary fs-5' : 'bi bi-bookmark fs-5';
            }
            saveBtn.setAttribute('aria-pressed', data.saved ? 'true' : 'false');
        } catch (err) {
            console.error(err);
        } finally {
            saveBtn.disabled = false;
        }
        return;
    }

    const shareBtn = event.target.closest('.js-share-btn');
    if (shareBtn) {
        event.preventDefault();
        const url = shareBtn.dataset.shareUrl || window.location.href;
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(url);
            } else {
                const temp = document.createElement('input');
                temp.value = url;
                document.body.appendChild(temp);
                temp.select();
                document.execCommand('copy');
                temp.remove();
            }
            const label = shareBtn.querySelector('.js-share-label');
            if (label) {
                const original = label.textContent;
                label.textContent = 'Copied!';
                setTimeout(() => { label.textContent = original; }, 1500);
            }
        } catch (err) {
            console.error(err);
        }
        return;
    }

    const followBtn = event.target.closest('.js-follow-btn');
    if (followBtn) {
        event.preventDefault();
        if (followBtn.disabled) return;
        followBtn.disabled = true;

        try {
            const data = await window.framelyFetch(followBtn.dataset.url, { method: 'POST' });

            if (data.status === 'following') {
                followBtn.textContent = 'Following';
                followBtn.classList.remove('btn-framely');
                followBtn.classList.add('btn-outline-secondary');
            } else if (data.status === 'requested') {
                followBtn.textContent = 'Requested';
                followBtn.classList.remove('btn-framely');
                followBtn.classList.add('btn-outline-secondary');
            } else {
                followBtn.textContent = 'Follow';
                followBtn.classList.remove('btn-outline-secondary');
                followBtn.classList.add('btn-framely');
            }

            const followersCountEl = document.querySelector('[data-followers-count]');
            if (followersCountEl && typeof data.followers_count === 'number') {
                followersCountEl.textContent = String(data.followers_count);
            }
        } catch (err) {
            console.error(err);
        } finally {
            followBtn.disabled = false;
        }
        return;
    }

    const replyBtn = event.target.closest('.js-reply-toggle');
    if (replyBtn) {
        event.preventDefault();
        const form = document.getElementById('main-comment-form');
        const parentInput = document.getElementById('comment-parent-id');
        const banner = document.getElementById('reply-target-banner');
        const bannerText = document.getElementById('reply-target-username');
        const bodyInput = document.getElementById('comment-body-input');

        if (form && parentInput && banner && bannerText && bodyInput) {
            parentInput.value = replyBtn.dataset.commentId || '';
            bannerText.textContent = '@' + (replyBtn.dataset.username || '');
            banner.classList.remove('d-none');
            bodyInput.focus();
        }
        return;
    }

    const cancelReplyBtn = event.target.closest('#cancel-reply-btn');
    if (cancelReplyBtn) {
        event.preventDefault();
        const parentInput = document.getElementById('comment-parent-id');
        const banner = document.getElementById('reply-target-banner');
        if (parentInput) parentInput.value = '';
        if (banner) banner.classList.add('d-none');
        return;
    }

    const deleteCommentBtn = event.target.closest('.js-comment-delete-btn');
    if (deleteCommentBtn) {
        event.preventDefault();
        if (deleteCommentBtn.disabled) return;
        deleteCommentBtn.disabled = true;

        try {
            const data = await window.framelyFetch(deleteCommentBtn.dataset.url, { method: 'DELETE' });
            const item = deleteCommentBtn.closest('[data-comment-id]');
            if (item) {
                item.remove();
            }
            document.querySelectorAll('.js-comments-count').forEach((el) => {
                el.textContent = String(data.comments_count);
            });
        } catch (err) {
            console.error(err);
            deleteCommentBtn.disabled = false;
        }
    }
});

document.addEventListener('submit', async (event) => {
    const confirmForm = event.target.closest('form[data-confirm]');
    if (confirmForm && !window.confirm(confirmForm.dataset.confirm || 'Are you sure?')) {
        event.preventDefault();
        return;
    }

    const commentForm = event.target.closest('.js-comment-form');
    if (!commentForm) return;

    event.preventDefault();
    const submitBtn = commentForm.querySelector('button[type="submit"]');
    const bodyInput = commentForm.querySelector('input[name="body"], textarea[name="body"]');
    const parentInput = commentForm.querySelector('input[name="parent_id"]');
    const errorBox = document.getElementById('comment-form-error');

    if (!bodyInput || !bodyInput.value.trim()) return;
    if (submitBtn) submitBtn.disabled = true;
    if (errorBox) {
        errorBox.classList.add('d-none');
        errorBox.textContent = '';
    }

    try {
        const payload = {
            body: bodyInput.value.trim(),
            parent_id: parentInput && parentInput.value ? Number(parentInput.value) : null,
        };

        const data = await window.framelyFetch(commentForm.action, {
            method: 'POST',
            body: JSON.stringify(payload),
        });

        const emptyNotice = document.getElementById('no-comments-notice');
        if (emptyNotice) emptyNotice.remove();

        if (data.parent_id) {
            let repliesContainer = document.getElementById(`replies-for-${data.parent_id}`);
            if (!repliesContainer) {
                const parentEl = document.querySelector(`[data-comment-id="${data.parent_id}"]`);
                if (parentEl) {
                    repliesContainer = document.createElement('div');
                    repliesContainer.id = `replies-for-${data.parent_id}`;
                    repliesContainer.className = 'ms-4 mt-2 ps-3 border-start d-flex flex-column gap-2';
                    parentEl.appendChild(repliesContainer);
                }
            }
            if (repliesContainer) {
                repliesContainer.insertAdjacentHTML('beforeend', data.html);
            }
        } else {
            const list = document.getElementById('comments-list');
            if (list) {
                list.insertAdjacentHTML('afterbegin', data.html);
            }
        }

        document.querySelectorAll('.js-comments-count').forEach((el) => {
            el.textContent = String(data.comments_count);
        });

        bodyInput.value = '';
        if (parentInput) parentInput.value = '';
        document.getElementById('reply-target-banner')?.classList.add('d-none');
    } catch (err) {
        if (errorBox) {
            errorBox.textContent = err.data?.message || 'Could not post comment.';
            errorBox.classList.remove('d-none');
        }
    } finally {
        if (submitBtn) submitBtn.disabled = false;
    }
});
