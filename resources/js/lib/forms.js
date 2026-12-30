/*
 * Validasi form di browser (Figma "04 States & Validation"):
 * - diperiksa saat keluar dari kolom (blur) dan saat kirim
 * - pesan jelas dalam bahasa Indonesia, isian tidak hilang
 * - fokus diarahkan ke kolom pertama yang perlu diperbaiki
 * - tombol kirim dinonaktifkan + teks "Mengirim…" supaya tidak terkirim ganda
 * Server (Laravel) tetap memvalidasi ulang; ini hanya untuk umpan balik cepat.
 */

function message(el, form) {
    const v = el.value.trim();
    if (el.type === 'radio') {
        return form.querySelector(`input[name="${el.name}"]:checked`) ? '' : 'Pilih hilang atau ditemukan.';
    }
    if (el.type === 'file') {
        const file = el.files?.[0];
        const max = Number(el.dataset.maxMb || 0);
        if (file && max && file.size > max * 1024 * 1024) return `Ukuran foto melebihi ${max} MB.`;
        if (file && !/^image\/(jpeg|png|webp)$/.test(file.type)) return 'Pilih foto JPG, PNG, atau WEBP.';
        return '';
    }
    if (el.required && v === '') {
        if (el.tagName === 'SELECT') return 'Pilih salah satu.';
        return 'Kolom ini wajib diisi.';
    }
    if (v === '') return '';
    if (el.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) return 'Masukkan alamat email lengkap.';
    if (el.minLength > 0 && v.length < el.minLength) return `Gunakan minimal ${el.minLength} karakter.`;
    if (el.pattern && !new RegExp(`^(?:${el.pattern})$`).test(v)) return el.title || 'Format belum sesuai.';
    if (el.dataset.match) {
        const other = form.querySelector(`[name="${el.dataset.match}"]`);
        if (other && other.value !== el.value) return 'Kedua password belum sama.';
    }
    if (el.type === 'date' && el.max && v > el.max) return 'Tanggal tidak boleh melebihi hari ini.';
    return '';
}

function errorEl(el, form) {
    const named = form.querySelector(`[data-error-for="${el.name}"]`);
    if (named) return named;
    let p = el.parentElement.querySelector(`[data-client-error]`);
    if (!p) {
        p = document.createElement('p');
        p.className = 'field-error';
        p.dataset.clientError = '';
        p.id = `${el.id || el.name}-client-error`;
        el.insertAdjacentElement('afterend', p);
    }
    return p;
}

function show(el, form, msg) {
    const box = errorEl(el, form);
    // Pesan dari server (Blade @error) disembunyikan setelah user memperbaiki kolom.
    el.parentElement.querySelectorAll('.field-error:not([data-client-error]):not([data-error-for])')
        .forEach((p) => { if (!msg) p.hidden = true; });
    box.textContent = msg;
    box.hidden = !msg;
    if (el.type !== 'radio' && el.type !== 'file') {
        el.classList.toggle('input-error', Boolean(msg));
        el.setAttribute('aria-invalid', msg ? 'true' : 'false');
        if (msg) el.setAttribute('aria-describedby', box.id);
    }
}

export function initForms() {
    document.querySelectorAll('form[data-validate]').forEach((form) => {
        const fields = () => [...form.querySelectorAll('input:not([type=hidden]):not([readonly]), select, textarea')];

        form.addEventListener('focusout', (e) => {
            const el = e.target;
            if (!el.name || el.type === 'radio' || el.closest('[data-upload]')) return;
            show(el, form, message(el, form));
        });
        form.addEventListener('change', (e) => {
            const el = e.target;
            if (el.closest('[data-upload]')) return; // diatur initUploads()
            if (el.type === 'radio' || el.type === 'file' || el.tagName === 'SELECT') show(el, form, message(el, form));
        });

        form.addEventListener('submit', (e) => {
            let first = null;
            const seen = new Set();
            for (const el of fields()) {
                if (el.type === 'radio' && seen.has(el.name)) continue;
                if (el.closest('[data-upload]')) continue; // foto tidak valid sudah dibatalkan saat dipilih
                seen.add(el.name);
                const msg = message(el, form);
                show(el, form, msg);
                if (msg && !first) first = el;
            }
            if (first) {
                e.preventDefault();
                (first.type === 'file' ? form.querySelector(`label[for="${first.id}"]`) ?? first : first).focus?.();
                first.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }
            const btn = form.querySelector('button[data-loading-text]');
            if (btn) {
                btn.disabled = true;
                btn.textContent = btn.dataset.loadingText;
            }
        });
    });

    // Laporan: tampilkan "posisi barang" hanya untuk barang ditemukan.
    document.querySelectorAll('[data-jenis-group]').forEach((group) => {
        const extra = document.querySelector('[data-only-ditemukan]');
        group.addEventListener('change', (e) => {
            if (extra) extra.hidden = e.target.value !== 'ditemukan';
        });
    });

    initUploads();

    // Kalau server mengembalikan error, fokuskan kolom pertama yang salah.
    document.querySelector('[aria-invalid="true"]')?.focus();
}

/**
 * Kotak unggah foto (components/upload.blade.php):
 * - foto yang terlalu besar atau formatnya salah langsung DIBATALKAN (input dikosongkan),
 *   jadi tidak ikut terkirim; pesan errornya tetap tampil
 * - foto yang valid tampil sebagai pratinjau + nama file, dengan tombol X merah untuk menghapusnya
 */
const ukuran = (bytes) => (bytes < 1024 * 1024 ? `${Math.max(1, Math.round(bytes / 1024))} KB` : `${(bytes / 1024 / 1024).toFixed(1)} MB`);

function initUploads() {
    document.querySelectorAll('[data-upload]').forEach((wrap) => {
        const input = wrap.querySelector('input[type=file]');
        const name = wrap.querySelector('[data-file-name]');
        const thumb = wrap.querySelector('[data-upload-thumb]');
        const box = wrap.querySelector('[data-upload-box]');
        const clear = wrap.querySelector('[data-upload-clear]');
        const error = wrap.querySelector(`[data-error-for="${input.name}"]`);
        const original = { name: name.textContent, thumb: thumb.innerHTML };
        let previewUrl = null;

        const setError = (msg) => {
            error.textContent = msg;
            error.hidden = !msg;
            box.classList.toggle('border-error', Boolean(msg));
            box.classList.toggle('bg-error-soft', Boolean(msg));
            wrap.querySelectorAll('.field-error:not([data-error-for])').forEach((p) => { p.hidden = true; });
        };
        const reset = () => {
            input.value = '';
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = null;
            name.textContent = original.name;
            thumb.innerHTML = original.thumb;
            clear.hidden = true;
        };

        input.addEventListener('change', () => {
            const file = input.files?.[0];
            if (!file) { reset(); return; }
            const max = Number(input.dataset.maxMb || 0);
            let msg = '';
            if (!/^image\/(jpeg|png|webp)$/.test(file.type)) msg = `"${file.name}" bukan foto JPG, PNG, atau WEBP. Pilih foto lain.`;
            else if (max && file.size > max * 1024 * 1024) {
                msg = `Ukuran "${file.name}" ${ukuran(file.size)}, melebihi ${max} MB. Foto dibatalkan, pilih foto yang lebih kecil.`;
            }
            if (msg) {
                reset();
                setError(msg);
                return;
            }
            setError('');
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = URL.createObjectURL(file);
            thumb.innerHTML = `<img src="${previewUrl}" alt="" class="h-full w-full object-cover">`;
            name.textContent = `${file.name} (${ukuran(file.size)})`;
            clear.hidden = false;
        });

        clear.addEventListener('click', () => {
            reset();
            setError('');
            input.focus();
        });
    });
}

/** Navbar: tombol ☰ membuka menu di layar kecil; klik di luar / Escape menutup menu yang terbuka. */
export function initNav() {
    const nav = document.querySelector('[data-nav]');
    if (!nav) return;
    const panel = nav.querySelector('[data-nav-panel]');
    const toggle = nav.querySelector('[data-nav-toggle]');
    const menu = nav.querySelector('[data-menu]');
    const setPanel = (open) => {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', open);
        toggle.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
        if (open) menu?.removeAttribute('open');
    };
    toggle.addEventListener('click', () => setPanel(panel.hidden));
    menu?.addEventListener('toggle', () => { if (menu.open) setPanel(false); });
    document.addEventListener('click', (e) => {
        if (!nav.contains(e.target)) setPanel(false);
        if (menu && !menu.contains(e.target)) menu.removeAttribute('open');
    });
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        setPanel(false);
        menu?.removeAttribute('open');
    });
}
