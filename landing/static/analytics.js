(() => {
    const slug = document.currentScript?.dataset.landing;
    if (!slug || !globalThis.crypto?.randomUUID) return;

    const keys = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content'];
    const query = new URLSearchParams(location.search);
    const tags = Object.fromEntries(keys.map(key => [key, (query.get(key) || '').trim().slice(0, 100)]));
    const storageKey = 'landing-visit:' + slug;
    const now = Date.now();
    let previous;
    try {
        previous = JSON.parse(sessionStorage.getItem(storageKey));
    } catch {}

    const tagged = Object.values(tags).some(Boolean);
    const matches = previous && keys.every(key => previous.tags?.[key] === tags[key]);
    const visit = previous && now - previous.last < 30 * 60 * 1000 && (!tagged || matches)
        ? previous
        : { reference: crypto.randomUUID(), tags };

    function remember() {
        visit.last = Date.now();
        try {
            sessionStorage.setItem(storageKey, JSON.stringify(visit));
        } catch {}
    }

    function track(event, product = '', position = '') {
        remember();
        fetch('/events', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ slug, event, product, position, reference: visit.reference, ...visit.tags }),
            keepalive: true,
        }).catch(() => {});
    }

    track('visit');
    for (const link of document.querySelectorAll('a[href^="https://wa.me/"]')) {
        const target = new URL(link.href);
        const message = target.searchParams.get('text') || '';
        target.searchParams.set('text', [message, 'Ref: ' + visit.reference].filter(Boolean).join('\n\n'));
        link.href = target.toString();
        const product = link.dataset.product || '';
        const position = product ? 'product'
            : link.closest('.mobile-order') ? 'mobile'
            : link.closest('.masthead') ? 'header'
            : link.closest('.hero') ? 'hero' : 'contact';
        link.addEventListener('click', () => track('whatsapp', product, position));
        link.addEventListener('auxclick', event => {
            if (event.button === 1) track('whatsapp', product, position);
        });
    }
})();
