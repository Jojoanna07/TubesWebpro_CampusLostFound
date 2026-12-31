@extends('layouts.app')
@section('title', 'Pesan Masuk')
@section('content')
<x-page-title eyebrow="Pesan masuk" title="Pesan untuk admin" subtitle="Dari form Hubungi Admin. Emailmu tidak terlihat oleh pengirim." />

<div class="mb-6 flex flex-wrap justify-center gap-2">
    <a href="{{ route('admin.pesan.index') }}" @class(['chip', 'chip-active' => ! $selesai])>Perlu dibalas ({{ $jumlah['baru'] }})</a>
    <a href="{{ route('admin.pesan.index', ['tab' => 'selesai']) }}" @class(['chip', 'chip-active' => $selesai])>Selesai ({{ $jumlah['selesai'] }})</a>
</div>

<div class="mx-auto max-w-3xl space-y-4">
    @forelse ($pesan as $p)
        <article class="card">
            <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-1">
                <p class="min-w-0 break-words font-bold">{{ $p->nama }} <span class="font-normal text-muted">· {{ $p->email }}{{ $p->user_id ? '' : ' (tamu)' }}</span></p>
                <p class="text-xs text-muted">{{ $p->created_at->timezone('Asia/Jakarta')->translatedFormat('j M Y, H.i') }}</p>
            </div>
            <p class="mt-1 text-xs font-bold text-primary">{{ $p->topik }}</p>
            <p class="mt-3 text-sm break-words whitespace-pre-line">{{ $p->isi }}</p>

            @if ($p->balasan)
                <p class="mt-4 rounded-input bg-mint px-4 py-3 text-sm break-words whitespace-pre-line"><span class="font-bold text-primary">Balasan:</span> {{ $p->balasan }}</p>
            @endif
            @unless ($p->selesai_at)
                <form method="POST" action="{{ route('admin.pesan.balas', $p) }}" class="mt-4">
                    @csrf
                    <textarea name="balasan" rows="2" required maxlength="1000" class="input" aria-label="Balasan untuk {{ $p->nama }}" placeholder="{{ $p->user_id ? 'Tulis balasan (masuk ke notifikasinya)…' : 'Tulis balasan (dikirim ke emailnya)…' }}"></textarea>
                    <button class="btn-primary btn-sm mt-2">Kirim balasan</button>
                </form>
            @endunless
            <div class="mt-3 flex flex-wrap items-start gap-2">
                @unless ($p->selesai_at)
                    <form method="POST" action="{{ route('admin.pesan.selesai', $p) }}">@csrf<button class="btn-secondary btn-sm">Tandai selesai</button></form>
                @endunless
                <details>
                    <summary class="btn-secondary btn-sm cursor-pointer list-none text-error">Hapus</summary>
                    <form method="POST" action="{{ route('admin.pesan.hapus', $p) }}" class="mt-2">@csrf @method('DELETE')<button class="btn-danger btn-sm">Ya, hapus permanen</button></form>
                </details>
            </div>
        </article>
    @empty
        <p class="rounded-card border border-dashed border-line bg-white px-6 py-10 text-center text-sm text-muted">{{ $selesai ? 'Belum ada pesan yang selesai.' : 'Semua pesan sudah dibalas.' }}</p>
    @endforelse
    {{ $pesan->links() }}
</div>
@endsection
