import { api, esc, errorBox, flash, loading } from '../lib/ui';
import { setNotifCount } from '../lib/notif';

/* Halaman Notifikasi: daftar dari GET /api/notifikasi, dirender di browser. */

const TONE = {
    sukses: 'border-green-300 bg-green-50',
    gagal: 'border-red-300 bg-red-50',
    info: 'border-neutral-200 bg-white',
};

function renderItem(n) {
    const unreadDot = n.dibaca
        ? ''
        : '<span class="mr-2 inline-block h-2 w-2 rounded-full bg-red-600" aria-hidden="true"></span><span class="sr-only">Belum dibaca: </span>';

    return `
<li>
    <a href="${esc(n.url || '#')}" data-id="${esc(n.id)}"
       class="block rounded-xl border px-4 py-3 hover:shadow-sm ${TONE[n.tone] ?? TONE.info} ${n.dibaca ? 'opacity-70' : ''}">
        <div class="flex items-start justify-between gap-3">
            <p class="font-semibold">${unreadDot}${esc(n.judul)}</p>
            <span class="shrink-0 text-xs">${esc(n.waktu)}</span>
        </div>
        <p class="mt-1 text-sm">${esc(n.pesan)}</p>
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
                : '<p class="py-8 text-center text-sm">Belum ada notifikasi.</p>';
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
