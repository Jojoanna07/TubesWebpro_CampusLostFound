<footer class="bg-navy text-white">
    <div class="container-page flex flex-col items-center gap-x-8 gap-y-3 py-5 text-center lg:flex-row lg:justify-between lg:text-left short:py-3.5">
        <div>
            <p class="font-extrabold">Temukan barangmu. Bantu sesamamu.</p>
            <p class="mt-0.5 text-xs text-white/70">© {{ now()->year }} Campus Lost &amp; Found</p>
        </div>
        <nav class="flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm font-semibold" aria-label="Tautan footer">
            <a href="{{ route('privasi') }}" class="text-white/85 hover:text-white hover:underline">Privasi</a>
            @if (auth()->user()?->isAdmin())
                <a href="{{ route('admin.pesan.index') }}" class="text-white/85 hover:text-white hover:underline">Pesan Masuk</a>
            @else
                <a href="{{ route('hubungi') }}" class="text-white/85 hover:text-white hover:underline">Hubungi Admin</a>
            @endif
        </nav>
    </div>
</footer>
