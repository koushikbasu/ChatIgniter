'use strict';

window.chatIgniterFetch = (url, options = {}) => {
    const headers = new Headers(options.headers || {});
    if (options.method && !['GET', 'HEAD'].includes(options.method.toUpperCase())) {
        const token = document.getElementById('csrf-token');
        if (!token) throw new Error('CSRF token is unavailable. Reload the page.');
        headers.set(token.name, token.content);
        headers.set('X-Requested-With', 'XMLHttpRequest');
    }
    return fetch(url, { ...options, headers });
};
