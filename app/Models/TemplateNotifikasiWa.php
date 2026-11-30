<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Format pesan WA yang sudah diubah admin (lihat App\Services\WhatsApp\FormatPesanWa). */
class TemplateNotifikasiWa extends Model
{
    protected $table = 'template_notifikasi_wa';

    protected $primaryKey = 'id_template';

    protected $fillable = ['kode', 'isi', 'diubah_oleh'];
}
