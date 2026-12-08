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
    <td>${esc(c.pengklaim)}</td>
    <td>${esc(c.bukti_teks)}
        <a href="${esc(c.bukti_url)}" target="_blank" rel="noopener" class="mt-1 block text-xs font-bold underline">Lihat foto bukti</a></td>
    <td class="whitespace-nowrap text-right">
        ${c.status === 'menunggu'
            ? actionButton(c.setujui_url, 'btn-ok', 'Setujui') + rejectForm(c.tolak_url, c.barang)
            : badge('disetujui', 'mb-2') + actionButton(c.kembalikan_url, 'btn-primary', 'Konfirmasi pengembalian')}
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

        const body = form.hasAttribute('data-needs-reason') ? { alasan: form.alasan.value } : undefined;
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
