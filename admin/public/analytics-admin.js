const builder = document.getElementById('utm-builder');
builder.addEventListener('submit', event => {
    event.preventDefault();
    const fields = new FormData(builder);
    const link = new URL(fields.get('destination'));
    for (const key of ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content']) {
        const value = fields.get(key).trim();
        if (value) link.searchParams.set(key, value);
    }
    builder.elements.result.value = link.toString();
    builder.elements.result.select();
});
