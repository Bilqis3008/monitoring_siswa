<?php

namespace App\Services\WhatsApp;

use App\Support\NomorHp;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pengirim pesan WhatsApp lewat Fonnte, dengan MODE (config/whatsapp.php):
 * log = tidak mengirim, test = alihkan ke nomor developer, live = kirim sungguhan.
 *
 * Format request/response mengikuti https://docs.fonnte.com/api-send-message/ :
 * - POST, token di header Authorization (tanpa "Bearer")
 * - target & countryCode dikirim sebagai string
 * - respons sukses: {"status": true, "detail": "..."}; gagal: {"status": false, "reason": "..."}
 *   (contoh di dokumentasi kadang menulis "Status" dengan S besar)
 *
 * Token & nomor lengkap TIDAK pernah ditulis ke log.
 */
class Fonnte
{
    /**
     * @return array{status: 'terkirim'|'gagal'|'dilewati', keterangan: string, mode: string, sementara: bool}
     *               sementara = true jika gagal karena gangguan jaringan/server (layak dicoba ulang).
     */
    public function kirim(?string $nomorTujuan, string $pesan, string $label = 'notifikasi'): array
    {
        $mode = config('whatsapp.mode', 'log');
        $tujuan = NomorHp::normalisasi($nomorTujuan);

        if ($tujuan === null) {
            return $this->hasil('dilewati', 'Nomor tujuan kosong/tidak valid.', $mode);
        }

        if ($mode === 'log') {
            Log::info("[WA mode log] {$label} ke ".NomorHp::samarkan($tujuan).' tidak dikirim.', ['pesan' => $pesan]);

            return $this->hasil('dilewati', 'Mode log: pesan hanya dicatat, tidak dikirim.', $mode);
        }

        if ($mode === 'test') {
            $nomorUji = NomorHp::normalisasi(config('whatsapp.test_number'));
            if ($nomorUji === null) {
                return $this->hasil('gagal', 'Mode test: WA_TEST_NUMBER belum diisi/tidak valid.', $mode);
            }
            $pesan = "[UJI SiMagang – aslinya untuk {$label} ".NomorHp::samarkan($tujuan)."]\n\n".$pesan;
            $tujuan = $nomorUji;
        }

        $token = config('services.wa.key');
        if (blank($token)) {
            return $this->hasil('gagal', 'WA_API_KEY belum diisi di .env.', $mode);
        }

        try {
            $response = Http::asForm()
                ->withHeaders(['Authorization' => $token])
                ->timeout(config('whatsapp.timeout', 15))
                ->post(config('services.wa.url'), [
                    'target' => (string) $tujuan,
                    'message' => $pesan,
                    'countryCode' => (string) config('whatsapp.country_code', '62'),
                ]);
        } catch (ConnectionException $e) {
            Log::warning("[WA] Gagal terhubung ke Fonnte ({$label} ke ".NomorHp::samarkan($tujuan).'): '.$e->getMessage());

            return $this->hasil('gagal', 'Tidak dapat terhubung ke Fonnte.', $mode, sementara: true);
        }

        $json = $response->json() ?? [];
        $sukses = ($json['status'] ?? $json['Status'] ?? false) === true;

        if ($response->successful() && $sukses) {
            Log::info("[WA] {$label} terkirim ke ".NomorHp::samarkan($tujuan)." (mode {$mode}).");

            return $this->hasil('terkirim', (string) ($json['detail'] ?? 'Terkirim ke antrean Fonnte.'), $mode);
        }

        $alasan = (string) ($json['reason'] ?? $json['detail'] ?? 'HTTP '.$response->status());
        Log::warning("[WA] {$label} ke ".NomorHp::samarkan($tujuan)." gagal: {$alasan}");

        // Error server (5xx) layak dicoba ulang; penolakan Fonnte (token/kuota/nomor) tidak.
        return $this->hasil('gagal', 'Fonnte: '.$alasan, $mode, sementara: $response->serverError());
    }

    private function hasil(string $status, string $keterangan, string $mode, bool $sementara = false): array
    {
        return ['status' => $status, 'keterangan' => $keterangan, 'mode' => $mode, 'sementara' => $sementara];
    }
}
