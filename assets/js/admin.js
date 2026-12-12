// Buka/tutup sidebar
const menuToggle = document.getElementById('menuToggle');
const backdrop = document.getElementById('backdrop');
const mobile = window.matchMedia('(max-width: 1024px)');

menuToggle.addEventListener('click', () => {
    document.body.classList.toggle(mobile.matches ? 'menu-open' : 'menu-hidden');
});

backdrop.addEventListener('click', () => document.body.classList.remove('menu-open'));

// Konfirmasi sebelum aksi penting: <form data-confirm="...">
document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
        if (!confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});
