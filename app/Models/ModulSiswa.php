<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ModulSiswa extends Model
{
    use HasFactory;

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
        'kuis_dimulai_pada',
        'kuis_selesai_pada',
        'tgl_mulai',
        'tgl_selesai',
    ];

    protected $casts = [
        'pdf_selesai' => 'boolean',
        'video_selesai' => 'boolean',
        'kuis_selesai' => 'boolean',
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
                if (!$prog || !$prog->kuis_selesai) {
                    $allKuisDone = false;
                } elseif ($prog->nilai_kuis !== null) {
                    $scores->push((float) $prog->nilai_kuis);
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
            'kuis_selesai_pada' => $allKuisDone ? ($this->kuis_selesai_pada ?? now()) : null,
        ]);
    }

    public function getEffectiveTglMulaiAttribute(): ?string
    {
        return $this->tgl_mulai;
    }

    public function getEffectiveTglSelesaiAttribute(): ?string
    {
        return $this->tgl_selesai;
    }
}
