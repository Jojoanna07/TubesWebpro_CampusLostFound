import './bootstrap';
import { initAdmin } from './pages/admin';
import { initKatalog } from './pages/katalog';
import { initKlaim } from './pages/klaim';
import { initStatus } from './pages/status';

/*
 * Client-side rendering: setiap halaman yang datanya dirender di browser
 * punya elemen [data-csr="..."] dengan atribut data-endpoint ke API JSON.
 */
const pages = {
    katalog: initKatalog,
    status: initStatus,
    klaim: initKlaim,
    admin: initAdmin,
};

document.querySelectorAll('[data-csr]').forEach((root) => {
    pages[root.dataset.csr]?.(root);
});
