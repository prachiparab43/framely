document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('live-search-input');
    const dropdown = document.getElementById('live-search-dropdown');
    if (!input || !dropdown || !window.framelyFetch) return;

    let timer = null;

    input.addEventListener('input', () => {
        clearTimeout(timer);
        const val = input.value.trim();
        if (val.length < 2) {
            dropdown.classList.add('d-none');
            dropdown.innerHTML = '';
            return;
        }

        timer = setTimeout(async () => {
            try {
                const data = await window.framelyFetch(`${input.dataset.searchUrl}?q=${encodeURIComponent(val)}`);
                const items = [];

                (data.users || []).forEach((u) => {
                    const a = document.createElement('a');
                    a.href = u.url;
                    a.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center small';
                    a.textContent = `@${u.username} — ${u.name}`;
                    items.push(a);
                });

                (data.hashtags || []).forEach((t) => {
                    const a = document.createElement('a');
                    a.href = t.url;
                    a.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center small';
                    a.textContent = `#${t.name} (${t.posts_count} posts)`;
                    items.push(a);
                });

                dropdown.innerHTML = '';
                if (items.length === 0) {
                    dropdown.classList.add('d-none');
                    return;
                }
                items.forEach((el) => dropdown.appendChild(el));
                dropdown.classList.remove('d-none');
            } catch (e) {
                dropdown.classList.add('d-none');
            }
        }, 250);
    });

    document.addEventListener('click', (e) => {
        if (!e.target.closest('form')) {
            dropdown.classList.add('d-none');
        }
    });
});
