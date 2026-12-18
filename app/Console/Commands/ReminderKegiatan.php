<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ReminderKegiatan extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:reminder-kegiatan';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim reminder WA untuk siswa yang belum mengisi Logbook/Kegiatan harian';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $aturan = \App\Services\AturanAbsensi::dariConfig();
        $now = \Carbon\Carbon::now(config('absensi.timezone'));
        if (! $aturan->isHariKerja($now)) {
            $this->info('Hari ini hari libur / akhir pekan libur. Reminder kegiatan dilewati.');
            return;
        }

        $today = $now->toDateString();
        
        // Cari siswa aktif
        $siswas = \App\Models\Siswa::where(function($q) {
            $q->whereNull('tgl_selesai_magang')
              ->orWhere('tgl_selesai_magang', '>=', \Carbon\Carbon::now()->toDateString());
        })->get();

        $count = 0;

        foreach ($siswas as $siswa) {
            if (!$siswa->no_hp) continue;

            $logbook = \App\Models\Logbook::where('nisn', $siswa->nisn)
                              ->whereDate('tanggal', $today)
                              ->first();

            if (!$logbook) {
                $pesan = "Halo *{$siswa->nama}*,\n\n"
                    ."Anda belum mengisi *logbook kegiatan* hari ini:\n"
                    .'📅 Tanggal: '.$now->format('d/m/Y')."\n"
                    ."📝 Keterangan: Belum diisi\n\n"
                    ."Silakan lengkapi di SIMAGANG agar pembimbing dapat menilai.\n\n"
                    ."Terima kasih.\n\n_SIMAGANG - BPS Kab. Muara Enim_";

                \App\Jobs\SendWhatsAppNotification::dispatch($siswa->no_hp, $pesan);
                $count++;
            }
        }

        $this->info("Reminder Kegiatan dispatched to $count students.");
    }
}
