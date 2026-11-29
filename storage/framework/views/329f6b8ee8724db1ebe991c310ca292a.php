<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Sertifikat Magang - <?php echo e($user->nama); ?></title>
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
            font-size: 48px;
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
            margin-top: 10mm;
            padding-right: 55mm;
            text-align: right;
        }
        .signature-inner {
            display: inline-block;
            text-align: left;
            min-width: 220px;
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
            margin-bottom: 75px;
        }
        .sig-name {
            font-size: 20px;
            font-weight: bold;
            color: #111111;
            border-top: 1.5px solid #333333;
            padding-top: 15px;
            min-width: 200px;
        }
    </style>
</head>
<body>
    <?php
        $bgPath = public_path('images/template-sertifikat-bg.jpg');

        $tglMulaiFormatted = $user->tgl_mulai_magang 
            ? \Carbon\Carbon::parse($user->tgl_mulai_magang)->translatedFormat('d F Y') 
            : '28 Juli 2025';
        $tglSelesaiFormatted = $user->tgl_selesai_magang 
            ? \Carbon\Carbon::parse($user->tgl_selesai_magang)->translatedFormat('d F Y') 
            : '17 Oktober 2025';

        $tglTtd = $user->tgl_selesai_magang 
            ? \Carbon\Carbon::parse($user->tgl_selesai_magang)->translatedFormat('d F Y') 
            : \Carbon\Carbon::today()->translatedFormat('d F Y');

        $finalPredikat = $user->predikat_nilai ?: ($konfigurasi->predikat_nilai ?? 'A — Sangat Baik');

        $kepalaName = !empty($konfigurasi->header_4) && !str_contains($konfigurasi->header_4, 'Erwin') 
            ? $konfigurasi->header_4 
            : 'Mukti Riadi, SST., M.Si';
        $jabatanKepala = !empty($konfigurasi->header_3) && !str_contains($konfigurasi->header_3, 'Dekan') 
            ? $konfigurasi->header_3 
            : 'Kepala';
    ?>

    <div class="cert-page">
        
        <img src="<?php echo e($bgPath); ?>" class="bg-layer" alt="Background Sertifikat">
        
        
        <div class="content-layer">
            <div>
                <h1 class="main-title">SERTIFIKAT</h1>
            </div>

            <div class="given-text">Diberikan kepada</div>

            <div class="name-wrapper">
                <div class="student-name"><?php echo e(strtoupper($user->nama)); ?></div>
            </div>

            
            <?php if(!empty($finalPredikat)): ?>
                <div class="predikat-wrapper">
                    Dengan Predikat : <span class="predikat-val"><?php echo e($finalPredikat); ?></span>
                </div>
            <?php endif; ?>

            
            <div class="description-text">
                <div>Yang telah melaksanakan Magang/Job Training di Badan Pusat Statistik Kabupaten Muara Enim</div>
                <div>Pada tanggal <?php echo e($tglMulaiFormatted); ?> – <?php echo e($tglSelesaiFormatted); ?></div>
            </div>

            
            <div class="signature-wrapper">
                <div class="signature-inner">
                    <div class="sig-date">Muara Enim, <?php echo e($tglTtd); ?></div>
                    <div class="sig-role"><?php echo e($jabatanKepala); ?></div>
                    <div class="sig-name"><?php echo e($kepalaName); ?></div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
<?php /**PATH C:\laragon\www\SiswaMagang\resources\views/siswa/sertifikat.blade.php ENDPATH**/ ?>