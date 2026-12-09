<?php

namespace App\Models;

use App\Contracts\HasRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Siswa extends Authenticatable implements HasRole
{
    use HasFactory, Notifiable;

    protected $table = 'siswa';
    protected $primaryKey = 'nisn';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'nisn',
        'nama',
        'email',
        'no_hp',
        'no_hp_ortu',        // nomor WA orang tua/wali (notifikasi kehadiran)
        'no_hp_pembimbing',  // nomor WA guru pembimbing sekolah (notifikasi kehadiran)
        'password',
        'kelas',
        'jurusan',
        'sekolah',
        'npsn',
        'surat_balasan',
        'perusahaan',
        'jenis_kelamin',
        'status',
        'foto_profil',
        'id_guru',
        'id_pembimbing',
        'tipe_magang',
        'nisn_ketua',
        'id_tahun_ajaran',
        'tgl_mulai_magang',
        'tgl_selesai_magang',
        'tanda_pengenal',
        'predikat_nilai',
    ];

    public function ketua()
    {
        return $this->belongsTo(Siswa::class, 'nisn_ketua', 'nisn');
    }

    public function anggotaKelompok()
    {
        return $this->hasMany(Siswa::class, 'nisn_ketua', 'nisn_ketua');
    }

    public function isLeader()
    {
        return $this->nisn === $this->nisn_ketua;
    }

    public function tahunAjaran()
    {
        return $this->belongsTo(TahunAjaran::class, 'id_tahun_ajaran', 'id_tahun_ajaran');
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class, 'id_guru', 'id_guru');
    }

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'tgl_mulai_magang' => 'date',
            'tgl_selesai_magang' => 'date',
        ];
    }

    public function getTglMulaiMagangAttribute($value)
    {
        return $value ?? ($this->tahunAjaran->tgl_mulai ?? null);
    }

    public function getTglSelesaiMagangAttribute($value)
    {
        return $value ?? ($this->tahunAjaran->tgl_selesai ?? null);
    }

    public function getStatusAttribute($value)
    {
        if ($value === 'aktif' && $this->tgl_selesai_magang && \Carbon\Carbon::now()->greaterThan($this->tgl_selesai_magang)) {
            return 'selesai';
        }
        return $value;
    }

    public function getAuthIdentifierName(): string
    {
        return 'siswa_id';
    }

    public function getAuthIdentifier(): string
    {
        return 'siswa_' . $this->getKey();
    }

    public function getRole(): string
    {
        return 'siswa';
    }

    public function absensis()
    {
        return $this->hasMany(Absensi::class, 'nisn', 'nisn');
    }

    public function logbooks()
    {
        return $this->hasMany(Logbook::class, 'nisn', 'nisn');
    }

    public const PESAN_SERTIFIKAT_BELUM = 'Sertifikat tersedia setelah Laporan Akhir Magang disetujui dan Pembimbing Lapangan mengisi Penilaian Akhir Magang beserta predikat.';

    /** Apakah Laporan Akhir Magang terbaru siswa sudah disetujui pembimbing. */
    public function laporanDisetujui(): bool
    {
        $laporan = $this->relationLoaded('laporanAkhir')
            ? $this->laporanAkhir
            : $this->laporanAkhir()->first();

        return $laporan !== null && $laporan->status === 'approved';
    }

    /** Penilaian Akhir Magang terbaru dari Pembimbing Lapangan. */
    public function penilaianAkhir(): ?Penilaian
    {
        return $this->penilaians()
            ->where('pemberi_nilai', Penilaian::PEMBIMBING)
            ->where('kategori', Penilaian::KATEGORI_AKHIR)
            ->latest('updated_at')->latest('id_penilaian')
            ->first();
    }

    /** Yang dicetak sebagai lembar penilaian: nilai akhir kalau ada, kalau belum evaluasi terbaru. */
    public function penilaianUtama(): ?Penilaian
    {
        return $this->penilaianAkhir() ?? $this->penilaians()
            ->where('pemberi_nilai', Penilaian::PEMBIMBING)
            ->latest('updated_at')->latest('id_penilaian')
            ->first();
    }

    /** Syarat unduh sertifikat, sama untuk peserta, pembimbing, dan admin. */
    public function bolehSertifikat(): bool
    {
        return $this->laporanDisetujui()
            && filled($this->predikat_nilai)
            && $this->penilaianAkhir() !== null;
    }

    /** Pesan spesifik syarat mana yang belum terpenuhi untuk sertifikat. */
    public function pesanSyaratSertifikat(): string
    {
        if (! $this->laporanDisetujui()) {
            $laporan = $this->relationLoaded('laporanAkhir')
                ? $this->laporanAkhir
                : $this->laporanAkhir()->first();

            if (! $laporan) {
                return 'Sertifikat belum tersedia karena Anda belum mengunggah Laporan Akhir Magang.';
            }
            if ($laporan->status === 'rejected') {
                return 'Sertifikat belum tersedia karena Laporan Akhir Magang masih perlu revisi.';
            }

            return 'Sertifikat belum tersedia karena Laporan Akhir Magang masih menunggu persetujuan Pembimbing Lapangan.';
        }

        return self::PESAN_SERTIFIKAT_BELUM;
    }

    public function penilaians()
    {
        return $this->hasMany(Penilaian::class, 'nisn', 'nisn');
    }

    public function laporanAkhir()
    {
        return $this->hasOne(LaporanAkhir::class, 'nisn', 'nisn')->latestOfMany('id_laporan');
    }

    public function laporanAkhirs()
    {
        return $this->hasMany(LaporanAkhir::class, 'nisn', 'nisn');
    }

    public function pembimbing()
    {
        return $this->belongsTo(Pembimbing::class, 'id_pembimbing', 'id_pembimbing');
    }

    public function modulSiswas()
    {
        return $this->hasMany(ModulSiswa::class, 'nisn', 'nisn');
    }
}
