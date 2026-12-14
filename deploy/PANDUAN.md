# Memasang SiMagang v2 di subfolder `/simagangv2`

Server: cPanel, PHP web 8.3, MariaDB 11.4. Web lama di `public_html` **tidak boleh diubah**.

```text
/home/NAMA_AKUN/
├── simagangv2_app/          aplikasi dan .env (tidak bisa dibuka lewat web)
└── public_html/
    ├── (web lama, jangan disentuh)
    └── simagangv2/          isi public/, termasuk .htaccess, .user.ini, storage/
```

## Aturan
- Database dan user database **sendiri**, bukan milik web lama.
- Jangan ubah `.htaccess` di `public_html` dan pengaturan di Select PHP Version.
- Jangan pernah `migrate:fresh`, `migrate:refresh`, `db:wipe`, atau `db:seed` di server.
- Jangan mengirim isi `.env`, kata sandi, atau token lewat chat.

## 1. Di laptop: buat paket
```text
php deploy/siapkan-paket.php
```
Hasil di `deploy/hasil/`: `simagangv2_app.zip` dan `simagangv2_public.zip`.

## 2. Di cPanel: database
**MySQL Databases** → buat database baru, user baru, lalu **Add User To Database** dengan ALL PRIVILEGES. Catat nama lengkapnya (berawalan `NAMA_AKUN_`).

## 3. Unggah dan ekstrak (File Manager)
1. Di `/home/NAMA_AKUN/` buat folder `simagangv2_app`, unggah `simagangv2_app.zip` ke dalamnya, **Extract**.
2. Di `public_html/simagangv2/` unggah `simagangv2_public.zip`, **Extract**.
3. Aktifkan **Settings → Show Hidden Files**, pastikan ada `.htaccess` dan `.user.ini`.
4. Hapus kedua zip.

## 4. Berkas `.env`
Di `simagangv2_app`, salin `env.contoh` menjadi `.env`, lalu isi `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`. Biarkan `WA_MODE=log` selama uji coba.

## 5. Terminal cPanel
Pakai PHP milik cPanel (`ea-php83`). Yang di `/opt/alt/php83` kekurangan ekstensi di Terminal. Pastikan dulu ada:
```text
/opt/cpanel/ea-php83/root/usr/bin/php -v
```
Lalu, satu per satu:
```text
cd /home/NAMA_AKUN/simagangv2_app
/opt/cpanel/ea-php83/root/usr/bin/php artisan key:generate --force
/opt/cpanel/ea-php83/root/usr/bin/php artisan migrate --force
/opt/cpanel/ea-php83/root/usr/bin/php artisan app:buat-admin
```
`key:generate` cukup **sekali**. Kata sandi admin bisa saja terlihat saat diketik; pastikan tidak ada yang melihat layar.

## 6. Cron Jobs
Server ini melarang `proc_open`, jadi **jangan pasang `schedule:run`** (akan error). Tiap tugas dipanggil langsung. Tambahkan empat baris:

| Tugas | Jadwal (WIB) | Perintah setelah `.../bin/php artisan` |
|---|---|---|
| Kirim antrean WA | `* * * * *` | `queue:work --stop-when-empty --max-time=50` |
| Pengingat absen masuk | `0 7 * * *` | `app:reminder-absensi masuk` |
| Pengingat kegiatan | `0 15 * * *` | `app:reminder-kegiatan` |
| Pengingat absen pulang | `0 16 * * *` | `app:reminder-absensi pulang` |

Contoh lengkap (baris lain sama, hanya bagian setelah `artisan` yang diganti):
```text
cd /home/NAMA_AKUN/simagangv2_app && /opt/cpanel/ea-php83/root/usr/bin/php artisan queue:work --stop-when-empty --max-time=50 >> /dev/null 2>&1
```
Pengingat melewati hari libur sendiri. Dengan `WA_MODE=live` pesannya benar-benar terkirim ke peserta.

## 7. Uji
- [ ] `/simagangv2/` terbuka dengan tampilan lengkap
- [ ] Login admin, pindah halaman, logout; tidak ada error 419
- [ ] Unggah gambar banner modul, lalu tampil
- [ ] Unggah PDF di atas 2 MB (membuktikan `.user.ini` berlaku; tunggu 5 menit setelah memasang)
- [ ] Cetak satu PDF (rekap atau sertifikat)
- [ ] Kamera dan GPS untuk absen di PC kantor
- [ ] `/simagangv2/.env` dan `/simagangv2/.user.ini` tidak bisa dibuka
- [ ] **Web lama**: login dan satu kali absen masih normal

## Memperbarui aplikasi
Buat paket baru, unggah dan ekstrak menimpa yang lama (`.env` dan berkas unggahan tidak ikut tertimpa), lalu:
```text
cd /home/NAMA_AKUN/simagangv2_app
/opt/cpanel/ea-php83/root/usr/bin/php artisan migrate --force
/opt/cpanel/ea-php83/root/usr/bin/php artisan view:clear
```

## Kalau ada masalah
| Gejala | Periksa |
|---|---|
| Error 500 | `simagangv2_app/storage/logs/`, isi `.env`, `APP_KEY` |
| Halaman depan bisa, lainnya 404 | `.htaccess` di `public_html/simagangv2` (`RewriteBase /simagangv2/`) |
| Tampilan polos tanpa CSS | `APP_URL` harus `https://.../simagangv2` |
| Gambar unggahan tidak tampil | `PUBLIC_DISK_ROOT` |
| Unggah gagal di atas 2 MB | `.user.ini` |

Mundur: ganti nama folder `public_html/simagangv2`. Web lama tidak bergantung padanya.

## Batasan yang diketahui
- Hanya bisa diakses dari jaringan internal BPS.
- Berkas unggahan (termasuk laporan dan bukti izin) bisa dibuka siapa pun di jaringan itu yang mengetahui alamat lengkapnya. Nama berkasnya acak.
