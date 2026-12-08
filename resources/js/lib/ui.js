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

/** Sama dengan resources/views/components/badge.blade.php */
const BADGES = {
    ditemukan: ['Barang Ditemukan', 'bg-green-100 text-green-800'],
    hilang: ['Barang Hilang', 'bg-amber-100 text-amber-800'],
    menunggu: ['Menunggu', 'bg-yellow-100 text-yellow-800'],
    terverifikasi: ['Terverifikasi', 'bg-green-100 text-green-800'],
    disetujui: ['Disetujui', 'bg-green-100 text-green-800'],
    ditolak: ['Ditolak', 'bg-red-100 text-red-800'],
    dikembalikan: ['Dikembalikan', 'bg-blue-100 text-blue-800'],
};

export function badge(type, extraClass = '') {
    const [text, cls] = BADGES[type] ?? [type, 'bg-neutral-100 text-neutral-700'];
    return `<span class="inline-block rounded-full px-3 py-0.5 text-xs font-bold ${cls} ${extraClass}">${esc(text)}</span>`;
}

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

/**
 * fetch() ke backend Laravel. Cookie session ikut terkirim (same-origin),
 * jadi user tetap dikenali dari login biasa. Melempar Error berisi pesan server.
 */
export async function api(url, { method = 'GET', body } = {}) {
    const res = await fetch(url, {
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
    el.innerHTML = `<p class="py-10 text-center text-sm text-neutral-500">${esc(text)}</p>`;
}

export function errorBox(el, message) {
    el.removeAttribute('aria-busy');
    el.innerHTML = `<div class="rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800" role="alert">${esc(message)}</div>`;
}

/** Pesan sukses / gagal di atas konten (sama seperti flash message Blade). */
export function flash(message, ok = true) {
    const box = document.querySelector('[data-flash]');
    if (!box) return;
    box.innerHTML = ok
        ? `<div class="mx-auto mb-6 max-w-3xl rounded-xl border border-green-300 bg-green-50 px-4 py-3 text-sm font-semibold text-green-800" role="status">${esc(message)}</div>`
        : `<div class="mx-auto mb-6 max-w-3xl rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800" role="alert">${esc(message)}</div>`;
}
