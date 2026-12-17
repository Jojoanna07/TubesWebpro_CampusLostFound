import { api, badge, esc, errorBox, loading } from '../lib/ui';

/* Klaim Saya: daftar klaim milik user dari GET /api/klaim-saya. */
export async function initKlaim(root) {
    const body = root.querySelector('[data-klaim-list]');
    loading(body);

    try {
        const { data } = await api(root.dataset.endpoint);
        body.removeAttribute('aria-busy');
        body.innerHTML = data.length
            ? `<table class="w-full text-left text-sm">
    <thead><tr class="border-b border-neutral-300 font-display italic"><th class="py-2">Barang</th><th>Tanggal klaim</th><th>Status</th><th></th></tr></thead>
    <tbody>${data.map((c) => `
        <tr class="border-b border-neutral-200">
            <td class="py-3 font-semibold"><a href="${esc(c.barang_url)}" class="hover:underline">${esc(c.barang)}</a></td>
            <td>${esc(c.tanggal_label)}</td>
            <td>${badge(c.status)}
                ${c.status === 'ditolak' && c.alasan_penolakan ? `<p class="mt-1 text-xs text-red-700">Alasan: ${esc(c.alasan_penolakan)}</p>` : ''}</td>
            <td class="text-xs">${c.pengambilan ? `
                <div class="rounded-lg bg-green-50 p-2">
                    <p class="font-bold">Ambil barang di:</p>
                    <p>${esc(c.pengambilan.lokasi)}</p>
                    <p>${esc(c.pengambilan.jadwal)}</p>
                    ${c.pengambilan.kontak ? `<p>Kontak: ${esc(c.pengambilan.kontak)}</p>` : ''}
                    ${c.pengambilan.catatan ? `<p>${esc(c.pengambilan.catatan)}</p>` : ''}
                    <p class="mt-1 italic">Bawa KTM untuk verifikasi.</p>
                </div>` : ''}</td>
        </tr>`).join('')}
    </tbody>
</table>`
            : '<p class="py-8 text-center text-sm">Belum ada klaim yang kamu ajukan.</p>';
    } catch (e) {
        errorBox(body, e.message);
    }
}
