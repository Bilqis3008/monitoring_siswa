<?php

/**
 * Membuat dua berkas zip siap unggah. Jalankan di laptop, dari folder proyek:
 *
 *   php deploy/siapkan-paket.php
 *
 * Hasil di deploy/hasil/:
 *   simagangv2_app.zip    -> diekstrak ke /home/NAMA_AKUN/simagangv2_app/
 *   simagangv2_public.zip -> diekstrak ke /home/NAMA_AKUN/public_html/simagangv2/
 *
 * .env tidak pernah ikut.
 */
$akar = dirname(__DIR__);
$hasil = __DIR__.DIRECTORY_SEPARATOR.'hasil';
$kerja = $hasil.DIRECTORY_SEPARATOR.'kerja';
chdir($akar);

function gagal(string $pesan): void
{
    fwrite(STDERR, "GAGAL: $pesan\n");
    exit(1);
}

function hapus(string $folder): void
{
    if (! is_dir($folder)) {
        return;
    }
    $isi = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($isi as $satu) {
        // Berkas dari git/composer bisa berstatus hanya-baca di Windows
        @chmod($satu->getPathname(), 0777);
        $satu->isDir() ? @rmdir($satu->getPathname()) : @unlink($satu->getPathname());
    }
    @rmdir($folder);
}

function salin(string $dari, string $ke): void
{
    if (! is_dir(dirname($ke))) {
        mkdir(dirname($ke), 0755, true);
    }
    copy($dari, $ke) || gagal("tidak bisa menyalin $dari");
}

function zipkan(string $folder, string $zip): void
{
    $arsip = new ZipArchive;
    $arsip->open($zip, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true || gagal("tidak bisa membuat $zip");
    $isi = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS));
    foreach ($isi as $satu) {
        $nama = str_replace('\\', '/', substr($satu->getPathname(), strlen($folder) + 1));
        $arsip->addFile($satu->getPathname(), $nama);
    }
    $arsip->close();
    printf("  %s (%.1f MB)\n", basename($zip), filesize($zip) / 1048576);
}

class_exists('ZipArchive') || gagal('ekstensi zip PHP belum aktif');

// Berkas yang dilacak git, ditambah berkas baru di folder kode saja (supaya berkas sampah tidak ikut)
$git = fn (string $argumen) => array_filter(explode("\0", (string) shell_exec("git ls-files -z $argumen")));
$daftar = array_merge(
    $git('--cached'),
    $git('--others --exclude-standard -- app config database resources routes public')
);
$daftar || gagal('daftar berkas dari git kosong');

hapus($kerja);
$app = $kerja.DIRECTORY_SEPARATOR.'app';
$publik = $kerja.DIRECTORY_SEPARATOR.'publik';

$lewati = '#^(tests/|deploy/|public/|storage/|\.git|\.env|database\.sql$|phpunit\.xml$)#';
foreach ($daftar as $berkas) {
    // Di akar proyek hanya tiga berkas ini yang dibutuhkan server
    if (! is_file($berkas) || (! str_contains($berkas, '/') && ! in_array($berkas, ['artisan', 'composer.json', 'composer.lock'], true))) {
        continue;
    }
    if (str_starts_with($berkas, 'public/')) {
        salin($berkas, $publik.'/'.substr($berkas, 7));
    } elseif (! preg_match($lewati, $berkas)) {
        salin($berkas, $app.'/'.$berkas);
    }
}

// Folder yang harus ada dan bisa ditulis; sebagian tidak dilacak git sehingga perlu dibuat di sini
foreach (['bootstrap/cache', 'storage/app/private', 'storage/app/public', 'storage/fonts', 'storage/logs',
    'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views'] as $folder) {
    is_dir("$app/$folder") || mkdir("$app/$folder", 0755, true);
    file_put_contents("$app/$folder/.gitignore", "*\n!.gitignore\n");
}

echo "Memasang paket tanpa alat pengembangan...\n";
passthru('composer install --no-dev --optimize-autoloader --no-interaction --no-progress --working-dir='.escapeshellarg($app), $kode);
$kode === 0 && is_file($app.'/vendor/autoload.php') || gagal('composer install gagal');

// Berkas khusus server
salin('deploy/index.php', $publik.'/index.php');
salin('deploy/user.ini', $publik.'/.user.ini');
salin('deploy/storage.htaccess', $publik.'/storage/.htaccess');
salin('deploy/env.contoh', $app.'/env.contoh');

$htaccess = file_get_contents('public/.htaccess');
$htaccess = preg_replace('/^(\s*)RewriteEngine On\s*$/m', "$1RewriteEngine On\n$1RewriteBase /simagangv2/", $htaccess, 1, $jumlah);
$jumlah === 1 || gagal('baris RewriteEngine tidak ditemukan di public/.htaccess');
// .user.ini tidak boleh bisa diunduh, apa pun aturan di public_html
$htaccess .= "\n<Files \".user.ini\">\n    Require all denied\n</Files>\n";
file_put_contents($publik.'/.htaccess', $htaccess);

echo "Membuat zip...\n";
zipkan($app, $hasil.DIRECTORY_SEPARATOR.'simagangv2_app.zip');
zipkan($publik, $hasil.DIRECTORY_SEPARATOR.'simagangv2_public.zip');
hapus($kerja);

echo 'Selesai dari '.trim((string) shell_exec('git log -1 --format="%h %s"'))."\n";
