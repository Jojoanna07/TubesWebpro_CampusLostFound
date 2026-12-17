import { api, emptyState, esc, errorBox, flash, icon, loading } from '../lib/ui';
import { setNotifCount } from '../lib/notif';

/* Halaman Notifikasi: daftar dari GET /api/notifikasi, dirender di browser. */

const TONE = {
    sukses: ['bg-mint text-primary', 'check'],
    gagal: ['bg-error-soft text-error', 'x'],
    info: ['bg-canvas text-ink', 'bell'],
};

function renderItem(n) {
    const [tone, ic] = TONE[n.tone] ?? TONE.info;
    return `
<li>
    <a href="${esc(n.url || '#')}" data-id="${esc(n.id)}"
       class="flex gap-4 rounded-input border px-4 py-4 transition hover:border-primary ${n.dibaca ? 'border-line/70 bg-white' : 'border-primary/30 bg-mint/30'}">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full ${tone}">${icon(ic, 'h-5 w-5')}</span>
        <span class="min-w-0 flex-1">
            <span class="flex items-start justify-between gap-3">
                <span class="font-bold">${n.dibaca ? '' : '<span class="mr-2 inline-block h-2 w-2 rounded-full bg-[#e5364a]" aria-hidden="true"></span><span class="sr-only">Belum dibaca: </span>'}${esc(n.judul)}</span>
                <span class="shrink-0 text-xs text-muted">${esc(n.waktu)}</span>
            </span>
            <span class="mt-1 block text-sm text-muted">${esc(n.pesan)}</span>
        </span>
    </a>
</li>`;
}

export async function initNotifikasi(root) {
    const list = root.querySelector('[data-notif-list]');
    const readAll = root.querySelector('[data-baca-semua]');
    const endpoint = root.dataset.endpoint;

    async function load() {
        loading(list);
        try {
            const { data, unread_count } = await api(endpoint);
            list.removeAttribute('aria-busy');
            setNotifCount(unread_count);
            if (readAll) readAll.hidden = unread_count === 0;
            list.innerHTML = data.length
                ? `<ul class="space-y-3">${data.map(renderItem).join('')}</ul>`
                : emptyState('Belum ada notifikasi', 'Kabar tentang laporan dan klaim akan muncul di sini.');
        } catch (e) {
            errorBox(list, e.message);
        }
    }

    // Klik notifikasi: tandai dibaca dulu, baru pindah ke halaman tujuan.
    list.addEventListener('click', async (e) => {
        const link = e.target.closest('a[data-id]');
        if (!link) return;
        e.preventDefault();
        try {
            const res = await api(`${endpoint}/${link.dataset.id}/baca`, { method: 'POST' });
            setNotifCount(res.unread_count);
        } catch {
            /* tetap lanjut ke halaman tujuan */
        }
        window.location.href = link.href;
    });

    readAll?.addEventListener('click', async () => {
        try {
            await api(root.dataset.readAllUrl, { method: 'POST' });
            await load();
        } catch (e) {
            flash(e.message, false);
        }
    });

    load();
}
