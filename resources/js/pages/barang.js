import { api, errorBox, loading, pager } from '../lib/ui';
import { pasangAksi, renderKatalog, renderPending } from './admin';

/*
 * Kelola Barang (client-side rendering): barang dipisah per status dari GET /api/admin/barang,
 * dengan pencarian dan halaman. Tab, kata kunci, dan halaman ikut tersimpan di URL.
 */
export function initBarang(root) {
    const list = root.querySelector('[data-barang-list]');
    const tabs = root.querySelector('[data-barang-tab]');
    const cari = root.querySelector('[data-barang-cari]');
    const nav = root.querySelector('[data-barang-pager]');
    const url = new URLSearchParams(location.search);

    let status = tabs.querySelector(`[data-status="${CSS.escape(url.get('status') ?? '')}"]`) ? url.get('status') : 'menunggu';
    let page = Number(url.get('page')) || 1;
    let timer;
    let lastRequest = 0;
    cari.value = url.get('cari') ?? '';

    async function load() {
        const p = new URLSearchParams({ status });
        if (cari.value.trim()) p.set('cari', cari.value.trim());
        if (page > 1) p.set('page', page);
        history.replaceState(null, '', `?${p}`);
        tabs.querySelectorAll('[data-status]').forEach((tab) => {
            tab.classList.toggle('chip-active', tab.dataset.status === status);
            tab.setAttribute('aria-pressed', tab.dataset.status === status);
        });

        const requestId = ++lastRequest;
        try {
            const res = await api(`${root.dataset.endpoint}?${p}`);
            if (requestId !== lastRequest) return; // ada request yang lebih baru
            // Barang terakhir di halaman ini baru saja pindah tab: mundur ke halaman yang masih ada.
            if (page > res.meta.last_page) {
                page = res.meta.last_page;
                load();
                return;
            }
            list.removeAttribute('aria-busy');
            tabs.querySelectorAll('[data-n]').forEach((el) => { el.textContent = `(${res.jumlah[el.dataset.n]})`; });
            const antrean = status === 'menunggu' && (res.data.length || !cari.value.trim());
            list.innerHTML = res.data.length
                ? `<div class="grid gap-4 lg:grid-cols-2">${antrean ? renderPending(res.data) : renderKatalog(res.data)}</div>`
                : (antrean ? renderPending([]) : renderKatalog([]));
            nav.innerHTML = pager(res.meta);
        } catch (e) {
            if (requestId === lastRequest) errorBox(list, e.message, load);
        }
    }

    tabs.addEventListener('click', (e) => {
        const tab = e.target.closest('[data-status]');
        if (!tab) return;
        status = tab.dataset.status;
        page = 1;
        load();
    });
    cari.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => { page = 1; load(); }, 350);
    });
    nav.addEventListener('click', (e) => {
        const target = e.target.closest('[data-page]');
        if (!target) return;
        page = Number(target.dataset.page);
        load();
        root.scrollIntoView({ behavior: 'smooth' });
    });
    pasangAksi(root, load);

    loading(list);
    load();
}
