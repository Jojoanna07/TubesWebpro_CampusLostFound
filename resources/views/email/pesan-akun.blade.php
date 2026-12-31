<!DOCTYPE html>
<html lang="id">
<body style="margin:0;padding:24px;background:#f2f6f9;font-family:Arial,sans-serif;color:#172e3f">
    <div style="max-width:480px;margin:0 auto;padding:32px;background:#fff;border-radius:16px">
        <p style="margin:0;font-size:14px;font-weight:bold;color:#08796f">Campus Lost &amp; Found</p>
        <h1 style="margin:16px 0;font-size:22px">{{ $judul }}</h1>
        <p style="font-size:15px;line-height:1.6;white-space:pre-line">Halo {{ $nama }}, {{ $isi }}</p>
        @if ($kode)
            <p style="margin:24px 0;padding:16px;background:#e1f5ef;border-radius:10px;text-align:center;font-size:30px;font-weight:bold;letter-spacing:8px">{{ $kode }}</p>
        @endif
        @if ($link)
            <p style="margin:24px 0"><a href="{{ $link }}" style="display:inline-block;padding:14px 24px;background:#08796f;border-radius:10px;color:#fff;font-weight:bold;text-decoration:none">{{ $tombol }}</a></p>
            <p style="font-size:12px;line-height:1.6;color:#506578;word-break:break-all">Tombolnya tidak bisa diklik? Salin link ini: {{ $link }}</p>
        @endif
        <p style="font-size:13px;line-height:1.6;color:#506578">{{ $catatan }}</p>
    </div>
</body>
</html>
