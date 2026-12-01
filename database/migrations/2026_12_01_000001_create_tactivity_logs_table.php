<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tactivity_logs')) {
            Schema::create('tactivity_logs', function (Blueprint $table) {
                $table->bigIncrements('id');

                $table->integer('id_actor')->nullable();
                $table->foreign('id_actor', 'fk_tActivityLogs_tUsers1')
                    ->references('id')
                    ->on('tusers')
                    ->nullOnDelete();

                $table->string('actor_nama', 100)->default('Sistem KMS');
                $table->string('actor_role', 50)->default('Sistem');
                $table->string('modul', 30);      // faq | pengguna | unit | sistem
                $table->string('aksi', 40);       // ajukan | revisi | setujui | tolak | terbit | jadwalkan | override | hapus | buat | ubah | ubah_role | cabut_role | aktifkan | nonaktifkan | simpan | reset
                $table->string('aktivitas', 120);
                $table->string('target_type', 40)->nullable();
                $table->string('target_id', 50)->nullable();
                $table->text('detail')->nullable();
                $table->string('status_label', 60)->nullable();
                $table->string('badge_tone', 20)->default('neutral'); // terbit | validasi | selesai | revisi | danger | neutral
                $table->timestamp('created_at')->nullable()->useCurrent();

                $table->index('created_at', 'idx_actlog_created');
                $table->index(['modul', 'created_at'], 'idx_actlog_modul_created');
                $table->index(['id_actor', 'created_at'], 'idx_actlog_actor_created');
                $table->index(['aksi', 'created_at'], 'idx_actlog_aksi_created');
            });
        }

        // Backfill riwayat FAQ dari tfaq_validasi_log agar halaman Log Aktivitas langsung memiliki jejak historis
        if (Schema::hasTable('tfaq_validasi_log') && DB::table('tactivity_logs')->count() === 0) {
            DB::table('tfaq_validasi_log as vl')
                ->leftJoin('tfaqs as f', 'f.id', '=', 'vl.tFaqs_id')
                ->leftJoin('tusers as u', 'u.id', '=', 'vl.id_actor')
                ->leftJoin('troles as r', 'r.id', '=', 'u.tRoles_id')
                ->select([
                    'vl.id',
                    'vl.tFaqs_id',
                    'vl.tFaqsVersion_id',
                    'vl.tahap',
                    'vl.aksi',
                    'vl.id_actor',
                    'vl.catatan',
                    'vl.created_at',
                    'f.pertanyaan',
                    'u.nama as actor_nama',
                    'r.nama as actor_role',
                ])
                ->orderBy('vl.id')
                ->chunk(200, function ($rows) {
                    $batch = [];
                    foreach ($rows as $row) {
                        $actorRole = $row->actor_role ?: ($row->id_actor ? 'Pengguna' : 'Sistem');
                        $actorName = $row->actor_nama ?: ($row->id_actor ? 'Pengguna KMS' : 'Sistem Penjadwalan');
                        $isAdminOverride = strtolower($actorRole) === 'super admin'
                            || str_contains(strtolower((string) ($row->catatan ?? '')), 'override manager admik');

                        $aksi = $isAdminOverride ? 'override' : (string) $row->aksi;
                        $key  = $row->tahap . ':' . $row->aksi;

                        [$aktivitas, $statusLabel, $tone] = match ($key) {
                            'pengajuan:ajukan'    => ['Mengajukan FAQ', 'Menunggu Validasi', 'validasi'],
                            'pengajuan:revisi'    => ['Mengajukan Ulang Revisi FAQ', 'Menunggu Validasi', 'validasi'],
                            'unit:ajukan'         => ['Membuat & Meneruskan FAQ Unit', 'Menunggu Validasi Admik', 'validasi'],
                            'unit:setujui'        => ['Menyetujui FAQ (Tahap Unit)', 'Diteruskan ke ADMIK', 'validasi'],
                            'unit:tolak'          => ['Menolak / Meminta Revisi FAQ (Unit)', 'Ditolak', 'revisi'],
                            'admik:ajukan'        => ['Membuat FAQ (Siap Terbit)', 'Diterima', 'selesai'],
                            'admik:setujui'       => [$isAdminOverride ? 'Override Status FAQ (Manager ADMIK)' : 'Menyetujui FAQ (ADMIK)', $isAdminOverride ? 'Override · Diterima' : 'Diterima', 'selesai'],
                            'admik:tolak'         => [$isAdminOverride ? 'Override Tarik / Revisi FAQ (Manager ADMIK)' : 'Menolak / Meminta Revisi FAQ (ADMIK)', $isAdminOverride ? 'Override · Ditolak' : 'Ditolak', 'revisi'],
                            'publikasi:jadwalkan' => ['Menjadwalkan Publikasi FAQ', 'Terjadwal', 'validasi'],
                            'publikasi:terbit'    => [$isAdminOverride ? 'Override Terbit FAQ (Manager ADMIK)' : 'Menerbitkan FAQ', $isAdminOverride ? 'Override · Terbit' : 'Terbit', 'terbit'],
                            default               => ['Aktivitas FAQ', ucfirst((string) $row->aksi), 'neutral'],
                        };

                        $detail = trim(($row->tFaqsVersion_id ?: $row->tFaqs_id) . ' — ' . ($row->pertanyaan ?: 'FAQ'));
                        if (!empty($row->catatan)) {
                            $detail .= ' · ' . trim((string) $row->catatan);
                        }

                        $batch[] = [
                            'id_actor'     => $row->id_actor,
                            'actor_nama'   => mb_substr($actorName, 0, 100),
                            'actor_role'   => mb_substr($actorRole, 0, 50),
                            'modul'        => 'faq',
                            'aksi'         => mb_substr($aksi, 0, 40),
                            'aktivitas'    => mb_substr($aktivitas, 0, 120),
                            'target_type'  => 'faq',
                            'target_id'    => $row->tFaqs_id,
                            'detail'       => $detail,
                            'status_label' => $statusLabel,
                            'badge_tone'   => $tone,
                            'created_at'   => $row->created_at ?? now(),
                        ];
                    }

                    if (!empty($batch)) {
                        DB::table('tactivity_logs')->insert($batch);
                    }
                });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tactivity_logs');
    }
};
