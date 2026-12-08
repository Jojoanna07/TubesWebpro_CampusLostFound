import { api, badge, esc, errorBox, loading } from '../lib/ui';

/*
 * Katalog (client-side rendering):
 * - data diambil dari GET /api/katalog
 * - filter langsung jalan saat mengetik / memilih, tanpa reload halaman
 * - URL ikut diperbarui, jadi hasil pencarian tetap bisa dibagikan / di-refresh
 */

function card(item) {
    return `
<article class="flex flex-col rounded-lg border border-neutral-700 bg-white p-5">
    <h3 class="text-lg">${esc(item.nama)}</h3>
    ${badge(item.jenis, 'mt-1 w-fit')}
    <dl class="mt-3 space-y-1 text-sm">
        <div class="flex gap-2"><dt class="font-display font-bold italic">Kategori:</dt><dd>${esc(item.kategori)}</dd></div>
        <div class="flex gap-2"><dt class="font-display font-bold italic">Lokasi:</dt><dd>${esc(item.lokasi)}</dd></div>
        <div class="flex gap-2"><dt class="font-display font-bold italic">Tanggal:</dt><dd>${esc(item.tanggal_label)}</dd></div>
    </dl>
    ${item.status === 'dikembalikan' ? `<p class="mt-2">${badge('dikembalikan')}</p>` : ''}
    <a href="${esc(item.url)}" class="btn-primary mt-4 w-fit">Lihat detail</a>
</article>`;
}

function pager(meta) {
    if (meta.last_page <= 1) return '';
    const btn = (page, label, disabled) => disabled
        ? `<span class="btn-muted opacity-50" aria-disabled="true">${label}</span>`
        : `<button type="button" class="btn-primary" data-page="${page}">${label}</button>`;
    return `
<div class="flex items-center justify-between gap-3">
    ${btn(meta.current_page - 1, 'Sebelumnya', meta.current_page <= 1)}
    <span class="text-sm">Halaman ${meta.current_page} dari ${meta.last_page}</span>
    ${btn(meta.current_page + 1, 'Berikutnya', meta.current_page >= meta.last_page)}
</div>`;
}

export function initKatalog(root) {
    const form = root.querySelector('[data-katalog-form]');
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

    async function load() {
        const p = params();
        const requestId = ++lastRequest;
        history.replaceState(null, '', p.toString() ? `?${p}` : location.pathname);
        loading(list);

        try {
            const res = await api(`${endpoint}?${p}`);
            if (requestId !== lastRequest) return; // ada request yang lebih baru

            list.removeAttribute('aria-busy');
            count.textContent = `${res.meta.total} dari ${res.meta.total_publik} barang`;
            list.innerHTML = res.data.length
                ? `<div class="grid gap-5 md:grid-cols-2">${res.data.map(card).join('')}</div>`
                : '<p class="py-10 text-center text-sm">Tidak ada barang yang cocok. Ubah kata kunci atau reset filter.</p>';
            nav.innerHTML = pager(res.meta);
        } catch (e) {
            if (requestId === lastRequest) errorBox(list, e.message);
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
    root.querySelector('[data-katalog-reset]').addEventListener('click', (e) => {
        e.preventDefault();
        form.reset();
        form.querySelectorAll('input, select').forEach((el) => { el.value = ''; });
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
