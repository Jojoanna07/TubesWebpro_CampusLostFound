@props(['name', 'title' => 'Klik untuk unggah foto', 'hint' => 'Opsional · JPG, PNG, atau WEBP · Maksimal 2 MB', 'maxMb' => 2])
{{-- Kotak unggah foto. Perilakunya diatur initUploads() di resources/js/lib/forms.js:
     foto yang terlalu besar / formatnya salah langsung dibatalkan (tidak ikut terkirim),
     foto yang valid tampil sebagai pratinjau dengan tombol X merah untuk menghapusnya. --}}
<div data-upload>
    <div class="relative">
        <label for="{{ $name }}" @class(['flex cursor-pointer items-center gap-4 rounded-input border border-dashed p-5 pr-16 transition',
            'border-error bg-error-soft' => $errors->has($name),
            'border-primary/50 bg-mint/40 hover:bg-mint/70' => ! $errors->has($name)]) data-upload-box>
            <span class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-input bg-white/70" data-upload-thumb>
                <x-icon name="upload" class="h-6 w-6 text-primary" />
            </span>
            <span class="min-w-0">
                <span class="block truncate text-sm font-bold text-primary" data-file-name>{{ $title }}</span>
                <span class="mt-1 block text-xs text-muted">{{ $hint }}</span>
            </span>
        </label>
        <button type="button" data-upload-clear hidden
                class="absolute top-1/2 right-4 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-error text-white shadow-sm hover:bg-error/85 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-error"
                aria-label="Hapus foto yang dipilih" title="Hapus foto">
            <x-icon name="x" class="h-5 w-5" />
        </button>
    </div>
    <input id="{{ $name }}" name="{{ $name }}" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" data-max-mb="{{ $maxMb }}">
    @error($name)<p class="field-error">{{ $message }}</p>@enderror
    <p class="field-error" data-error-for="{{ $name }}" hidden></p>
</div>
