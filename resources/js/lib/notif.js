/*
 * Badge jumlah notifikasi belum dibaca di navbar ([data-notif-badge]).
 * Angka awal dirender server (layouts/app.blade.php); file ini hanya memperbaruinya.
 */

const PILL = (n) => `<span class="ml-1 inline-block min-w-5 rounded-full bg-red-600 px-1.5 text-center text-xs font-bold not-italic text-white">${n > 99 ? '99+' : n}<span class="sr-only"> belum dibaca</span></span>`;

export function setNotifCount(count) {
    const n = Number(count) || 0;
    document.querySelectorAll('[data-notif-badge]').forEach((el) => {
        el.innerHTML = n > 0 ? PILL(n) : '';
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
