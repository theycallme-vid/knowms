<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\FaqValidasiLog;
use App\Models\FaqVersion;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ValidatorAdmikDashboardTest extends TestCase
{
    private User $superAdmin;
    private User $validatorAdmik;
    private User $validatorTeknik;
    private User $dataEntryTeknik;
    private User $dataEntryPusat;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::store('file')->forget('kms_schema_faqversion_v4');
        Cache::store('file')->forget('kms_schema_daftarpustaka_v3');
        Cache::store('file')->forget('kms_schema_ttag_unit_v1');
        Cache::store('file')->forget('kms_schema_tusers_avatar_v1');
        Cache::store('file')->forget('kms_faq_interaction_summary_all');

        $this->createSchema();
        $this->seedData();
    }

    private function createSchema(): void
    {
        $tables = [
            'tactivity_logs',
            'tfaq_validasi_log',
            'tlogmahasiswa',
            'tsession',
            'tsettings',
            'tdetail_faqs',
            'tfaqsversion',
            'tdaftarpustaka',
            'ttag',
            'tfaqs',
            'tusers',
            'troles',
            'tdirektorat',
        ];
        foreach ($tables as $tbl) {
            Schema::dropIfExists($tbl);
        }

        Schema::create('tdirektorat', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nama', 100);
            $table->boolean('is_pusat')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('troles', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nama', 50);
            $table->timestamps();
        });

        Schema::create('tusers', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('superId')->nullable();
            $table->string('nama', 100);
            $table->string('email', 100)->unique();
            $table->string('avatar', 255)->nullable();
            $table->string('password');
            $table->text('password_encrypted')->nullable();
            $table->string('npk', 30)->nullable();
            $table->integer('tRoles_id')->default(2);
            $table->integer('tDirektorat_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('tfaqs', function (Blueprint $table) {
            $table->string('id', 20)->primary();
            $table->integer('id_dataentry')->default(1);
            $table->integer('tDirektorat_id')->nullable();
            $table->integer('id_riwayat_import')->nullable();
            $table->text('pertanyaan');
            $table->timestamps();
        });

        Schema::create('ttag', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nama', 100);
            $table->integer('tDirektorat_id')->nullable();
            $table->timestamps();
        });

        Schema::create('tdetail_faqs', function (Blueprint $table) {
            $table->string('tFaqs_id', 20);
            $table->integer('tTag_id');
        });

        Schema::create('tdaftarpustaka', function (Blueprint $table) {
            $table->increments('id');
            $table->string('judul', 100)->nullable();
            $table->integer('tDirektorat_id')->nullable();
            $table->string('link', 500)->nullable();
            $table->binary('upload')->nullable();
            $table->string('jenis', 20)->default('Public');
            $table->timestamps();
        });

        Schema::create('tfaqsversion', function (Blueprint $table) {
            $table->string('id', 20)->primary();
            $table->integer('tDaftarPustakas_id')->nullable();
            $table->string('tFaqs_id', 20);
            $table->text('pertanyaan_draf')->nullable();
            $table->unsignedSmallInteger('version_number')->default(1);
            $table->integer('id_validator')->nullable();
            $table->text('jawaban');
            $table->text('jawaban_sebelumnya')->nullable();
            $table->text('tags_draf')->nullable();
            $table->string('status', 40)->default('Draf');
            $table->string('rejected_by_stage', 20)->nullable();
            $table->boolean('is_latest')->default(true);
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('tfaq_validasi_log', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('tFaqs_id', 20);
            $table->string('tFaqsVersion_id', 30);
            $table->string('tahap', 30);
            $table->string('aksi', 30);
            $table->integer('id_actor')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('tactivity_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->integer('id_actor')->nullable();
            $table->string('actor_nama', 100)->default('Sistem');
            $table->string('actor_role', 50)->default('Sistem');
            $table->string('modul', 30);
            $table->string('aksi', 40);
            $table->string('aktivitas', 120);
            $table->string('target_type', 40)->nullable();
            $table->string('target_id', 50)->nullable();
            $table->text('detail')->nullable();
            $table->string('status_label', 60)->nullable();
            $table->string('badge_tone', 20)->default('neutral');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('tsession', function (Blueprint $table) {
            $table->increments('id');
            $table->string('kode_fakultas', 100)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tlogmahasiswa', function (Blueprint $table) {
            $table->increments('id');
            $table->string('jenis_interaksi', 20)->nullable();
            $table->text('keyword')->nullable();
            $table->integer('hasil')->default(1);
            $table->dateTime('waktu_pencarian')->nullable();
            $table->integer('tSession_id')->nullable();
            $table->string('tFaqs_id', 20)->nullable();
        });

        Schema::create('tsettings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->string('value', 255);
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();
        });
    }

    private function seedData(): void
    {
        DB::table('tdirektorat')->insert([
            ['id' => 1, 'nama' => 'Direktorat Akademik', 'is_pusat' => 1, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'nama' => 'Fakultas Teknik', 'is_pusat' => 0, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'nama' => 'Fakultas Farmasi', 'is_pusat' => 0, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('troles')->insert([
            ['id' => 1, 'nama' => 'Super Admin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'nama' => 'Data Entry', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'nama' => 'Validator', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->superAdmin = User::create([
            'nama' => 'Super Admin', 'email' => 'admin@ubaya.ac.id',
            'password' => 'secret123', 'password_encrypted' => Crypt::encryptString('secret123'),
            'tRoles_id' => 1, 'tDirektorat_id' => 1, 'is_active' => true,
        ]);
        $this->validatorAdmik = User::create([
            'nama' => 'Validator Admik', 'email' => 'admik@ubaya.ac.id',
            'password' => 'secret123', 'password_encrypted' => Crypt::encryptString('secret123'),
            'tRoles_id' => 3, 'tDirektorat_id' => 1, 'is_active' => true,
        ]);
        $this->validatorTeknik = User::create([
            'nama' => 'Validator Teknik', 'email' => 'valft@ubaya.ac.id',
            'password' => 'secret123', 'password_encrypted' => Crypt::encryptString('secret123'),
            'tRoles_id' => 3, 'tDirektorat_id' => 2, 'is_active' => true,
        ]);
        $this->dataEntryTeknik = User::create([
            'nama' => 'DE Teknik', 'email' => 'deft@ubaya.ac.id',
            'password' => 'secret123', 'password_encrypted' => Crypt::encryptString('secret123'),
            'tRoles_id' => 2, 'tDirektorat_id' => 2, 'is_active' => true,
        ]);
        $this->dataEntryPusat = User::create([
            'nama' => 'DE Pusat', 'email' => 'depusat@ubaya.ac.id',
            'password' => 'secret123', 'password_encrypted' => Crypt::encryptString('secret123'),
            'tRoles_id' => 2, 'tDirektorat_id' => 1, 'is_active' => true,
        ]);
    }

    public function test_validator_admik_dashboard_isolation_and_scope_redirects(): void
    {
        $this->actingAs($this->validatorAdmik)
            ->get(route('validator.dashboard'))
            ->assertOk()
            ->assertSee('Meja redaksi, validasi tahap akhir, dan penerbitan FAQ');

        $this->actingAs($this->validatorTeknik)
            ->get(route('validator.dashboard'))
            ->assertRedirect(route('validator.unit.dashboard'));

        $this->actingAs($this->superAdmin)
            ->get(route('validator.dashboard'))
            ->assertForbidden();
    }

    public function test_validator_admik_dashboard_metrics_publish_queue_gaps_attention_units_and_logs(): void
    {
        $tag = Tag::create(['nama' => 'Akademik', 'tDirektorat_id' => 1]);

        // 1. Terbit usang (>180h)
        $fTerbit = Faq::create(['id' => 'FAQ-0001', 'id_dataentry' => $this->dataEntryPusat->id, 'tDirektorat_id' => 1, 'pertanyaan' => 'Terbit Usang Pusat']);
        $fTerbit->tags()->sync([$tag->id]);
        DB::table('tfaqsversion')->insert([
            'id' => 'FAQ-0001-V1', 'tFaqs_id' => 'FAQ-0001', 'version_number' => 1, 'jawaban' => '<p>Terbit</p>',
            'status' => 'Terbit', 'is_latest' => 1,
            'created_at' => now()->subDays(210), 'updated_at' => now()->subDays(210),
        ]);

        // 2. Menunggu Validasi Admik overdue (>3h)
        Faq::create(['id' => 'FAQ-0002', 'id_dataentry' => $this->dataEntryTeknik->id, 'tDirektorat_id' => 2, 'pertanyaan' => 'Antrean Admik Overdue']);
        DB::table('tfaqsversion')->insert([
            'id' => 'FAQ-0002-V1', 'tFaqs_id' => 'FAQ-0002', 'version_number' => 1, 'jawaban' => '<p>Wait Admik</p>',
            'status' => 'Menunggu Validasi Admik', 'is_latest' => 1,
            'created_at' => now()->subDays(4), 'updated_at' => now()->subDays(4),
        ]);

        // 3. Diterima siap terbit langsung & Diterima terjadwal masa depan
        Faq::create(['id' => 'FAQ-0003', 'id_dataentry' => $this->dataEntryPusat->id, 'tDirektorat_id' => 1, 'pertanyaan' => 'Siap Terbit Sekarang']);
        FaqVersion::create(['id' => 'FAQ-0003-V1', 'tFaqs_id' => 'FAQ-0003', 'jawaban' => '<p>Ready</p>', 'status' => 'Diterima', 'is_latest' => true]);

        $futureDt = now('Asia/Jakarta')->addDays(2);
        Faq::create(['id' => 'FAQ-0004', 'id_dataentry' => $this->dataEntryTeknik->id, 'tDirektorat_id' => 2, 'pertanyaan' => 'Terjadwal Publikasi Teknik']);
        FaqVersion::create([
            'id'        => 'FAQ-0004-V1',
            'tFaqs_id'  => 'FAQ-0004',
            'jawaban'   => '<p>Scheduled</p>',
            'status'    => 'Diterima',
            'catatan'   => FaqVersion::encodePublishSchedule($futureDt->format('Y-m-d'), $futureDt->format('H:i')),
            'is_latest' => true,
        ]);

        // 4. Menunggu Validasi Unit overdue (>3h) pada Fakultas Teknik (Fakultas Farmasi tidak punya Validator & DE)
        Faq::create(['id' => 'FAQ-0005', 'id_dataentry' => $this->dataEntryTeknik->id, 'tDirektorat_id' => 2, 'pertanyaan' => 'Macet Tahap Unit Teknik']);
        DB::table('tfaqsversion')->insert([
            'id' => 'FAQ-0005-V1', 'tFaqs_id' => 'FAQ-0005', 'version_number' => 1, 'jawaban' => '<p>Macet Unit</p>',
            'status' => 'Menunggu Validasi Unit', 'is_latest' => 1,
            'created_at' => now()->subDays(5), 'updated_at' => now()->subDays(5),
        ]);

        // 5. Log validasi: FAQ-0001 punya 2 log (hanya 1 terbaru muncul, catatan sistem disembunyikan), FAQ-0002 ditolak punya catatan
        FaqValidasiLog::record('FAQ-0001', 'FAQ-0001-V1', 'admik', 'setujui', $this->validatorAdmik->id, 'Catatan sistem internal.');
        FaqValidasiLog::record('FAQ-0001', 'FAQ-0001-V1', 'publikasi', 'terbit', $this->validatorAdmik->id, 'Diterbitkan ke Portal Mahasiswa.');
        FaqValidasiLog::record('FAQ-0002', 'FAQ-0002-V1', 'admik', 'tolak', $this->validatorAdmik->id, 'Perjelas syarat administrasi.');

        // 6. Log pencarian buntu untuk Fakultas Teknik ('16')
        $sessTeknik = DB::table('tsession')->insertGetId(['kode_fakultas' => '16', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('tlogmahasiswa')->insert([
            ['jenis_interaksi' => 'zero_result', 'keyword' => 'pendaftaran sidang teknik', 'hasil' => 0, 'waktu_pencarian' => now()->subDay(), 'tSession_id' => $sessTeknik, 'tFaqs_id' => null],
            ['jenis_interaksi' => 'view', 'keyword' => 'buka-faq', 'hasil' => 1, 'waktu_pencarian' => now()->subDay(), 'tSession_id' => $sessTeknik, 'tFaqs_id' => 'FAQ-0001'],
        ]);

        $res = $this->actingAs($this->validatorAdmik)
            ->get(route('validator.dashboard', ['gap_unit' => '16']))
            ->assertOk()
            ->assertViewHas('menungguAdmikCount', 1)
            ->assertViewHas('overdueAdmikCount', 1)
            ->assertViewHas('disetujuiCount', 2)
            ->assertViewHas('scheduledPublishCount', 1)
            ->assertViewHas('readyToPublishCount', 1)
            ->assertViewHas('terbitCount', 1)
            ->assertViewHas('staleFaqCount', 1)
            ->assertViewHas('menungguUnitCount', 1)
            ->assertViewHas('overdueUnitCount', 1)
            ->assertViewHas('selectedGapUnit', '16')
            ->assertViewHas('zeroResultCardTotal', 1)
            ->assertViewHas('zeroResultKeywords', fn ($kws) => $kws->count() === 1 && $kws->first()->keyword === 'pendaftaran sidang teknik')
            ->assertViewHas('attentionUnits', function ($units) {
                $first = $units->first();
                return $first && $first->nama === 'Fakultas Teknik' && $first->tone === 'danger'
                    && $units->contains(fn ($u) => $u->nama === 'Fakultas Farmasi' && $u->reason === 'Belum ada Validator');
            })
            ->assertViewHas('recentGlobalLogs', fn ($logs) => $logs->count() === 2 && $logs->pluck('faq_id')->unique()->count() === 2)
            ->assertSee('Perjelas syarat administrasi.')
            ->assertDontSee('Catatan sistem internal.')
            ->assertSee(route('validator.buatfaq', ['pertanyaan' => 'pendaftaran sidang teknik']), false);

        // Sidebar badge jumlah antrean ADMIK (= 1)
        $res->assertSee('>1</span>', false);

        // Filter celah pencarian ke Fakultas Farmasi ('11') -> 0 hasil
        $this->actingAs($this->validatorAdmik)
            ->get(route('validator.dashboard', ['gap_unit' => '11']))
            ->assertOk()
            ->assertViewHas('selectedGapUnit', '11')
            ->assertViewHas('zeroResultCardTotal', 0)
            ->assertViewHas('zeroResultKeywords', fn ($kws) => $kws->isEmpty());
    }
}
