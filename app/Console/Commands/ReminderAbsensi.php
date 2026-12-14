<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ReminderAbsensi extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:reminder-absensi {type}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim reminder WA untuk siswa yang belum absensi masuk/pulang';

    private const PENUTUP = "Terima kasih.\n\n_SIMAGANG - BPS Kab. Muara Enim_";

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $aturan = \App\Services\AturanAbsensi::dariConfig();
        $now = \Carbon\Carbon::now(config('absensi.timezone'));
        if (! $aturan->isHariKerja($now)) {
            $this->info('Hari ini hari libur / akhir pekan libur. Reminder dilewati.');
            return;
        }

        $type = $this->argument('type'); // 'masuk' or 'pulang'
        $today = $now->toDateString();
        
        // Cari siswa aktif
        $siswas = \App\Models\Siswa::where(function($q) {
            $q->whereNull('tgl_selesai_magang')
              ->orWhere('tgl_selesai_magang', '>=', \Carbon\Carbon::now()->toDateString());
        })->get();

        $count = 0;

        foreach ($siswas as $siswa) {
            if (!$siswa->no_hp) continue; // Skip jika tidak ada nomor HP

            $absensi = \App\Models\Absensi::where('nisn', $siswa->nisn)
                              ->whereDate('tanggal', $today)
                              ->first();

            $shouldSend = false;
            $pesan = "";
            $sapaan = "Halo *{$siswa->nama}*,\n\n";
            $tanggal = '📅 Tanggal: '.$now->format('d/m/Y')."\n";

            if ($type === 'masuk') {
                if (!$absensi) {
                    $shouldSend = true;
                    $pesan = $sapaan
                        ."Anda belum melakukan *absensi masuk* hari ini:\n"
                        .$tanggal."📝 Keterangan: Belum absen masuk\n\n"
                        ."Segera absen lewat SIMAGANG. Jika lupa, gunakan fitur Pengajuan Lupa Absensi.\n\n"
                        .self::PENUTUP;
                }
            } elseif ($type === 'pulang') {
                if ($absensi && !$absensi->jam_pulang) {
                    $shouldSend = true;
                    $pesan = $sapaan
                        ."Anda belum melakukan *absensi pulang* hari ini:\n"
                        .$tanggal."📝 Keterangan: Belum absen pulang\n\n"
                        ."Segera absen pulang lewat SIMAGANG.\n\n"
                        .self::PENUTUP;
                } elseif (!$absensi) {
                    $shouldSend = true;
                    $pesan = $sapaan
                        ."Anda belum melakukan *absensi masuk dan pulang* hari ini:\n"
                        .$tanggal."📝 Keterangan: Belum absen masuk dan pulang\n\n"
                        ."Segera lengkapi lewat SIMAGANG, atau gunakan fitur Pengajuan Lupa Absensi.\n\n"
                        .self::PENUTUP;
                }
            } elseif ($type === 'logbook') { // Added new type for logbook reminder
                $logbook = \App\Models\Logbook::where('nisn', $siswa->nisn)
                                              ->whereDate('tanggal', $today)
                                              ->first();
                if (!$logbook) {
                    $shouldSend = true;
                    $pesan = $sapaan
                        ."Anda belum mengisi *logbook kegiatan* hari ini:\n"
                        .$tanggal."📝 Keterangan: Belum diisi\n\n"
                        ."Silakan lengkapi di SIMAGANG agar pembimbing dapat menilai.\n\n"
                        .self::PENUTUP;
                }
            }

            if ($shouldSend) {
                \App\Jobs\SendWhatsAppNotification::dispatch($siswa->no_hp, $pesan);
                $count++;
            }
        }

        $this->info("Reminder $type dispatched to $count students.");
    }

    // sendWhatsApp method removed as it is now in the Job
}
