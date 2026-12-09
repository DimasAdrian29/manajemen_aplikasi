<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('aplikasi', function (Blueprint $table) {
            $table->string('jenis_layanan', 30)->nullable()->after('status')->index();
            $table->string('platform', 30)->nullable()->after('jenis_layanan')->index();
        });

        // Sinkronkan metadata jenis_layanan & platform dari inventaris_aplikasi yang sudah ada
        if (Schema::hasTable('inventaris_aplikasi')) {
            DB::table('inventaris_aplikasi')
                ->select(['id', 'nama_aplikasi', 'instansi_id', 'jenis_layanan', 'platform'])
                ->where(function ($q) {
                    $q->whereNotNull('jenis_layanan')->orWhereNotNull('platform');
                })
                ->orderBy('id')
                ->chunk(100, function ($rows) {
                    foreach ($rows as $row) {
                        DB::table('aplikasi')
                            ->where('nama_aplikasi', $row->nama_aplikasi)
                            ->when(
                                $row->instansi_id !== null,
                                fn ($q) => $q->where('instansi_id', $row->instansi_id)
                            )
                            ->update([
                                'jenis_layanan' => $row->jenis_layanan,
                                'platform' => $row->platform,
                            ]);
                    }
                });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('aplikasi', function (Blueprint $table) {
            $table->dropIndex(['jenis_layanan']);
            $table->dropIndex(['platform']);
            $table->dropColumn(['jenis_layanan', 'platform']);
        });
    }
};
