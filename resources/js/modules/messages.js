document.addEventListener('DOMContentLoaded', () => {
    // Populate shared report modal fields when triggered
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('.js-report-trigger');
        if (!trigger) return;

        const typeInput = document.getElementById('report-type-input');
        const idInput = document.getElementById('report-id-input');
        if (typeInput) typeInput.value = trigger.dataset.reportType || 'post';
        if (idInput) idInput.value = trigger.dataset.reportId || '';
    });

    const chatBox = document.getElementById('chat-messages-box');
    const chatForm = document.getElementById('chat-send-form');
    const chatInput = document.getElementById('chat-message-input');
    if (!chatBox || !chatForm || !window.framelyFetch) return;

    chatBox.scrollTop = chatBox.scrollHeight;

    function appendMessageBubble(msg) {
        if (chatBox.querySelector(`[data-message-id="${msg.id}"]`)) return;

        document.getElementById('no-messages-placeholder')?.remove();

        const wrapper = document.createElement('div');
        wrapper.className = `d-flex flex-column ${msg.is_mine ? 'align-items-end' : 'align-items-start'}`;
        wrapper.dataset.messageId = String(msg.id);

        const bubble = document.createElement('div');
        bubble.className = `px-3 py-2 rounded-3 small ${msg.is_mine ? 'text-white' : 'border text-reset'}`;
        bubble.style.background = msg.is_mine
            ? 'linear-gradient(135deg, #7c3aed, #2563eb)'
            : 'rgba(255, 255, 255, 0.06)';
        bubble.style.maxWidth = '75%';
        bubble.style.whiteSpace = 'pre-wrap';
        bubble.textContent = msg.body;

        const meta = document.createElement('div');
        meta.className = 'text-muted mt-1';
        meta.style.fontSize = '0.7rem';
        meta.textContent = msg.time;

        if (msg.is_mine) {
            document.getElementById('last-sent-read-indicator')?.remove();
            const seenSpan = document.createElement('span');
            seenSpan.id = 'last-sent-read-indicator';
            seenSpan.className = 'ms-1';
            seenSpan.textContent = msg.is_read ? '· Seen' : '';
            meta.appendChild(seenSpan);
        }

        wrapper.appendChild(bubble);
        wrapper.appendChild(meta);
        chatBox.appendChild(wrapper);
        chatBox.dataset.lastId = String(msg.id);
        chatBox.scrollTop = chatBox.scrollHeight;
    }

    chatForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!chatInput || !chatInput.value.trim()) return;

        const btn = chatForm.querySelector('button[type="submit"]');
        if (btn) btn.disabled = true;

        try {
            const data = await window.framelyFetch(chatForm.action, {
                method: 'POST',
                body: JSON.stringify({ body: chatInput.value.trim() }),
            });
            if (data.message) {
                appendMessageBubble(data.message);
            }
            chatInput.value = '';
        } catch (err) {
            console.error(err);
        } finally {
            if (btn) btn.disabled = false;
            chatInput.focus();
        }
    });

    const pollUrl = chatBox.dataset.pollUrl;
    if (pollUrl) {
        setInterval(async () => {
            try {
                const afterId = chatBox.dataset.lastId || '0';
                const data = await window.framelyFetch(`${pollUrl}?after_id=${encodeURIComponent(afterId)}`);
                (data.messages || []).forEach(appendMessageBubble);

                const seenEl = document.getElementById('last-sent-read-indicator');
                if (seenEl && data.last_sent_read) {
                    seenEl.textContent = '· Seen';
                }
            } catch (e) {
                // Ignore transient polling interruptions
            }
        }, 4000);
    }
});
