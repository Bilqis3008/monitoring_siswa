<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ModulSiswa extends Model
{
    use HasFactory;

    public const MAX_ATTEMPTS = 3;

    protected $table = 'modul_siswa';
    protected $primaryKey = 'id_modul_siswa';

    protected $fillable = [
        'id_modul',
        'nisn',
        'id_pembimbing',
        'pdf_selesai',
        'video_selesai',
        'kuis_selesai',
        'nilai_kuis',
        'jumlah_percobaan',
        'kuis_dimulai_pada',
        'kuis_selesai_pada',
        'tgl_mulai',
        'tgl_selesai',
    ];

    protected $casts = [
        'pdf_selesai' => 'boolean',
        'video_selesai' => 'boolean',
        'kuis_selesai' => 'boolean',
        'jumlah_percobaan' => 'integer',
        'kuis_dimulai_pada' => 'datetime',
        'kuis_selesai_pada' => 'datetime',
    ];

    public function modul()
    {
        return $this->belongsTo(ModulPembelajaran::class, 'id_modul', 'id_modul');
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'nisn', 'nisn');
    }

    public function pembimbing()
    {
        return $this->belongsTo(Pembimbing::class, 'id_pembimbing', 'id_pembimbing');
    }

    public function subMateriProgress()
    {
        return $this->hasMany(ModulSubMateriSiswa::class, 'id_modul_siswa', 'id_modul_siswa');
    }

    public function kuisRiwayats()
    {
        return $this->hasMany(ModulKuisRiwayat::class, 'id_modul_siswa', 'id_modul_siswa')
            ->orderBy('percobaan_ke', 'asc');
    }

    /**
     * Sinkronisasi status modul_siswa dari progres seluruh sub materi di dalamnya.
     */
    public function syncSummaryFromSubMateri(): void
    {
        $this->load(['modul.subMateris.soals', 'subMateriProgress']);
        $subMateris = $this->modul->subMateris ?? collect();

        if ($subMateris->isEmpty()) {
            return;
        }

        $progressBySub = $this->subMateriProgress->keyBy('id_sub_materi');

        $allPdfDone = true;
        $allVideoDone = true;
        $allKuisDone = true;
        $scores = collect();
        $hasAnyQuiz = false;
        $latestQuizFinishedAt = null;
        $totalAttempts = 0;

        foreach ($subMateris as $sm) {
            $prog = $progressBySub->get($sm->id_sub_materi);
            if (!$prog || !$prog->pdf_selesai) {
                $allPdfDone = false;
            }
            if (!$prog || !$prog->video_selesai) {
                $allVideoDone = false;
            }

            $subHasQuiz = $sm->soals->count() > 0;
            if ($subHasQuiz) {
                $hasAnyQuiz = true;
                $totalAttempts += (int) ($prog->jumlah_percobaan ?? 0);
                if (!$prog || !$prog->kuis_selesai) {
                    $allKuisDone = false;
                } elseif ($prog->nilai_kuis !== null) {
                    $scores->push((float) $prog->nilai_kuis);
                    if ($prog->kuis_selesai_pada && (!$latestQuizFinishedAt || $prog->kuis_selesai_pada->gt($latestQuizFinishedAt))) {
                        $latestQuizFinishedAt = $prog->kuis_selesai_pada;
                    }
                }
            } else {
                if (!$prog || !$prog->pdf_selesai || !$prog->video_selesai) {
                    $allKuisDone = false;
                }
            }
        }

        $nilaiAkhir = null;
        if ($allKuisDone) {
            $nilaiAkhir = $hasAnyQuiz
                ? ($scores->isNotEmpty() ? round($scores->avg(), 2) : 0)
                : 100;
        }

        $this->update([
            'pdf_selesai' => $allPdfDone,
            'video_selesai' => $allVideoDone,
            'kuis_selesai' => $allKuisDone,
            'nilai_kuis' => $nilaiAkhir,
            'jumlah_percobaan' => $totalAttempts,
            'kuis_selesai_pada' => $allKuisDone ? ($latestQuizFinishedAt ?? $this->kuis_selesai_pada ?? now()) : null,
        ]);
    }

    public function getEffectiveTglMulaiAttribute(): ?string
    {
        return $this->tgl_mulai ? Carbon::parse($this->tgl_mulai)->toDateString() : null;
    }

    public function getEffectiveTglSelesaiAttribute(): ?string
    {
        return $this->tgl_selesai ? Carbon::parse($this->tgl_selesai)->toDateString() : null;
    }

    public function isBeforeStartDate(): bool
    {
        $mulai = $this->effective_tgl_mulai;
        return (bool) ($mulai && Carbon::today()->toDateString() < $mulai);
    }

    public function isPastDeadline(): bool
    {
        $selesai = $this->effective_tgl_selesai;
        return (bool) ($selesai && Carbon::today()->toDateString() > $selesai);
    }

    public function isWithinAccessWindow(): bool
    {
        return !$this->isBeforeStartDate() && !$this->isPastDeadline();
    }
}
