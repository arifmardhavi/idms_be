<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rkap_ohs', function (Blueprint $table) {
            $table->year('tahun')->nullable()->after('judul')->index();
        });

        DB::table('rkap_ohs')->whereNull('tahun')->update([
            'tahun' => DB::raw('YEAR(created_at)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('rkap_ohs', function (Blueprint $table) {
            $table->dropIndex(['tahun']);
            $table->dropColumn('tahun');
        });
    }
};
