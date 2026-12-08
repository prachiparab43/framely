document.addEventListener('click', async (event) => {
    const markBtn = event.target.closest('.js-mark-notification-read');
    if (!markBtn) return;

    event.preventDefault();
    if (markBtn.disabled || !window.framelyFetch) return;
    markBtn.disabled = true;

    try {
        const data = await window.framelyFetch(markBtn.dataset.url, { method: 'POST' });
        const row = markBtn.closest('.js-notification-item');
        if (row) {
            row.classList.remove('bg-primary-subtle', 'bg-opacity-25');
        }
        const badge = document.createElement('span');
        badge.className = 'badge bg-light text-muted border fw-normal';
        badge.textContent = 'Read';
        markBtn.replaceWith(badge);

        updateUnreadBadges(data.unread_count);
    } catch (err) {
        console.error(err);
        markBtn.disabled = false;
    }
});

document.addEventListener('submit', async (event) => {
    const form = event.target.closest('.js-mark-all-read-form');
    if (!form || !window.framelyFetch) return;

    event.preventDefault();
    const btn = form.querySelector('button[type="submit"]');
    if (btn) btn.disabled = true;

    try {
        const data = await window.framelyFetch(form.action, { method: 'POST' });
        document.querySelectorAll('.js-notification-item').forEach((row) => {
            row.classList.remove('bg-primary-subtle', 'bg-opacity-25');
        });
        document.querySelectorAll('.js-mark-notification-read').forEach((markBtn) => {
            const badge = document.createElement('span');
            badge.className = 'badge bg-light text-muted border fw-normal';
            badge.textContent = 'Read';
            markBtn.replaceWith(badge);
        });
        form.remove();
        updateUnreadBadges(data.unread_count ?? 0);
    } catch (err) {
        console.error(err);
        if (btn) btn.disabled = false;
    }
});

function updateUnreadBadges(count) {
    document.querySelectorAll('.js-unread-notifications-badge').forEach((badge) => {
        if (count > 0) {
            badge.textContent = String(count > 99 ? '99+' : count);
            badge.classList.remove('d-none');
        } else {
            badge.textContent = '0';
            badge.classList.add('d-none');
        }
    });
}
