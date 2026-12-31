import { api, emptyState, errorBox, itemCard, loading, pager } from '../lib/ui';

/*
 * Katalog (client-side rendering):
 * - data diambil dari GET /api/katalog
 * - filter langsung jalan saat mengetik / memilih, tanpa reload halaman
 * - URL ikut diperbarui, jadi hasil pencarian tetap bisa dibagikan / di-refresh
 */

export function initKatalog(root) {
    const form = root.querySelector('[data-katalog-form]');
    const jenisInput = root.querySelector('[data-katalog-jenis]');
    const chips = root.querySelector('[data-katalog-chips]');
    const list = root.querySelector('[data-katalog-list]');
    const count = root.querySelector('[data-katalog-count]');
    const nav = root.querySelector('[data-katalog-pager]');
    const endpoint = root.dataset.endpoint;

    let page = Number(new URLSearchParams(location.search).get('page')) || 1;
    let timer;
    let lastRequest = 0;

    function params() {
        const p = new URLSearchParams();
        for (const [key, value] of new FormData(form)) {
            if (String(value).trim() !== '') p.set(key, String(value).trim());
        }
        if (page > 1) p.set('page', page);
        return p;
    }

    function paintChips(jumlah) {
        chips.querySelectorAll('[data-jenis]').forEach((chip) => {
            const active = chip.dataset.jenis === jenisInput.value;
            chip.classList.toggle('chip-active', active);
            chip.setAttribute('aria-pressed', active);
        });
        if (jumlah) {
            chips.querySelectorAll('[data-n]').forEach((el) => { el.textContent = `(${jumlah[el.dataset.n] ?? 0})`; });
        }
    }

    async function load() {
        const p = params();
        const requestId = ++lastRequest;
        history.replaceState(null, '', p.toString() ? `?${p}` : location.pathname);
        paintChips();
        loading(list);

        try {
            const res = await api(`${endpoint}?${p}`);
            if (requestId !== lastRequest) return; // ada request yang lebih baru

            list.removeAttribute('aria-busy');
            paintChips(res.meta.jumlah);
            count.textContent = `${res.meta.total} barang ditampilkan`;
            list.innerHTML = res.data.length
                ? `<div class="grid-barang">${res.data.map(itemCard).join('')}</div>`
                : emptyState('Belum ada hasil', 'Coba nama barang lain atau ubah kategori dan lokasi pencarian.',
                    '<button type="button" class="btn-secondary" data-reset>Ubah pencarian</button>');
            nav.innerHTML = pager(res.meta);
        } catch (e) {
            if (requestId === lastRequest) errorBox(list, e.message, load);
        }
    }

    const reload = () => { page = 1; load(); };

    form.addEventListener('submit', (e) => { e.preventDefault(); reload(); });
    form.addEventListener('change', reload);
    form.addEventListener('input', (e) => {
        if (e.target.tagName !== 'INPUT') return;
        clearTimeout(timer);
        timer = setTimeout(reload, 350); // tunggu user selesai mengetik
    });
    chips.addEventListener('click', (e) => {
        const chip = e.target.closest('[data-jenis]');
        if (!chip) return;
        jenisInput.value = chip.dataset.jenis;
        reload();
    });
    list.addEventListener('click', (e) => {
        if (!e.target.closest('[data-reset]')) return;
        form.querySelectorAll('input, select').forEach((el) => { if (el.name !== '_token') el.value = ''; });
        form.querySelector('input[name="nama"]')?.focus();
        reload();
    });
    nav.addEventListener('click', (e) => {
        const target = e.target.closest('[data-page]');
        if (!target) return;
        page = Number(target.dataset.page);
        load();
        root.scrollIntoView({ behavior: 'smooth' });
    });

    load();
}
