import * as bootstrap from 'bootstrap';
import './modules/feed';
import './modules/interactions';
import './modules/messages';
import './modules/motion';
import './modules/notifications';
import './modules/search';
import './modules/stories';

window.bootstrap = bootstrap;

/**
 * Shared CSRF-aware Fetch helper for Framely AJAX interactions.
 */
window.framelyFetch = async function framelyFetch(url, options = {}) {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
    const headers = {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': token,
        'X-Requested-With': 'XMLHttpRequest',
        ...(options.headers || {}),
    };

    if (!(options.body instanceof FormData) && options.body && !headers['Content-Type']) {
        headers['Content-Type'] = 'application/json';
    }

    const response = await fetch(url, {
        ...options,
        headers,
        credentials: 'same-origin',
    });

    const contentType = response.headers.get('content-type') || '';
    const data = contentType.includes('application/json') ? await response.json() : await response.text();

    if (!response.ok) {
        const error = new Error(data?.message || `Request failed with status ${response.status}`);
        error.status = response.status;
        error.data = data;
        throw error;
    }

    return data;
};
