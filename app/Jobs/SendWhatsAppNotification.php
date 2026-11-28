<?php

namespace App\Jobs;

use App\Services\WhatsApp\Fonnte;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use RuntimeException;

/**
 * Pengingat WA ke siswa (dipakai ReminderAbsensi & ReminderKegiatan).
 *
 * Pengiriman lewat App\Services\WhatsApp\Fonnte sehingga ikut WA_MODE
 * (log/test/live) dan nomor tidak ditulis utuh ke log.
 */
class SendWhatsAppNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [60, 300];

    protected $phone;
    protected $message;

    public function __construct($phone, $message)
    {
        $this->phone = $phone;
        $this->message = $message;
    }

    public function handle(Fonnte $fonnte): void
    {
        $hasil = $fonnte->kirim($this->phone, $this->message, 'pengingat siswa');

        // Gangguan jaringan/server Fonnte -> biarkan queue mencoba ulang.
        if ($hasil['sementara']) {
            throw new RuntimeException('Gangguan sementara saat mengirim pengingat WA: '.$hasil['keterangan']);
        }
    }
}
