<footer class="mt-8 bg-navy text-white">
    <div class="container-page py-10 text-center">
        <p class="text-lg font-extrabold">Temukan barangmu. Bantu sesamamu.</p>
        <p class="mx-auto mt-2 max-w-2xl text-balance text-sm text-white/75">Dari kampus, untuk kampus. Barang kecil, berarti besar bagi pemiliknya.</p>
        <nav class="mt-6 flex flex-wrap justify-center gap-x-8 gap-y-3 text-sm font-semibold" aria-label="Tautan footer">
            <a href="{{ route('katalog') }}" class="text-white/85 hover:text-white hover:underline">Katalog</a>
            <a href="{{ route('panduan') }}" class="text-white/85 hover:text-white hover:underline">Panduan</a>
            <a href="{{ route('panduan') }}#privasi" class="text-white/85 hover:text-white hover:underline">Privasi</a>
            <a href="{{ route('panduan') }}#kontak" class="text-white/85 hover:text-white hover:underline">Hubungi Admin</a>
        </nav>
    </div>
    <p class="border-t border-white/10 px-4 py-4 text-center text-xs text-white/70">© {{ now()->year }} Campus Lost &amp; Found</p>
</footer>
