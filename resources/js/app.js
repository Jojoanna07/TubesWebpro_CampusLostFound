import './bootstrap';
import { initAdmin } from './pages/admin';
import { initBarang } from './pages/barang';
import { initKatalog } from './pages/katalog';
import { initKlaim } from './pages/klaim';
import { initNotifikasi } from './pages/notifikasi';
import { initPengguna } from './pages/pengguna';
import { initStatus } from './pages/status';
import { initNotifBadge } from './lib/notif';
import { initForms, initNav } from './lib/forms';

/*
 * Client-side rendering: setiap halaman yang datanya dirender di browser
 * punya elemen [data-csr="..."] dengan atribut data-endpoint ke API JSON.
 */
const pages = {
    katalog: initKatalog,
    status: initStatus,
    klaim: initKlaim,
    admin: initAdmin,
    notifikasi: initNotifikasi,
    pengguna: initPengguna,
    barang: initBarang,
};

document.querySelectorAll('[data-csr]').forEach((root) => {
    pages[root.dataset.csr]?.(root);
});

initNotifBadge();
initForms();
initNav();
