@props(['dark' => false])
<a href="{{ route('katalog') }}" class="inline-flex items-center gap-3 rounded-input focus-visible:outline-2 focus-visible:outline-primary">
    <span @class(['flex h-10 w-10 items-center justify-center rounded-input', 'bg-primary text-white' => $dark, 'bg-mint text-primary' => ! $dark])>
        <x-icon name="search" class="h-5 w-5" />
    </span>
    <span class="leading-tight">
        <span @class(['block text-lg font-extrabold', 'text-white' => $dark, 'text-ink' => ! $dark])>Campus</span>
        <span @class(['block text-[10px] font-bold uppercase tracking-wide', 'text-white/80' => $dark, 'text-muted' => ! $dark])>Lost &amp; Found</span>
    </span>
</a>
