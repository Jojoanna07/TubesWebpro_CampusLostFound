import { api, badge, esc, errorBox, loading } from '../lib/ui';

/* Status Laporan: daftar laporan milik user dari GET /api/laporan-saya. */
export async function initStatus(root) {
    const list = root.querySelector('[data-status-list]');
    loading(list);

    try {
        const { data } = await api(root.dataset.endpoint);
        list.removeAttribute('aria-busy');
        list.innerHTML = data.length
            ? `<ul class="divide-y divide-neutral-200">${data.map((r) => `
<li class="flex flex-wrap items-center justify-between gap-3 py-4">
    <div>
        <p class="font-semibold">${r.status === 'terverifikasi' || r.status === 'dikembalikan'
            ? `<a href="${esc(r.url)}" class="hover:underline">${esc(r.nama)}</a>` : esc(r.nama)}</p>
        <p class="text-xs">${esc(r.tanggal_label)} · ${esc(r.lokasi)}</p>
        ${r.alasan_penolakan ? `<p class="mt-1 text-xs text-red-700">Alasan penolakan: ${esc(r.alasan_penolakan)}</p>` : ''}
    </div>
    <div class="flex items-center gap-2">${badge(r.jenis)}${badge(r.status)}</div>
</li>`).join('')}</ul>`
            : `<p class="py-8 text-center text-sm">Belum ada laporan. <a href="${esc(root.dataset.createUrl)}" class="font-bold underline">Buat laporan</a></p>`;
    } catch (e) {
        errorBox(list, e.message);
    }
}
