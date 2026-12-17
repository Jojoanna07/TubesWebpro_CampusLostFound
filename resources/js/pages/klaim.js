import { api, badge, emptyState, errorBox, esc, icon, loading, itemVisual } from '../lib/ui';

/* Klaim Saya: daftar klaim milik user dari GET /api/klaim-saya. */

function pickup(p) {
    if (!p) return '';
    return `
<div class="mt-4 rounded-input border border-primary/30 bg-mint p-4 text-sm">
    <p class="font-extrabold text-primary">Barang siap diambil</p>
    <dl class="mt-3 grid gap-2 sm:grid-cols-[auto_1fr] sm:gap-x-4">
        <dt class="flex items-center gap-2 text-muted">${icon('pin', 'h-4 w-4')} Lokasi</dt><dd class="font-bold">${esc(p.lokasi)}</dd>
        <dt class="flex items-center gap-2 text-muted">${icon('calendar', 'h-4 w-4')} Jadwal</dt><dd class="font-bold">${esc(p.jadwal)}</dd>
        ${p.kontak ? `<dt class="flex items-center gap-2 text-muted">${icon('phone', 'h-4 w-4')} Kontak</dt><dd class="font-bold">${esc(p.kontak)}</dd>` : ''}
        ${p.catatan ? `<dt class="text-muted">Catatan</dt><dd>${esc(p.catatan)}</dd>` : ''}
    </dl>
    <p class="mt-3 text-xs text-muted">Bawa KTM untuk verifikasi. Kamu tidak perlu bertemu penemunya.</p>
</div>`;
}

function row(c) {
    const status = c.status === 'menunggu' ? 'peninjauan' : c.status;
    return `
<article class="card">
    <div class="flex flex-wrap items-start gap-4">
        <div class="relative flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-input bg-linear-to-br ${esc(c.barang_tone)}">${itemVisual({ ikon: c.barang_ikon, gambar_url: c.barang_gambar, nama: c.barang, gambar_ilustrasi: true }, 'h-8 w-8', false)}</div>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <a href="${esc(c.barang_url)}" class="text-lg font-extrabold hover:text-primary">${esc(c.barang)}</a>
                ${badge(status)}
            </div>
            <p class="mt-1 text-xs text-muted">Diajukan ${esc(c.tanggal_pendek)} · ${esc(c.barang_lokasi)}</p>
        </div>
    </div>
    ${c.status === 'menunggu' ? '<p class="mt-4 text-sm text-muted">Admin sedang memeriksa bukti kepemilikanmu. Kamu akan mendapat notifikasi setelah diputuskan.</p>' : ''}
    ${c.status === 'ditolak' && c.alasan_penolakan ? `<p class="mt-4 rounded-input bg-error-soft px-4 py-3 text-sm text-error">Alasan: ${esc(c.alasan_penolakan)}</p>` : ''}
    ${c.status === 'dikembalikan' ? '<p class="mt-4 text-sm text-primary">Barang sudah kamu terima. Terima kasih!</p>' : ''}
    ${pickup(c.pengambilan)}
</article>`;
}

export async function initKlaim(root) {
    const body = root.querySelector('[data-klaim-list]');

    async function load() {
        loading(body);
        try {
            const { data } = await api(root.dataset.endpoint);
            body.removeAttribute('aria-busy');
            body.innerHTML = data.length
                ? `<div class="grid gap-4 lg:grid-cols-2">${data.map(row).join('')}</div>`
                : emptyState('Belum ada klaim', 'Lihat katalog barang ditemukan. Kalau ada barangmu, buka detailnya lalu ajukan klaim.',
                    `<a href="${esc(root.dataset.katalogUrl)}" class="btn-secondary">Buka katalog</a>`);
        } catch (e) {
            errorBox(body, e.message, load);
        }
    }

    load();
}
