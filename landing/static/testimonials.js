for (const track of document.querySelectorAll('[data-testimonials] .testimonial-track')) {
    const count = track.children.length;
    if (count < 2) continue;

    let current = 0;
    setInterval(() => {
        if (document.hidden) return;
        current = (current + 1) % count;
        track.style.transform = 'translateX(-' + current * 100 + '%)';
    }, 6500);
}
