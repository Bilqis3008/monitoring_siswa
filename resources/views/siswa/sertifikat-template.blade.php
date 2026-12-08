<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Sertifikat</title>
    <style>
        @page { margin: 0; }
        html, body { margin: 0; padding: 0; }
        .halaman {
            position: relative;
            width: {{ $halaman[0] }}pt;
            height: {{ $halaman[1] }}pt;
            overflow: hidden;
        }
        .latar {
            position: absolute;
            top: 0;
            left: 0;
            width: {{ $halaman[0] }}pt;
            height: {{ $halaman[1] }}pt;
        }
        .teks {
            position: absolute;
            text-align: center;
            line-height: 1.15;
            color: #000000;
        }
    </style>
</head>
<body>
    <div class="halaman">
        <img src="{{ $gambar }}" class="latar" alt="">
        @foreach ($baris as $b)
            <div class="teks" style="left: {{ $b['left'] }}pt; top: {{ $b['top'] }}pt; width: {{ $b['lebar'] }}pt; font-family: '{{ $b['font'] }}', serif; font-size: {{ $b['ukuran'] }}pt; font-weight: {{ $b['tebal'] ? 'bold' : 'normal' }}; font-style: {{ $b['miring'] ? 'italic' : 'normal' }};">{{ $b['teks'] }}</div>
        @endforeach
    </div>
</body>
</html>
