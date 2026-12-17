import { api, badge, esc, errorBox, flash, loading } from '../lib/ui';

/*
 * Dashboard admin (client-side rendering):
 * - statistik + antrean diambil dari GET /api/admin/dashboard
 * - tombol Verifikasi / Tolak / Setujui / Konfirmasi dikirim lewat fetch (POST + CSRF),
 *   lalu dashboard dirender ulang tanpa reload halaman.
 */

function rejectForm(url, label) {
    return `
<form data-action="${esc(url)}" data-needs-reason class="mt-2 flex items-center justify-end gap-2">
    <input name="alasan" required maxlength="500" placeholder="Alasan penolakan" aria-label="Alasan penolakan ${esc(label)}" class="input w-44 py-1 text-xs">
    <button class="btn-danger">Tolak</button>
</form>`;
}

function actionButton(url, cls, text) {
    return `<form data-action="${esc(url)}" class="mb-2 inline"><button class="${cls}">${text}</button></form>`;
}

/** Form setujui klaim: admin wajib mengisi lokasi + jadwal pengambilan (serah terima lewat admin). */
function pickupForm(url, label, p = null, button = 'Setujui') {
    const v = (k) => esc(p?.[k] ?? '');
    return `
<form data-action="${esc(url)}" data-fields class="mt-2 grid gap-1 text-left">
    <input name="lokasi_pengambilan" required maxlength="150" value="${v('lokasi')}" placeholder="Lokasi ambil, mis. TULT lt. 6 ruang 6.04" aria-label="Lokasi pengambilan ${esc(label)}" class="input py-1 text-xs">
    <input name="jadwal_pengambilan" required maxlength="100" value="${v('jadwal')}" placeholder="Jadwal, mis. Senin–Jumat 09.00–15.00" aria-label="Jadwal pengambilan ${esc(label)}" class="input py-1 text-xs">
    <input name="kontak_pengambilan" maxlength="100" value="${v('kontak')}" placeholder="Kontak admin/pos (opsional)" aria-label="Kontak pengambilan ${esc(label)}" class="input py-1 text-xs">
    <button class="btn-ok">${esc(button)}</button>
</form>`;
}

function pickupInfo(p) {
    if (!p) return '';
    return `<p class="mt-1 text-xs">Ambil di <b>${esc(p.lokasi)}</b>, ${esc(p.jadwal)}${p.kontak ? ` · ${esc(p.kontak)}` : ''}</p>`;
}

function renderStats(stats) {
    return stats.map((s) => `
<div class="rounded-2xl bg-white p-5"><p class="font-display text-3xl font-bold italic">${esc(s.value)}</p><p class="text-sm">${esc(s.label)}</p></div>`).join('');
}

function renderPending(rows) {
    if (!rows.length) return '<tr><td colspan="5" class="py-8 text-center">Tidak ada laporan yang menunggu verifikasi.</td></tr>';
    return rows.map((p) => `
<tr class="border-b border-neutral-200 align-top">
    <td class="py-3"><a href="${esc(p.url)}" class="font-semibold hover:underline">${esc(p.nama)}</a><p class="text-xs">${esc(p.tanggal_label)}</p></td>
    <td>${badge(p.jenis)}</td>
    <td>${esc(p.pelapor)}</td>
    <td>${esc(p.ciri_rahasia || '-')}</td>
    <td class="whitespace-nowrap text-right">
        ${actionButton(p.verifikasi_url, 'btn-ok', 'Verifikasi')}
        ${rejectForm(p.tolak_url, p.nama)}
    </td>
</tr>`).join('');
}

function renderClaims(rows) {
    if (!rows.length) return '<tr><td colspan="4" class="py-8 text-center">Tidak ada klaim yang perlu diperiksa.</td></tr>';
    return rows.map((c) => `
<tr class="border-b border-neutral-200 align-top">
    <td class="py-3">
        <p class="font-semibold">${esc(c.barang)}</p>
        <p class="text-xs">Ciri rahasia pelapor: ${esc(c.ciri_rahasia || '-')}</p>
    </td>
    <td>${esc(c.pengklaim)}${c.no_hp ? `<p class="text-xs">HP: ${esc(c.no_hp)}</p>` : ''}</td>
    <td>${esc(c.bukti_teks)}
        <a href="${esc(c.bukti_url)}" target="_blank" rel="noopener" class="mt-1 block text-xs font-bold underline">Lihat foto bukti</a></td>
    <td class="whitespace-nowrap text-right">
        ${c.status === 'menunggu'
            ? pickupForm(c.setujui_url, c.barang) + rejectForm(c.tolak_url, c.barang)
            : badge('disetujui', 'mb-2') + pickupInfo(c.pengambilan)
              + actionButton(c.kembalikan_url, 'btn-primary', 'Konfirmasi pengembalian')
              + `<details class="text-left"><summary class="cursor-pointer text-xs font-bold underline">Ubah info pengambilan</summary>${pickupForm(c.pengambilan_url, c.barang, c.pengambilan, 'Simpan')}</details>`}
    </td>
</tr>`).join('');
}

export function initAdmin(root) {
    const stats = root.querySelector('[data-admin-stats]');
    const pending = root.querySelector('[data-admin-pending]');
    const claims = root.querySelector('[data-admin-claims]');

    async function load() {
        try {
            const data = await api(root.dataset.endpoint);
            stats.innerHTML = renderStats(data.stats);
            pending.innerHTML = renderPending(data.pending);
            claims.innerHTML = renderClaims(data.claims);
            root.removeAttribute('aria-busy');
        } catch (e) {
            errorBox(stats, e.message);
        }
    }

    // Satu listener untuk semua tombol aksi (event delegation).
    root.addEventListener('submit', async (e) => {
        const form = e.target.closest('form[data-action]');
        if (!form) return;
        e.preventDefault();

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

    root.setAttribute('aria-busy', 'true');
    [pending, claims].forEach((el) => { el.innerHTML = '<tr><td colspan="5" class="py-8 text-center text-neutral-500">Memuat data…</td></tr>'; });
    loading(stats);
    load();
}
