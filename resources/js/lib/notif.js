/*
 * Titik merah di lonceng notifikasi ([data-notif-badge]).
 * Angka awal dirender server (partials/header.blade.php); file ini hanya memperbaruinya.
 */

const DOT = (n) => `<span class="absolute top-1.5 right-1.5 h-2.5 w-2.5 rounded-full bg-[#e5364a] ring-2 ring-white"></span><span class="sr-only">${n} belum dibaca</span>`;

export function setNotifCount(count) {
    const n = Number(count) || 0;
    document.querySelectorAll('[data-notif-badge]').forEach((el) => {
        el.innerHTML = n > 0 ? DOT(n) : '';
    });
}

/** Segarkan badge tiap 60 detik selama tab terlihat, dan saat tab dibuka kembali. */
export function initNotifBadge() {
    const el = document.querySelector('[data-notif-badge]');
    if (!el?.dataset.endpoint) return;

    const refresh = async () => {
        if (document.hidden) return;
        try {
            // fetch biasa (bukan api()) supaya polling yang gagal tidak mengalihkan halaman.
            const res = await fetch(el.dataset.endpoint, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (res.ok) setNotifCount((await res.json()).unread_count);
        } catch {
            /* diam saja; coba lagi pada putaran berikutnya */
        }
    };

    setInterval(refresh, 60_000);
    document.addEventListener('visibilitychange', refresh);
}
