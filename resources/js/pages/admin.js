import { api, badge, emptyState, errorBox, esc, flash, icon, itemVisual, loading } from '../lib/ui';

/*
 * Dashboard admin (client-side rendering):
 * - statistik + antrean diambil dari GET /api/admin/dashboard
 * - tombol Verifikasi / Tolak / Setujui / Konfirmasi dikirim lewat fetch (POST + CSRF),
 *   lalu dashboard dirender ulang tanpa reload halaman.
 */

const STAT_ICONS = ['file', 'bag', 'check', 'shield'];

function rejectForm(url, label) {
    return `
<form data-action="${esc(url)}" data-needs-reason class="flex gap-2">
    <input name="alasan" required maxlength="500" placeholder="Alasan penolakan" aria-label="Alasan penolakan ${esc(label)}" class="input py-2 text-xs">
    <button class="btn-danger btn-sm shrink-0">Tolak</button>
</form>`;
}

function actionButton(url, cls, text) {
    return `<form data-action="${esc(url)}"><button class="${cls} w-full">${text}</button></form>`;
}

/** Form serah terima: admin wajib mengisi lokasi + jadwal pengambilan. */
function pickupForm(url, label, p = null, button = 'Setujui & kirim info pengambilan') {
    const v = (k) => esc(p?.[k] ?? '');
    return `
<form data-action="${esc(url)}" data-fields class="space-y-2 rounded-input bg-canvas p-3">
    <p class="text-xs font-bold text-ink">Info pengambilan untuk pengklaim</p>
    <input name="lokasi_pengambilan" required maxlength="150" value="${v('lokasi')}" placeholder="Lokasi, mis. TULT lt. 6 ruang 6.04" aria-label="Lokasi pengambilan ${esc(label)}" class="input py-2 text-xs">
    <input name="jadwal_pengambilan" required maxlength="100" value="${v('jadwal')}" placeholder="Jadwal, mis. Senin–Jumat 09.00–15.00" aria-label="Jadwal pengambilan ${esc(label)}" class="input py-2 text-xs">
    <input name="kontak_pengambilan" maxlength="100" value="${v('kontak')}" placeholder="Kontak admin/pos (opsional)" aria-label="Kontak pengambilan ${esc(label)}" class="input py-2 text-xs">
    <input name="catatan_pengambilan" maxlength="500" value="${v('catatan')}" placeholder="Catatan (opsional), mis. tanya petugas jaga" aria-label="Catatan pengambilan ${esc(label)}" class="input py-2 text-xs">
    <button class="btn-ok w-full">${esc(button)}</button>
</form>`;
}

function thumb(r) {
    return `<div class="relative flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-input bg-linear-to-br ${esc(r.tone)}">${itemVisual(r, 'h-7 w-7', false)}</div>`;
}

function renderStats(stats) {
    return stats.map((s, i) => `
<a href="${esc(s.url)}" class="card block text-center transition hover:border-primary">
    <div class="flex items-center justify-center gap-3">${icon(STAT_ICONS[i] ?? 'grid', 'h-6 w-6 text-primary')}<p class="text-3xl font-extrabold">${esc(String(s.value).padStart(2, '0'))}</p></div>
    <p class="mt-3 text-sm text-muted">${esc(s.label)}</p>
</a>`).join('');
}

export function renderPending(rows) {
    if (!rows.length) return `<div class="lg:col-span-2">${emptyState('Semua laporan sudah diperiksa', 'Laporan baru akan muncul di sini dan kamu akan mendapat notifikasi.')}</div>`;
    return rows.map((p) => `
<article class="card space-y-4">
    <div class="flex gap-4">
        ${thumb(p)}
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <a href="${esc(p.url)}" class="font-extrabold hover:text-primary">${esc(p.nama)}</a>${badge(p.jenis)}
            </div>
            <p class="mt-1 text-xs text-muted">${esc(p.kategori)} · ${esc(p.lokasi)} · ${esc(p.tanggal_label)}</p>
            <p class="mt-1 text-xs text-muted">Pelapor: ${esc(p.pelapor)}</p>
        </div>
    </div>
    <dl class="grid gap-1 rounded-input bg-canvas p-3 text-xs">
        <dt class="font-bold">Ciri rahasia</dt><dd class="text-muted">${esc(p.ciri_rahasia || '-')}</dd>
        ${p.posisi_barang ? `<dt class="mt-2 font-bold">Posisi barang sekarang</dt><dd class="text-muted">${esc(p.posisi_barang)}</dd>` : ''}
    </dl>
    <div class="grid gap-2 sm:grid-cols-[auto_1fr]">
        ${actionButton(p.verifikasi_url, 'btn-ok', 'Verifikasi')}
        ${rejectForm(p.tolak_url, p.nama)}
    </div>
</article>`).join('');
}

/** Barang yang sudah diproses: bisa diturunkan (wajib alasan), atau dinaikkan kalau sedang ditolak/diturunkan. */
export function renderKatalog(rows) {
    if (!rows.length) return emptyState('Tidak ada barang di sini', 'Coba tab atau kata kunci lain.');
    return rows.map((r) => {
        const ditolak = r.status === 'ditolak';
        const turun = ditolak || r.status === 'diturunkan';
        let aksi;
        if (turun) {
            aksi = `<p class="text-xs text-muted"><span class="font-bold text-ink">${ditolak ? 'Alasan ditolak' : 'Alasan diturunkan'}:</span> ${esc(r.alasan || '-')}</p>
                ${actionButton(r.tampilkan_url, 'btn-secondary btn-sm', `${icon('eye', 'h-4 w-4')} ${ditolak ? 'Naikkan ke katalog' : 'Tampilkan lagi di katalog'}`)}`;
        } else if (r.klaim_siap_diambil > 0) {
            aksi = '<p class="rounded-input bg-warning-soft px-3 py-2 text-xs text-warning">Sedang menunggu diambil pemiliknya. Untuk menurunkannya, tolak dulu klaim yang disetujui di <a href="/admin#klaim" class="font-bold underline">dashboard</a>.</p>';
        } else {
            aksi = `<details>
                <summary class="cursor-pointer text-xs font-bold text-error">Turunkan dari katalog</summary>
                <form data-action="${esc(r.turunkan_url)}" data-needs-reason class="mt-2 space-y-2">
                    <input name="alasan" required maxlength="500" placeholder="Alasan, mis. salah verifikasi / data tidak sesuai" aria-label="Alasan menurunkan ${esc(r.nama)}" class="input py-2 text-xs">
                    ${r.klaim_menunggu > 0 ? `<p class="text-xs text-warning">${esc(r.klaim_menunggu)} klaim yang menunggu akan otomatis ditolak.</p>` : ''}
                    <button class="btn-danger btn-sm">Turunkan</button>
                </form>
            </details>`;
        }
        return `
<article class="card space-y-3">
    <div class="flex gap-4">
        ${thumb(r)}
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <a href="${esc(r.url)}" class="font-extrabold hover:text-primary">${esc(r.nama)}</a>
                <span class="flex gap-1">${badge(r.jenis)}${badge(r.status)}</span>
            </div>
            <p class="mt-1 text-xs text-muted">${esc(r.kategori)} · ${esc(r.lokasi)}</p>
            <p class="mt-1 text-xs text-muted">Pelapor: ${esc(r.pelapor)}</p>
        </div>
    </div>
    ${aksi}
</article>`;
    }).join('');
}

function renderClaims(rows) {
    if (!rows.length) return `<div class="lg:col-span-2">${emptyState('Tidak ada klaim yang perlu diproses', 'Klaim baru akan muncul di sini.')}</div>`;
    return rows.map((c) => {
        const approved = c.status === 'disetujui';
        const info = c.pengambilan;
        return `
<article class="card space-y-4">
    <div class="flex gap-4">
        ${thumb(c)}
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="font-extrabold">${esc(c.barang)}</p>${badge(approved ? 'disetujui' : 'peninjauan')}
            </div>
            <p class="mt-1 text-xs text-muted">Pengklaim: ${esc(c.pengklaim)}</p>
        </div>
    </div>
    <dl class="grid gap-1 rounded-input bg-canvas p-3 text-xs">
        <dt class="font-bold">Nama pemilik</dt><dd class="text-muted">${esc(c.nama_pemilik || '-')}</dd>
        <dt class="mt-2 font-bold">Ciri khusus dari pengklaim</dt><dd class="text-muted">${esc(c.bukti_teks)}</dd>
        <dt class="mt-2 font-bold">Ciri rahasia dari penemu</dt><dd class="text-muted">${esc(c.ciri_rahasia || '-')}</dd>
        <dt class="mt-2 font-bold">Kontak pengklaim</dt><dd class="text-muted">${esc(c.kontak || c.no_hp || '-')}</dd>
        ${c.posisi_barang ? `<dt class="mt-2 font-bold">Posisi barang sekarang</dt><dd class="text-muted">${esc(c.posisi_barang)}</dd>` : ''}
        ${c.ada_foto ? `<dd class="mt-2"><a href="${esc(c.bukti_url)}" target="_blank" rel="noopener" class="font-bold text-primary underline">Lihat foto bukti</a></dd>` : ''}
    </dl>
    ${approved
        ? `<div class="rounded-input border border-primary/30 bg-mint p-3 text-xs">
               <p class="font-bold text-primary">Info pengambilan terkirim</p>
               <p class="mt-1">${info ? `${esc(info.lokasi)} · ${esc(info.jadwal)}${info.kontak ? ` · ${esc(info.kontak)}` : ''}` : '-'}</p>
           </div>
           ${actionButton(c.kembalikan_url, 'btn-primary', 'Konfirmasi barang sudah diambil')}
           <details><summary class="cursor-pointer text-xs font-bold text-primary">Ubah info pengambilan</summary><div class="mt-2">${pickupForm(c.pengambilan_url, c.barang, info, 'Simpan & kirim ulang')}</div></details>
           ${rejectForm(c.tolak_url, c.barang)}`
        : `${pickupForm(c.setujui_url, c.barang)}${rejectForm(c.tolak_url, c.barang)}`}
</article>`;
    }).join('');
}

/** Kirim form [data-action] lewat fetch lalu muat ulang datanya (dipakai dashboard dan Kelola Barang). */
export function pasangAksi(root, load) {
    // Satu listener untuk semua tombol aksi (event delegation).
    root.addEventListener('submit', async (e) => {
        const form = e.target.closest('form[data-action]');
        if (!form) return;
        e.preventDefault();
        if (!form.reportValidity()) return;

        let body;
        if (form.hasAttribute('data-needs-reason')) body = { alasan: form.alasan.value };
        if (form.hasAttribute('data-fields')) body = Object.fromEntries(new FormData(form));
        form.querySelectorAll('button, input').forEach((el) => { el.disabled = true; });

        try {
            const res = await api(form.dataset.action, { method: 'POST', body });
            flash(res.message, true);
        } catch (err) {
            flash(err.message, false);
        }
        await load();
    });
}

export function initAdmin(root) {
    const stats = root.querySelector('[data-admin-stats]');
    const pending = root.querySelector('[data-admin-pending]');
    const claims = root.querySelector('[data-admin-claims]');
    // Antrean panjang tidak ditampilkan sekaligus; sisanya lewat tombol / halaman Kelola Barang.
    const LAPORAN_DI_DASHBOARD = 4;
    let batasKlaim = 6;
    let data = null;

    function draw() {
        stats.innerHTML = renderStats(data.stats);
        const sisa = data.pending.length - LAPORAN_DI_DASHBOARD;
        pending.innerHTML = renderPending(data.pending.slice(0, LAPORAN_DI_DASHBOARD))
            + (sisa > 0 ? `<a href="/admin/barang?status=menunggu" class="btn-secondary lg:col-span-2">Lihat ${sisa} laporan lainnya</a>` : '');
        const sisaKlaim = data.claims.length - batasKlaim;
        claims.innerHTML = renderClaims(data.claims.slice(0, batasKlaim))
            + (sisaKlaim > 0 ? `<button type="button" class="btn-secondary lg:col-span-2" data-klaim-lagi>Tampilkan ${Math.min(6, sisaKlaim)} klaim berikutnya</button>` : '');
    }
    claims.addEventListener('click', (e) => {
        if (!e.target.closest('[data-klaim-lagi]')) return;
        batasKlaim += 6;
        draw();
    });

    async function load() {
        try {
            data = await api(root.dataset.endpoint);
            draw();
            root.removeAttribute('aria-busy');
        } catch (e) {
            errorBox(stats, e.message, load);
        }
    }

    pasangAksi(root, load);

    root.setAttribute('aria-busy', 'true');
    loading(pending);
    loading(claims);
    loading(stats);
    load();
}
