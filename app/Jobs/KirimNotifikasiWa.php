<?php

namespace App\Jobs;

use App\Models\NotifikasiWa;
use App\Services\WhatsApp\Fonnte;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;
use Throwable;

/**
 * Mengirim satu baris notifikasi_wa lewat Fonnte (sesuai WA_MODE) dan mencatat hasilnya.
 * Butuh worker: php artisan queue:work
 */
class KirimNotifikasiWa implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Jeda antar percobaan ulang (detik) bila Fonnte/jaringan bermasalah. */
    public array $backoff = [60, 300];

    public function __construct(public int $idNotifikasi)
    {
    }

    public function handle(Fonnte $fonnte): void
    {
        $notif = NotifikasiWa::find($this->idNotifikasi);
        if (! $notif || $notif->status === 'terkirim') {
            return;
        }

        $hasil = $fonnte->kirim($notif->nomor, $notif->pesan, $notif->penerima);

        $notif->forceFill([
            'status' => $hasil['status'],
            'keterangan' => mb_substr($hasil['keterangan'], 0, 500),
            'mode' => $hasil['mode'],
            'percobaan' => $notif->percobaan + 1,
            'diproses_pada' => now(),
        ])->save();

        // Gangguan sementara -> lempar error agar queue mencoba lagi (sesuai $tries/$backoff).
        if ($hasil['sementara']) {
            throw new RuntimeException("Gangguan sementara saat mengirim notifikasi #{$notif->getKey()}.");
        }
    }

    public function failed(?Throwable $e): void
    {
        NotifikasiWa::whereKey($this->idNotifikasi)
            ->where('status', '!=', 'terkirim')
            ->update(['status' => 'gagal', 'diproses_pada' => now()]);
    }
}
