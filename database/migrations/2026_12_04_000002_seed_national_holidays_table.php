<?php

use App\Services\NationalHolidayService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('holidays')) {
            return;
        }

        $service = new NationalHolidayService();
        foreach ([2026, 2027] as $year) {
            $service->syncYear($year, allowApi: false, overwriteExisting: false);
        }
    }

    public function down(): void
    {
        // Sengaja tidak menghapus seluruh data libur agar entri yang diedit admin tetap aman.
    }
};
