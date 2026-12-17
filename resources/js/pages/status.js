import { api, badge, emptyState, errorBox, esc, icon, loading } from '../lib/ui';

/*
 * Status Laporan: gabungan laporan (GET /api/laporan-saya) dan klaim (GET /api/klaim-saya)
 * dalam satu tabel, plus "Perjalanan laporanmu" untuk baris yang dipilih.
 */

const JENIS = { hilang: 'Laporan kehilangan', ditemukan: 'Laporan penemuan' };

function toRows(laporan, klaim) {
    const a = laporan.map((r) => ({
        key: `l${r.id}`, tipe: 'laporan', nama: r.nama, jenis: JENIS[r.jenis] ?? r.jenis,
        tanggal: r.tanggal_pendek, status: r.status, url: r.url, alasan: r.alasan_penolakan, raw: r,
    }));
    const b = klaim.map((c) => ({
        key: `k${c.id}`, tipe: 'klaim', nama: c.barang, jenis: 'Klaim barang', tanggal: c.tanggal_pendek,
        status: c.status === 'menunggu' ? 'peninjauan' : c.status, url: c.barang_url, alasan: c.alasan_penolakan, raw: c,
    }));
    return [...a, ...b];
}

/** Langkah-langkah perjalanan: [judul, keterangan, state] dengan state done | now | todo | fail */
function steps(row) {
    const s = row.raw.status;
    if (row.tipe === 'laporan') {
        const verified = ['terverifikasi', 'dikembalikan'].includes(s);
        return [
            ['Laporan dikirim', row.tanggal, 'done'],
            ['Verifikasi admin', s === 'menunggu' ? 'Sedang diproses' : s === 'ditolak' ? `Ditolak: ${row.alasan ?? ''}` : 'Disetujui',
                s === 'menunggu' ? 'now' : s === 'ditolak' ? 'fail' : 'done'],
            s === 'diturunkan'
                ? ['Tampil di katalog', `Diturunkan admin: ${row.alasan ?? ''}`, 'fail']
                : ['Tampil di katalog', verified ? 'Bisa dicari semua orang' : 'Setelah terverifikasi', verified ? 'done' : 'todo'],
            ['Barang kembali', s === 'dikembalikan' ? 'Sudah diserahkan' : 'Konfirmasi penyerahan', s === 'dikembalikan' ? 'done' : (s === 'terverifikasi' ? 'now' : 'todo')],
        ];
    }
    const p = row.raw.pengambilan;
    return [
        ['Klaim diajukan', row.tanggal, 'done'],
        ['Admin meninjau', s === 'menunggu' ? 'Sedang diperiksa' : s === 'ditolak' ? `Ditolak: ${row.alasan ?? ''}` : 'Kepemilikan dikonfirmasi',
            s === 'menunggu' ? 'now' : s === 'ditolak' ? 'fail' : 'done'],
        ['Jadwal pengambilan', p ? `${p.lokasi}, ${p.jadwal}` : 'Ditentukan admin', s === 'disetujui' ? 'now' : s === 'dikembalikan' ? 'done' : 'todo'],
        ['Barang diterima', s === 'dikembalikan' ? 'Selesai' : 'Bawa KTM saat mengambil', s === 'dikembalikan' ? 'done' : 'todo'],
    ];
}

const STEP_STYLE = {
    done: ['bg-mint', 'check', 'text-primary'],
    now: ['bg-warning-soft', 'clock', 'text-warning'],
    fail: ['bg-error-soft', 'x', 'text-error'],
    todo: ['bg-canvas', 'clock', 'text-muted'],
};

function journey(row) {
    return `
<h2 class="text-lg">Perjalanan ${row.tipe === 'klaim' ? 'klaimmu' : 'laporanmu'}</h2>
<p class="mt-2 text-sm text-muted">${esc(row.nama)} · ${esc(row.jenis)}</p>
<ol class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
    ${steps(row).map(([judul, ket, state]) => {
        const [bg, ic, color] = STEP_STYLE[state];
        return `<li class="rounded-input ${bg} p-4">
            <span class="${color}">${icon(ic, 'h-5 w-5')}</span>
            <p class="mt-3 text-sm font-bold">${esc(judul)}</p>
            <p class="mt-1 text-xs text-muted">${esc(ket)}</p>
        </li>`;
    }).join('')}
</ol>
${row.raw.pengambilan ? `<p class="mt-4 text-sm"><a href="/klaim" class="font-bold text-primary hover:underline">Lihat detail pengambilan →</a></p>` : ''}`;
}

function table(rows, selected) {
    return `
<div class="overflow-x-auto">
<table class="w-full min-w-[560px] text-sm">
    <thead><tr class="table-head"><th class="px-4 py-3">Barang</th><th class="px-4">Jenis</th><th class="px-4">Tanggal</th><th class="px-4">Status</th></tr></thead>
    <tbody>${rows.map((r) => `
        <tr class="cursor-pointer border-b border-line/70 hover:bg-canvas/60 ${r.key === selected ? 'bg-mint/40' : ''}" data-key="${esc(r.key)}" tabindex="0" aria-selected="${r.key === selected}">
            <td class="px-4 py-5 font-bold">${esc(r.nama)}</td>
            <td class="px-4 text-xs text-muted">${esc(r.jenis)}</td>
            <td class="px-4 text-xs text-muted">${esc(r.tanggal)}</td>
            <td class="px-4">${badge(r.status)}</td>
        </tr>`).join('')}
    </tbody>
</table>
</div>`;
}

export async function initStatus(root) {
    const list = root.querySelector('[data-status-list]');
    const tabs = root.querySelector('[data-status-tabs]');
    const box = root.querySelector('[data-status-journey]');
    let rows = [];
    let tab = ['semua', 'laporan', 'klaim'].includes(root.dataset.tab) ? root.dataset.tab : 'semua';
    let selected = null;

    function render() {
        tabs.querySelectorAll('[data-tab]').forEach((b) => {
            b.classList.toggle('chip-active', b.dataset.tab === tab);
            b.setAttribute('aria-pressed', b.dataset.tab === tab);
        });
        const shown = rows.filter((r) => tab === 'semua' || r.tipe === tab);
        if (!shown.some((r) => r.key === selected)) selected = shown[0]?.key ?? null;

        list.innerHTML = shown.length
            ? table(shown, selected)
            : `<div class="p-4">${emptyState('Belum ada data', 'Laporan dan klaim yang kamu buat akan muncul di sini.',
                `<a href="${esc(root.dataset.createUrl)}" class="btn-primary">${icon('plus', 'h-4 w-4')} Buat laporan</a>`)}</div>`;

        const row = shown.find((r) => r.key === selected);
        box.hidden = !row;
        if (row) box.innerHTML = journey(row);
    }

    async function load() {
        loading(list);
        try {
            const [laporan, klaim] = await Promise.all([api(root.dataset.endpoint), api(root.dataset.klaimEndpoint)]);
            rows = toRows(laporan.data, klaim.data);
            list.removeAttribute('aria-busy');
            tabs.querySelector('[data-n="semua"]').textContent = `(${rows.length})`;
            tabs.querySelector('[data-n="laporan"]').textContent = `(${laporan.data.length})`;
            tabs.querySelector('[data-n="klaim"]').textContent = `(${klaim.data.length})`;
            render();
        } catch (e) {
            errorBox(list, e.message, load);
        }
    }

    tabs.addEventListener('click', (e) => {
        const b = e.target.closest('[data-tab]');
        if (!b) return;
        tab = b.dataset.tab;
        history.replaceState(null, '', tab === 'semua' ? location.pathname : `?tab=${tab}`);
        render();
    });
    const pick = (e) => {
        const tr = e.target.closest('tr[data-key]');
        if (!tr || (e.type === 'keydown' && e.key !== 'Enter')) return;
        selected = tr.dataset.key;
        render();
        box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    };
    list.addEventListener('click', pick);
    list.addEventListener('keydown', pick);

    load();
}
