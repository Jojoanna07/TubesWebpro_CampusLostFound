/*
 * Helper kecil untuk client-side rendering (tanpa framework).
 * Semua teks dari server WAJIB lewat esc() sebelum masuk ke innerHTML.
 */

export function esc(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

/** Ikon garis; daftar path dari App\Support\Icon (window.__ICONS di layouts/base). */
export function icon(name, cls = 'h-5 w-5') {
    const paths = window.__ICONS?.[name] ?? window.__ICONS?.box ?? '';
    return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="${cls}" aria-hidden="true">${paths}</svg>`;
}

/** Sama dengan resources/views/components/badge.blade.php */
const BADGES = {
    ditemukan: ['Ditemukan', 'bg-mint text-primary'],
    hilang: ['Hilang', 'bg-warning-soft text-warning'],
    menunggu: ['Menunggu verifikasi', 'bg-warning-soft text-warning'],
    terverifikasi: ['Tampil di katalog', 'bg-mint text-primary'],
    peninjauan: ['Dalam peninjauan', 'bg-warning-soft text-warning'],
    disetujui: ['Siap diambil', 'bg-primary text-white'],
    ditolak: ['Ditolak', 'bg-error-soft text-error'],
    dikembalikan: ['Selesai', 'bg-mint text-primary'],
    diturunkan: ['Diturunkan', 'bg-canvas text-muted'],
};

export function badge(type, extraClass = '') {
    const [text, cls] = BADGES[type] ?? [type, 'bg-canvas text-muted'];
    return `<span class="pill ${cls} ${extraClass}">${esc(text)}</span>`;
}

/**
 * Isi kotak gambar barang (foto unggahan atau foto ilustrasi). Sama dengan components/item-gambar.blade.php.
 * Ikon ada di belakang foto: kalau foto gagal dimuat, ikonnya yang terlihat.
 */
export function itemVisual(item, iconCls = 'h-14 w-14', label = true) {
    const src = item.gambar_url ?? item.foto_url;
    if (!src) return icon(item.ikon, `${iconCls} text-primary`);
    const ilustrasi = item.gambar_ilustrasi ?? !item.foto_url;
    return `${icon(item.ikon, `${iconCls} text-primary`)}`
        + `<img src="${esc(src)}" alt="${ilustrasi ? '' : `Foto ${esc(item.nama)}`}" class="absolute inset-0 h-full w-full object-cover" loading="lazy" onerror="this.parentNode.querySelector('[data-foto-label]')?.remove(); this.remove()">`
        + (ilustrasi && label ? '<span data-foto-label class="absolute right-2 bottom-2 rounded-full bg-navy/75 px-2 py-0.5 text-[10px] font-bold text-white" title="Belum ada foto asli dari pelapor">Foto ilustrasi</span>' : '');
}

/** Kartu barang. Sama dengan resources/views/components/item-card.blade.php */
export function itemCard(item) {
    const visual = itemVisual(item);
    const jenis = item.jenis === 'hilang'
        ? '<span class="pill absolute top-2.5 left-2.5 bg-white text-warning">Hilang</span>'
        : '<span class="pill absolute top-2.5 left-2.5 bg-white text-primary">Ditemukan</span>';
    return `
<article class="card flex flex-col p-4 sm:p-5">
    <div class="relative flex h-40 items-center justify-center overflow-hidden rounded-input bg-linear-to-br ${esc(item.tone)}">${visual}${jenis}</div>
    <h3 class="mt-4 text-lg font-extrabold">${esc(item.nama)}</h3>
    <p class="mt-2 text-xs text-muted">${esc(item.kategori)}</p>
    <p class="mt-3 text-xs text-muted">${esc(item.lokasi)}</p>
    <p class="mt-1 text-xs text-muted">${esc(item.tanggal_pendek)}${item.status === 'dikembalikan' ? ' · <span class="font-bold text-primary">Sudah kembali ke pemilik</span>' : ''}</p>
    <a href="${esc(item.url)}" class="btn-secondary mt-4">Lihat detail ${icon('arrow-right', 'h-4 w-4')}</a>
</article>`;
}

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

/**
 * fetch() ke backend Laravel. Cookie session ikut terkirim (same-origin),
 * jadi user tetap dikenali dari login biasa. Melempar Error berisi pesan server.
 */
export async function api(url, { method = 'GET', body } = {}) {
    let res;
    try {
        res = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(method !== 'GET' ? { 'X-CSRF-TOKEN': csrfToken() } : {}),
                ...(body ? { 'Content-Type': 'application/json' } : {}),
            },
            body: body ? JSON.stringify(body) : undefined,
        });
    } catch {
        throw new Error('Gagal terhubung. Periksa koneksi internet lalu coba lagi.');
    }

    if (res.status === 401 || res.status === 419) {
        // Session habis: kembali ke halaman login.
        window.location.href = '/login';
        throw new Error('Sesi berakhir, silakan login lagi.');
    }

    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
        const firstError = data.errors ? Object.values(data.errors)[0]?.[0] : null;
        throw new Error(firstError || data.message || 'Terjadi kesalahan. Coba lagi.');
    }
    return data;
}

export function loading(el, text = 'Memuat data…') {
    el.setAttribute('aria-busy', 'true');
    el.innerHTML = `<p class="py-10 text-center text-sm text-muted">${esc(text)}</p>`;
}

export function errorBox(el, message, retry = null) {
    el.removeAttribute('aria-busy');
    el.innerHTML = `
<div class="rounded-card border border-error/30 bg-error-soft p-5 text-sm text-error" role="alert">
    <p class="font-bold">Data gagal dimuat</p>
    <p class="mt-1">${esc(message)}</p>
    ${retry ? '<button type="button" class="btn-primary btn-sm mt-3" data-retry>Coba lagi</button>' : ''}
</div>`;
    if (retry) el.querySelector('[data-retry]').addEventListener('click', retry);
}

/** Kotak "belum ada data" yang ramah, dengan aksi opsional. */
export function emptyState(title, text, action = '') {
    return `
<div class="rounded-card border border-dashed border-line bg-white px-6 py-10 text-center">
    <p class="font-extrabold">${esc(title)}</p>
    <p class="mx-auto mt-2 max-w-sm text-sm text-muted">${esc(text)}</p>
    ${action ? `<div class="mt-4">${action}</div>` : ''}
</div>`;
}

/** Pesan sukses / gagal di atas konten (sama seperti flash message Blade). */
export function flash(message, ok = true) {
    const box = document.querySelector('[data-flash]');
    if (!box) return;
    box.innerHTML = ok
        ? `<div class="mb-6 rounded-input border border-primary/30 bg-mint px-4 py-3 text-sm font-semibold text-primary" role="status">${esc(message)}</div>`
        : `<div class="mb-6 rounded-input border border-error/30 bg-error-soft px-4 py-3 text-sm font-semibold text-error" role="alert">${esc(message)}</div>`;
    box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

/** Tombol halaman sebelumnya / berikutnya (tombolnya punya data-page). */
export function pager(meta) {
    if (meta.last_page <= 1) return '';
    const btn = (page, label, disabled) => disabled
        ? `<button type="button" class="btn-secondary" disabled>${label}</button>`
        : `<button type="button" class="btn-secondary" data-page="${page}">${label}</button>`;
    return `
<div class="flex items-center justify-between gap-3">
    ${btn(meta.current_page - 1, '← Sebelumnya', meta.current_page <= 1)}
    <span class="text-sm text-muted">Halaman ${meta.current_page} dari ${meta.last_page}</span>
    ${btn(meta.current_page + 1, 'Berikutnya →', meta.current_page >= meta.last_page)}
</div>`;
}
