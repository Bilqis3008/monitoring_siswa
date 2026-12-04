<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Holiday extends Model
{
    use HasFactory;

    protected $table = 'holidays';

    protected $fillable = [
        'date',
        'title',
        'description',
        'is_national',
    ];

    protected $casts = [
        'date' => 'date',
        'is_national' => 'boolean',
    ];

    public static function findByDate(CarbonInterface|string $date): ?self
    {
        $dateStr = $date instanceof CarbonInterface ? $date->toDateString() : $date;

        return static::whereDate('date', $dateStr)->first();
    }

    /**
     * Ambil peta hari libur dalam rentang tanggal, di-key dengan format Y-m-d.
     *
     * @return Collection<string, Holiday>
     */
    public static function mapBetween(CarbonInterface|string $start, CarbonInterface|string $end): Collection
    {
        $startStr = $start instanceof CarbonInterface ? $start->toDateString() : $start;
        $endStr = $end instanceof CarbonInterface ? $end->toDateString() : $end;

        return static::whereBetween('date', [$startStr, $endStr])
            ->orderBy('date')
            ->get()
            ->keyBy(fn (self $h) => $h->date->toDateString());
    }
}
