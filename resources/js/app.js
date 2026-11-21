// Cegah nota ganda karena tombol simpan diketuk dua kali.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.dataset.terkirim) {
        event.preventDefault();
        return;
    }
    form.dataset.terkirim = '1';
    form.querySelectorAll('button[type="submit"], button:not([type])').forEach((tombol) => {
        tombol.disabled = true;
    });
});

// Tombol kembali peramban menampilkan halaman dari cache: aktifkan lagi formnya.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-terkirim]').forEach((form) => {
        delete form.dataset.terkirim;
        form.querySelectorAll('button:disabled').forEach((tombol) => {
            tombol.disabled = false;
        });
    });
});

// Lembar "Lainnya" pada navigasi telepon.
document.querySelectorAll('[data-buka]').forEach((tombol) => {
    const sasaran = document.getElementById(tombol.dataset.buka);
    tombol.addEventListener('click', () => {
        const terbuka = sasaran.classList.toggle('hidden') === false;
        tombol.setAttribute('aria-expanded', String(terbuka));
    });
});
