{{-- Tempat pesan dari JavaScript (aksi tanpa reload) + pesan flash dari server --}}
<div data-flash aria-live="polite"></div>
@if (session('status'))
    <div class="mb-6 flex items-start gap-3 rounded-input border border-primary/30 bg-mint px-4 py-3 text-sm font-semibold text-primary" role="status">
        <x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0" />{{ session('status') }}
    </div>
@endif
@if (session('error'))
    <div class="mb-6 flex items-start gap-3 rounded-input border border-error/30 bg-error-soft px-4 py-3 text-sm font-semibold text-error" role="alert">
        <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />{{ session('error') }}
    </div>
@endif
