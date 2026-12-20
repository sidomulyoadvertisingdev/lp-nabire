const sidebarToggle = document.querySelector('.sidebar-toggle');

sidebarToggle.setAttribute('aria-expanded', 'false');
sidebarToggle.hidden = false;
sidebarToggle.addEventListener('click', () => {
    const expanded = sidebarToggle.getAttribute('aria-expanded') === 'true';
    sidebarToggle.setAttribute('aria-expanded', String(!expanded));
});
