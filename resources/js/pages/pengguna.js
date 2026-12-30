import { api, emptyState, errorBox, esc, flash, loading } from '../lib/ui';

/*
 * Kelola Pengguna (client-side rendering):
 * - daftar akun dari GET /api/admin/pengguna, dicari dan difilter di browser
 * - "Link reset password" (POST) menampilkan link + tombol salin / WhatsApp / email
 * - "Hapus akun" (DELETE) selalu lewat langkah konfirmasi
 */

const KOLOM = 'lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_6.5rem_minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_auto]';

/** 0812… atau +62812… menjadi 62812… (format wa.me). */
function nomorWa(noHp) {
    const angka = String(noHp ?? '').replace(/\D/g, '');
    return angka.startsWith('0') ? `62${angka.slice(1)}` : angka;
}

function panelLink(u, link, berlaku) {
    const pesan = `Halo ${u.nama}, ini link untuk membuat password baru akun Campus Lost & Found kamu (berlaku ${berlaku}, sekali pakai): ${link}`;
    const wa = nomorWa(u.no_hp);
    return `
<div class="mt-4 rounded-input border border-primary/30 bg-mint p-4 text-sm">
    <p class="font-bold text-primary">Link password baru untuk ${esc(u.nama)}</p>
    <p class="mt-1 text-xs text-muted">Kirim hanya ke kontak yang terdaftar di akun ini. Berlaku ${esc(berlaku)} dan sekali pakai.</p>
    <input readonly value="${esc(link)}" aria-label="Link password baru" class="input mt-3 py-2 text-xs" data-link>
    <div class="mt-3 flex flex-wrap gap-2">
        <button type="button" class="btn-primary btn-sm" data-salin>Salin link</button>
        ${wa ? `<a href="https://wa.me/${esc(wa)}?text=${encodeURIComponent(pesan)}" target="_blank" rel="noopener" class="btn-secondary btn-sm">Kirim lewat WhatsApp</a>` : ''}
        <a href="mailto:${encodeURIComponent(u.email)}?subject=${encodeURIComponent('Password baru Campus Lost & Found')}&body=${encodeURIComponent(pesan)}" class="btn-secondary btn-sm">Kirim lewat email</a>
        <button type="button" class="btn-secondary btn-sm" data-tutup>Tutup</button>
    </div>
</div>`;
}

function panelHapus(u) {
    return `
<div class="mt-4 rounded-input border border-error/30 bg-error-soft p-4 text-sm" role="alert">
    <p class="font-bold text-error">Hapus akun ${esc(u.nama)}?</p>
    <p class="mt-1 text-xs">${esc(u.laporan)} laporan dan ${esc(u.klaim)} klaim miliknya ikut terhapus. Ini tidak bisa dibatalkan.</p>
    <div class="mt-3 flex flex-wrap gap-2">
        <button type="button" class="btn-danger btn-sm" data-hapus-ya>Ya, hapus akun</button>
        <button type="button" class="btn-secondary btn-sm" data-tutup>Batal</button>
    </div>
</div>`;
}

function panelPeran(u) {
    const jadiAdmin = u.role !== 'admin';
    return `
<div class="mt-4 rounded-input border border-warning/30 bg-warning-soft p-4 text-sm" role="alert">
    <p class="font-bold text-warning">${jadiAdmin ? `Jadikan ${esc(u.nama)} admin?` : `Kembalikan ${esc(u.nama)} jadi mahasiswa?`}</p>
    <p class="mt-1 text-xs">${jadiAdmin ? 'Admin bisa memverifikasi laporan, melihat ciri rahasia dan bukti klaim, serta mengelola semua akun.' : 'Akun ini tidak bisa lagi membuka halaman admin.'}</p>
    <div class="mt-3 flex flex-wrap gap-2">
        <button type="button" class="btn-primary btn-sm" data-peran-ya>${jadiAdmin ? 'Ya, jadikan admin' : 'Ya, jadikan mahasiswa'}</button>
        <button type="button" class="btn-secondary btn-sm" data-tutup>Batal</button>
    </div>
</div>`;
}

function baris(u, panel) {
    const label = (teks) => `<span class="text-muted lg:hidden">${teks}: </span>`;
    return `
<li class="border-t border-line/70 px-4 py-4 first:border-t-0 sm:px-6 lg:first:border-t" data-id="${esc(u.id)}">
    <div class="grid gap-x-4 gap-y-2 text-sm lg:items-center ${KOLOM}">
        <div class="flex min-w-0 items-center gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-mint font-bold text-primary" aria-hidden="true">${esc([...u.nama][0]?.toUpperCase())}</span>
            <div class="min-w-0">
                <p class="truncate font-bold">${esc(u.nama)}${u.saya ? ' <span class="font-normal text-muted">(kamu)</span>' : ''}</p>
                <p class="truncate text-xs text-muted">${esc(u.email)}</p>
                ${u.minta_reset ? '<span class="pill mt-1 bg-warning-soft text-warning">Minta reset password</span>' : ''}
            </div>
        </div>
        <p>${label('NIM')}${esc(u.nim || '-')}</p>
        <p>${label('Peran')}<span class="pill ${u.role === 'admin' ? 'bg-navy text-white' : 'bg-mint text-primary'}">${u.role === 'admin' ? 'Admin' : 'Mahasiswa'}</span></p>
        <p>${label('Aktivitas')}${esc(u.laporan)} laporan, ${esc(u.klaim)} klaim</p>
        <p>${label('Terdaftar')}${esc(u.terdaftar || '-')}</p>
        <p>${label('Login terakhir')}${u.terakhir_login ? esc(u.terakhir_login) : '<span class="text-muted">Belum tercatat</span>'}</p>
        <div class="flex flex-wrap gap-2 lg:w-44 lg:justify-end">
            <button type="button" class="btn-secondary btn-sm" data-reset aria-label="Buat link reset password untuk ${esc(u.nama)}">Reset password</button>
            ${u.saya ? '' : `<button type="button" class="btn-secondary btn-sm" data-peran aria-label="Ubah peran ${esc(u.nama)}">Ubah peran</button>
            <button type="button" class="btn-secondary btn-sm text-error" data-hapus aria-label="Hapus akun ${esc(u.nama)}">Hapus</button>`}
        </div>
    </div>
    ${panel?.jenis === 'link' ? panelLink(u, panel.link, panel.berlaku) : ''}
    ${panel?.jenis === 'peran' ? panelPeran(u) : ''}
    ${panel?.jenis === 'hapus' ? panelHapus(u) : ''}
</li>`;
}

export function initPengguna(root) {
    const list = root.querySelector('[data-pengguna-list]');
    const cari = root.querySelector('[data-pengguna-cari]');
    const filter = root.querySelector('[data-pengguna-filter]');
    let semua = [];
    let role = '';
    let terbuka = null; // { id, jenis: 'link' | 'hapus' | 'peran', link?, berlaku? }

    const cocokRole = (u, r) => !r || (r === 'reset' ? u.minta_reset : u.role === r);

    function draw() {
        ['semua', 'mahasiswa', 'admin', 'reset'].forEach((k) => {
            filter.querySelector(`[data-n="${k}"]`).textContent = `(${semua.filter((u) => cocokRole(u, k === 'semua' ? '' : k)).length})`;
        });
        const q = cari.value.trim().toLowerCase();
        // Baris yang panelnya sedang terbuka tetap tampil walau statusnya baru berubah.
        const rows = semua.filter((u) => (cocokRole(u, role) || terbuka?.id === u.id)
            && (!q || `${u.nama} ${u.email} ${u.nim ?? ''}`.toLowerCase().includes(q)));
        list.innerHTML = rows.length ? `
<div class="overflow-hidden rounded-card border border-line/70 bg-white">
    <div class="table-head hidden gap-4 px-6 py-3 lg:grid ${KOLOM}" aria-hidden="true">
        <span>Pengguna</span><span>NIM</span><span>Peran</span><span>Aktivitas</span><span>Terdaftar</span><span>Login terakhir</span><span class="w-44 text-right">Aksi</span>
    </div>
    <ul>${rows.map((u) => baris(u, terbuka?.id === u.id ? terbuka : null)).join('')}</ul>
</div>` : emptyState('Tidak ada akun yang cocok', 'Coba kata kunci atau filter lain.');
    }

    async function load() {
        try {
            semua = (await api(root.dataset.endpoint)).pengguna;
            draw();
            list.removeAttribute('aria-busy');
        } catch (e) {
            errorBox(list, e.message, load);
        }
    }

    cari.addEventListener('input', () => { terbuka = null; draw(); });
    filter.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-role]');
        if (!btn) return;
        role = btn.dataset.role;
        terbuka = null;
        filter.querySelectorAll('[data-role]').forEach((b) => {
            b.classList.toggle('chip-active', b === btn);
            b.setAttribute('aria-pressed', b === btn);
        });
        draw();
    });

    list.addEventListener('click', async (e) => {
        const btn = e.target.closest('button');
        const user = semua.find((u) => String(u.id) === btn?.closest('[data-id]')?.dataset.id);
        if (!user) return;

        if (btn.matches('[data-tutup]')) {
            terbuka = null;
            draw();
        } else if (btn.matches('[data-hapus]')) {
            terbuka = { id: user.id, jenis: 'hapus' };
            draw();
            list.querySelector('[data-hapus-ya]')?.focus();
        } else if (btn.matches('[data-peran]')) {
            terbuka = { id: user.id, jenis: 'peran' };
            draw();
            list.querySelector('[data-peran-ya]')?.focus();
        } else if (btn.matches('[data-salin]')) {
            const input = list.querySelector('[data-link]');
            input.select();
            try {
                await navigator.clipboard.writeText(input.value);
                btn.textContent = 'Tersalin';
            } catch {
                btn.textContent = 'Tekan Ctrl+C'; // clipboard diblokir browser; teks sudah terpilih
            }
        } else if (btn.matches('[data-reset], [data-hapus-ya], [data-peran-ya]')) {
            btn.disabled = true;
            try {
                if (btn.matches('[data-reset]')) {
                    const res = await api(user.reset_url, { method: 'POST' });
                    terbuka = { id: user.id, jenis: 'link', link: res.link, berlaku: res.berlaku };
                } else {
                    const res = btn.matches('[data-peran-ya]')
                        ? await api(user.peran_url, { method: 'POST', body: { role: user.role === 'admin' ? 'mahasiswa' : 'admin' } })
                        : await api(user.hapus_url, { method: 'DELETE' });
                    terbuka = null;
                    flash(res.message, true);
                }
            } catch (err) {
                terbuka = null;
                flash(err.message, false);
            }
            await load();
        }
    });

    loading(list);
    load();
}
