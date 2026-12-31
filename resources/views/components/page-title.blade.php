@props(['title', 'subtitle' => null, 'eyebrow' => null])
<div class="mx-auto mb-8 max-w-3xl text-center short:mb-6">
    @if ($eyebrow)<p class="eyebrow">{{ $eyebrow }}</p>@endif
    <h1 class="page-title">{{ $title }}</h1>
    @if ($subtitle)<p class="page-sub">{{ $subtitle }}</p>@endif
    {{ $slot }}
</div>
