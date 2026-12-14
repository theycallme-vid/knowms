<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $pusatId = 1;
        if (Schema::hasTable('tdirektorat')) {
            $pusatId = (int) (DB::table('tdirektorat')->where('is_pusat', 1)->value('id')
                ?? DB::table('tdirektorat')->orderBy('id')->value('id')
                ?? 1);
        }

        // 1. Opsi B: kolom draf pertanyaan & kata kunci pada tfaqsversion
        if (Schema::hasTable('tfaqsversion')) {
            Schema::table('tfaqsversion', function (Blueprint $table) {
                if (!Schema::hasColumn('tfaqsversion', 'pertanyaan_draf')) {
                    $table->text('pertanyaan_draf')->nullable()->after('tFaqs_id');
                }
                if (!Schema::hasColumn('tfaqsversion', 'tags_draf')) {
                    $table->text('tags_draf')->nullable()->after('jawaban_sebelumnya');
                }
            });
        }

        // 2. Kepemilikan unit pada Kata Kunci (ttag)
        if (Schema::hasTable('ttag')) {
            if (!Schema::hasColumn('ttag', 'tDirektorat_id')) {
                Schema::table('ttag', function (Blueprint $table) {
                    $table->integer('tDirektorat_id')->nullable()->after('nama');
                });
            }
            DB::table('ttag')->whereNull('tDirektorat_id')->update(['tDirektorat_id' => $pusatId]);
        }

        // 3. Kepemilikan unit & perluasan panjang link (VARCHAR 500) pada Sumber Pustaka (tdaftarpustaka)
        if (Schema::hasTable('tdaftarpustaka')) {
            if (!Schema::hasColumn('tdaftarpustaka', 'tDirektorat_id')) {
                Schema::table('tdaftarpustaka', function (Blueprint $table) {
                    $table->integer('tDirektorat_id')->nullable()->after('judul');
                });
            }
            DB::table('tdaftarpustaka')->whereNull('tDirektorat_id')->update(['tDirektorat_id' => $pusatId]);

            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                DB::statement('ALTER TABLE tdaftarpustaka MODIFY link VARCHAR(500) NULL');
            }
        }

        try {
            Cache::store('file')->forget('kms_schema_daftarpustaka_v2');
            Cache::store('file')->forever('kms_schema_daftarpustaka_v3', true);
            Cache::store('file')->forever('kms_schema_faqversion_v4', true);
            Cache::store('file')->forever('kms_schema_ttag_unit_v1', true);
        } catch (\Throwable $e) {
            // Abaikan bila cache file tidak tersedia
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tfaqsversion')) {
            Schema::table('tfaqsversion', function (Blueprint $table) {
                if (Schema::hasColumn('tfaqsversion', 'pertanyaan_draf')) {
                    $table->dropColumn('pertanyaan_draf');
                }
                if (Schema::hasColumn('tfaqsversion', 'tags_draf')) {
                    $table->dropColumn('tags_draf');
                }
            });
        }

        if (Schema::hasTable('ttag') && Schema::hasColumn('ttag', 'tDirektorat_id')) {
            Schema::table('ttag', function (Blueprint $table) {
                $table->dropColumn('tDirektorat_id');
            });
        }

        if (Schema::hasTable('tdaftarpustaka') && Schema::hasColumn('tdaftarpustaka', 'tDirektorat_id')) {
            Schema::table('tdaftarpustaka', function (Blueprint $table) {
                $table->dropColumn('tDirektorat_id');
            });
        }
    }
};
