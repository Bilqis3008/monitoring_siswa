<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Sertifikat Magang - {{ $user->nama }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 0;
        }
        * {
            box-sizing: border-box;
        }
        html, body {
            margin: 0;
            padding: 0;
            width: 297mm;
            height: 210mm;
            overflow: hidden;
            font-family: 'Times New Roman', Times, serif;
            background-color: #ffffff;
        }
        .cert-page {
            position: relative;
            width: 297mm;
            height: 210mm;
            overflow: hidden;
            page-break-inside: avoid;
            page-break-after: avoid;
        }
        .bg-layer {
            position: absolute;
            top: 0;
            left: 0;
            width: 297mm;
            height: 210mm;
            z-index: 1;
        }
        .content-layer {
            position: absolute;
            top: 0;
            left: 0;
            width: 297mm;
            height: 210mm;
            z-index: 10;
            padding-top: 205px;
            text-align: center;
        }

        .main-title {
            font-size: 60px;
            font-weight: bold;
            color: #8c5e1b;
            text-transform: uppercase;
            letter-spacing: 4px;
            margin: 0;
            display: inline-block;
            border-bottom: 3px double #8c5e1b;
            padding-bottom: 3px;
            line-height: 1.1;
        }

        .given-text {
            font-size: 31px;
            font-style: italic;
            color: #222222;
            margin-top: 10px;
            margin-bottom: 10px;
        }

        .name-wrapper {
            margin-bottom: 18px;
        }

        .student-name {
            font-weight: bold;
            font-style: italic;
            color: #8c5e1b;
            text-transform: uppercase;
            display: inline-block;
            border-bottom: 2px solid #8c5e1b;
            padding-bottom: 4px;
            min-width: 460px;
            letter-spacing: 2px;
            line-height: 1.2;
        }

        .predikat-wrapper {
            font-size: 23px;
            font-weight: bold;
            color: #1a1a1a;
            margin-bottom: 12px;
        }

        .predikat-val {
            color: #8c5e1b;
            font-style: italic;
        }

        .description-text {
            font-size: 20px;
            font-style: italic;
            line-height: 1.65;
            color: #1a1a1a;
            max-width: 820px;
            margin: 0 auto;
        }

        .signature-wrapper {
            position: absolute;
            top: 565px;
            right: 62mm;
            width: 380px;
            z-index: 10;
        }
        /* Lebar tetap + rata tengah: tanggal, jabatan, nama, dan NIP berbagi satu sumbu tengah */
        .signature-inner {
            text-align: center;
        }
        .sig-date {
            font-size: 20px;
            font-style: italic;
            color: #111111;
            margin-bottom: 2px;
        }
        .sig-role {
            font-size: 20px;
            font-style: italic;
            color: #111111;
            margin-bottom: 62px;
        }
        .sig-name {
            font-size: 20px;
            font-weight: bold;
            color: #111111;
        }
        .sig-nip {
            font-size: 16px;
            color: #111111;
        }
    </style>
</head>
<body>
    <div class="cert-page">
        {{-- Latar: gambar unggahan admin, atau latar bawaan berlogo --}}
        <img src="{{ $latar }}" class="bg-layer" alt="Latar sertifikat">

        {{-- Semua tulisan diisi sistem; teksnya diatur admin di Data Master (lihat SertifikatPdf::susunIsi) --}}
        <div class="content-layer">
            @if ($judul !== '')
                <div><h1 class="main-title">{{ $judul }}</h1></div>
            @endif

            @if ($subjudul !== '')
                <div class="given-text">{{ $subjudul }}</div>
            @endif

            <div class="name-wrapper">
                <div class="student-name" style="font-size: {{ $ukuranNama }}px;">{{ $nama }}</div>
            </div>

            @if ($predikat !== '')
                <div class="predikat-wrapper">
                    Dengan Predikat : <span class="predikat-val">{{ $predikat }}</span>
                </div>
            @endif

            <div class="description-text" style="font-size: {{ $ukuranKalimat }}px;">
                @foreach ($kalimat as $baris)
                    <div>{{ $baris }}</div>
                @endforeach
            </div>
        </div>

        {{-- Tanda tangan: posisinya tetap supaya tidak terdorong kalimat yang panjang --}}
        <div class="signature-wrapper">
            <div class="signature-inner">
                <div class="sig-date">Muara Enim, {{ $tglTtd }}</div>
                <div class="sig-role">{{ $jabatan }}</div>
                <div class="sig-name">{{ $namaTtd }}</div>
                @if ($nip !== '')
                    <div class="sig-nip">{{ $nip }}</div>
                @endif
            </div>
        </div>
    </div>
</body>
</html>
