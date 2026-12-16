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

class ValidatorUnitDashboardAndWorkflowTest extends TestCase
{
    private User $superAdmin;
    private User $validatorAdmik;
    private User $validatorTeknik;
    private User $validatorTeknikPeer;
    private User $dataEntryTeknik;
    private User $validatorFbe;
    private User $validatorFarmasi;
    private User $validatorKeuangan;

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
            ['id' => 3, 'nama' => 'Fakultas Bisnis & Ekonomika', 'is_pusat' => 0, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 4, 'nama' => 'Direktorat Keuangan', 'is_pusat' => 0, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 5, 'nama' => 'Fakultas Farmasi', 'is_pusat' => 0, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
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
            'nama' => 'Validator Teknik 1', 'email' => 'valft1@ubaya.ac.id',
            'password' => 'secret123', 'password_encrypted' => Crypt::encryptString('secret123'),
            'tRoles_id' => 3, 'tDirektorat_id' => 2, 'is_active' => true,
        ]);
        $this->validatorTeknikPeer = User::create([
            'nama' => 'Validator Teknik 2', 'email' => 'valft2@ubaya.ac.id',
            'password' => 'secret123', 'password_encrypted' => Crypt::encryptString('secret123'),
            'tRoles_id' => 3, 'tDirektorat_id' => 2, 'is_active' => true,
        ]);
        $this->dataEntryTeknik = User::create([
            'nama' => 'DE Teknik', 'email' => 'deft@ubaya.ac.id',
            'password' => 'secret123', 'password_encrypted' => Crypt::encryptString('secret123'),
            'tRoles_id' => 2, 'tDirektorat_id' => 2, 'is_active' => true,
        ]);
        $this->validatorFbe = User::create([
            'nama' => 'Validator FBE', 'email' => 'valfbe@ubaya.ac.id',
            'password' => 'secret123', 'password_encrypted' => Crypt::encryptString('secret123'),
            'tRoles_id' => 3, 'tDirektorat_id' => 3, 'is_active' => true,
        ]);
        $this->validatorFarmasi = User::create([
            'nama' => 'Validator Farmasi', 'email' => 'valff@ubaya.ac.id',
            'password' => 'secret123', 'password_encrypted' => Crypt::encryptString('secret123'),
            'tRoles_id' => 3, 'tDirektorat_id' => 5, 'is_active' => true,
        ]);
        $this->validatorKeuangan = User::create([
            'nama' => 'Validator Keuangan', 'email' => 'valkeu@ubaya.ac.id',
            'password' => 'secret123', 'password_encrypted' => Crypt::encryptString('secret123'),
            'tRoles_id' => 3, 'tDirektorat_id' => 4, 'is_active' => true,
        ]);
    }

    public function test_login_redirect_sends_validator_unit_to_dashboard_and_admik_to_daftar_faq(): void
    {
        $this->post(route('login.submit'), [
            'email'    => 'valft1@ubaya.ac.id',
            'password' => 'secret123',
        ])->assertRedirect(route('validator.unit.dashboard'));

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->post(route('login.submit'), [
            'email'    => 'admik@ubaya.ac.id',
            'password' => 'secret123',
        ])->assertRedirect(route('validator.daftarFAQ'));
    }

    public function test_validator_unit_dashboard_scopes_metrics_knowledge_gaps_and_logs(): void
    {
        $tag = Tag::create(['nama' => 'Akademik', 'tDirektorat_id' => 2]);

        // FAQ Unit Teknik: 1 Terbit usang (>180h), 1 Menunggu Unit overdue (>3h), 1 Menunggu Admik, 1 Ditolak, 1 Draf
        $fTerbit = Faq::create(['id' => 'FAQ-0001', 'id_dataentry' => $this->dataEntryTeknik->id, 'tDirektorat_id' => 2, 'pertanyaan' => 'Terbit Lama Teknik']);
        $fTerbit->tags()->sync([$tag->id]);
        DB::table('tfaqsversion')->insert([
            'id' => 'FAQ-0001-V1', 'tFaqs_id' => 'FAQ-0001', 'version_number' => 1, 'jawaban' => '<p>OK</p>',
            'status' => 'Terbit', 'is_latest' => 1,
            'created_at' => now()->subDays(200), 'updated_at' => now()->subDays(200),
        ]);

        $fWaitUnit = Faq::create(['id' => 'FAQ-0002', 'id_dataentry' => $this->dataEntryTeknik->id, 'tDirektorat_id' => 2, 'pertanyaan' => 'Antrean Overdue Teknik']);
        $fWaitUnit->tags()->sync([$tag->id]);
        DB::table('tfaqsversion')->insert([
            'id' => 'FAQ-0002-V1', 'tFaqs_id' => 'FAQ-0002', 'version_number' => 1, 'jawaban' => '<p>Wait</p>',
            'status' => 'Menunggu Validasi Unit', 'is_latest' => 1,
            'created_at' => now()->subDays(5), 'updated_at' => now()->subDays(5),
        ]);

        $fWaitAdmik = Faq::create(['id' => 'FAQ-0003', 'id_dataentry' => $this->dataEntryTeknik->id, 'tDirektorat_id' => 2, 'pertanyaan' => 'Menunggu Admik Teknik']);
        FaqVersion::create(['id' => 'FAQ-0003-V1', 'tFaqs_id' => 'FAQ-0003', 'jawaban' => '<p>Admik</p>', 'status' => 'Menunggu Validasi Admik', 'is_latest' => true]);

        $fRejected = Faq::create(['id' => 'FAQ-0004', 'id_dataentry' => $this->dataEntryTeknik->id, 'tDirektorat_id' => 2, 'pertanyaan' => 'Ditolak Teknik']);
        FaqVersion::create(['id' => 'FAQ-0004-V1', 'tFaqs_id' => 'FAQ-0004', 'jawaban' => '<p>Revisi</p>', 'status' => 'Ditolak', 'rejected_by_stage' => 'admik', 'is_latest' => true]);

        Faq::create(['id' => 'FAQ-0005', 'id_dataentry' => $this->dataEntryTeknik->id, 'tDirektorat_id' => 2, 'pertanyaan' => 'Draf Teknik']);
        FaqVersion::create(['id' => 'FAQ-0005-V1', 'tFaqs_id' => 'FAQ-0005', 'jawaban' => '<p>Draf</p>', 'status' => 'Draf', 'is_latest' => true]);

        // FAQ Unit lain (FBE) tidak boleh bocor ke statistik Teknik
        Faq::create(['id' => 'FAQ-0006', 'id_dataentry' => $this->validatorFbe->id, 'tDirektorat_id' => 3, 'pertanyaan' => 'Rahasia FBE']);
        FaqVersion::create(['id' => 'FAQ-0006-V1', 'tFaqs_id' => 'FAQ-0006', 'jawaban' => '<p>FBE</p>', 'status' => 'Terbit', 'is_latest' => true]);

        // Log validasi: beberapa tahap untuk FAQ-0001 (dideduplikasi menjadi 1), penolakan FAQ-0004, dan 1 log FBE
        FaqValidasiLog::record('FAQ-0001', 'FAQ-0001-V1', 'unit', 'setujui', $this->validatorAdmik->id, 'Catatan sistem unit.');
        FaqValidasiLog::record('FAQ-0001', 'FAQ-0001-V1', 'publikasi', 'terbit', $this->validatorAdmik->id, 'Diterbitkan ke Portal Mahasiswa.');
        FaqValidasiLog::record('FAQ-0004', 'FAQ-0004-V1', 'admik', 'tolak', $this->validatorAdmik->id, 'Lengkapi dasar hukum.');
        FaqValidasiLog::record('FAQ-0006', 'FAQ-0006-V1', 'publikasi', 'terbit', $this->validatorAdmik->id, 'FBE Terbit.');

        // Sesi & log mahasiswa: pencarian buntu Teknik ('16') dan FBE ('13' -> "Fakultas Bisnis & Ekonomika")
        $sessTeknik = DB::table('tsession')->insertGetId(['kode_fakultas' => '16', 'created_at' => now(), 'updated_at' => now()]);
        $sessFbe    = DB::table('tsession')->insertGetId(['kode_fakultas' => '13', 'created_at' => now(), 'updated_at' => now()]);

        DB::table('tlogmahasiswa')->insert([
            ['jenis_interaksi' => 'zero_result', 'keyword' => 'praktikum teknik mesin', 'hasil' => 0, 'waktu_pencarian' => now()->subDay(), 'tSession_id' => $sessTeknik, 'tFaqs_id' => null],
            ['jenis_interaksi' => 'zero_result', 'keyword' => 'magang fbe ubaya', 'hasil' => 0, 'waktu_pencarian' => now()->subDay(), 'tSession_id' => $sessFbe, 'tFaqs_id' => null],
            ['jenis_interaksi' => 'view', 'keyword' => 'buka-faq', 'hasil' => 1, 'waktu_pencarian' => now()->subDay(), 'tSession_id' => $sessTeknik, 'tFaqs_id' => 'FAQ-0001'],
            ['jenis_interaksi' => 'dislike', 'keyword' => 'feedback-belum', 'hasil' => 0, 'waktu_pencarian' => now()->subDay(), 'tSession_id' => $sessTeknik, 'tFaqs_id' => 'FAQ-0001'],
        ]);

        // 1. Dashboard Teknik: log terdeduplikasi (1 per FAQ), catatan non-penolakan tidak tampil, catatan penolakan tampil
        $this->actingAs($this->validatorTeknik)
            ->get(route('validator.unit.dashboard'))
            ->assertOk()
            ->assertViewHas('terbitCount', 1)
            ->assertViewHas('staleFaqCount', 1)
            ->assertViewHas('menungguUnitCount', 1)
            ->assertViewHas('overdueUnitCount', 1)
            ->assertViewHas('menungguAdmikCount', 1)
            ->assertViewHas('ditolakCount', 1)
            ->assertViewHas('draftCount', 1)
            ->assertViewHas('unitDataEntryCount', 1)
            ->assertViewHas('unitValidatorCount', 2)
            ->assertViewHas('totalViewsCount', 1)
            ->assertViewHas('totalDislikesCount', 1)
            ->assertViewHas('recentUnitLogs', fn ($logs) => $logs->count() === 2 && $logs->pluck('faq_id')->unique()->count() === 2)
            ->assertSee('Lengkapi dasar hukum.')
            ->assertDontSee('Catatan sistem unit.')
            ->assertSee('praktikum teknik mesin')
            ->assertDontSee('magang fbe ubaya')
            ->assertDontSee('Rahasia FBE');

        // Label tahap unit mengikuti unit FAQ (Fakultas Teknik), bukan unit aktor seeder (Direktorat Akademik)
        $unitLog = FaqValidasiLog::where('tFaqs_id', 'FAQ-0001')->where('tahap', 'unit')->firstOrFail();
        $this->assertStringContainsString('Fakultas Teknik', $unitLog->toTimelineArray('Fakultas Teknik')['label']);

        // 2. Dashboard FBE ("Fakultas Bisnis & Ekonomika" cocok ke kode '13')
        $this->actingAs($this->validatorFbe)
            ->get(route('validator.unit.dashboard'))
            ->assertOk()
            ->assertSee('magang fbe ubaya')
            ->assertDontSee('praktikum teknik mesin');

        // 3. Fakultas tanpa pencarian buntu (Farmasi) TIDAK boleh bocor pencarian fakultas lain
        $this->actingAs($this->validatorFarmasi)
            ->get(route('validator.unit.dashboard'))
            ->assertOk()
            ->assertViewHas('zeroResultTotal', 0)
            ->assertDontSee('praktikum teknik mesin')
            ->assertDontSee('magang fbe ubaya');

        // 4. Dashboard Non-Fakultas (Direktorat Keuangan) -> lintas kampus
        $this->actingAs($this->validatorKeuangan)
            ->get(route('validator.unit.dashboard'))
            ->assertOk()
            ->assertViewHas('isFacultyUnit', false)
            ->assertSee('Mahasiswa Lintas Kampus')
            ->assertSee('praktikum teknik mesin');

        // 5. Super Admin dapat memfilter Celah Pengetahuan Mahasiswa berdasarkan unit/fakultas
        $this->actingAs($this->superAdmin)
            ->get(route('superadmin.dashboard', ['gap_unit' => '16']))
            ->assertOk()
            ->assertViewHas('selectedGapUnit', '16')
            ->assertViewHas('zeroResultCardTotal', 1)
            ->assertViewHas('zeroResultKeywords', fn ($kws) => $kws->count() === 1 && $kws->first()->keyword === 'praktikum teknik mesin');

        $this->actingAs($this->superAdmin)
            ->get(route('superadmin.dashboard', ['gap_unit' => '11']))
            ->assertOk()
            ->assertViewHas('selectedGapUnit', '11')
            ->assertViewHas('zeroResultCardTotal', 0)
            ->assertViewHas('zeroResultKeywords', fn ($kws) => $kws->isEmpty());
    }

    public function test_validator_unit_can_revise_ditolak_and_edit_menunggu_unit_inplace_with_opsi_b_and_guards(): void
    {
        $tagLama = Tag::create(['nama' => 'Cuti', 'tDirektorat_id' => 2]);
        $tagBaru = Tag::create(['nama' => 'Beasiswa', 'tDirektorat_id' => 2]);

        // A. FAQ Ditolak ADMIK -> revisi oleh Validator Unit meng-update versi yang sama & meneruskan ke Admik
        $fDitolak = Faq::create(['id' => 'FAQ-0001', 'id_dataentry' => $this->validatorTeknik->id, 'tDirektorat_id' => 2, 'pertanyaan' => 'Pertanyaan Awal']);
        $fDitolak->tags()->sync([$tagLama->id]);
        FaqVersion::create([
            'id' => 'FAQ-0001-V1', 'tFaqs_id' => 'FAQ-0001', 'jawaban' => '<p>Lama</p>',
            'status' => 'Ditolak', 'rejected_by_stage' => 'admik', 'catatan' => 'Perbaiki kalimat.', 'is_latest' => true,
        ]);

        $this->actingAs($this->validatorTeknik)
            ->get(route('validator.unit.faq.edit', 'FAQ-0001'))
            ->assertOk()
            ->assertSee('FAQ-0001-V1')
            ->assertSee('Perbaiki kalimat.');

        $this->actingAs($this->validatorTeknik)
            ->put(route('validator.unit.faq.update', 'FAQ-0001'), [
                'pertanyaan'     => 'Pertanyaan Diperbaiki',
                'jawaban'        => '<p>Jawaban Diperbaiki</p>',
                'tags'           => 'Beasiswa',
                'version_action' => 'update_draft',
            ])
            ->assertRedirect(route('validator.unit.daftarFAQ'))
            ->assertSessionHas('success');

        $v1 = FaqVersion::findOrFail('FAQ-0001-V1');
        $this->assertSame('Menunggu Validasi Admik', $v1->status);
        $this->assertNull($v1->catatan);
        $this->assertNull($v1->rejected_by_stage);
        $this->assertSame('Pertanyaan Diperbaiki', $fDitolak->fresh()->pertanyaan);
        $this->assertDatabaseMissing('tfaqsversion', ['id' => 'FAQ-0001-V2']);

        // B. FAQ dengan V1 Terbit & V2 Menunggu Validasi Unit -> edit in-place di V2 menjaga Opsi B metadata
        $fOpsiB = Faq::create(['id' => 'FAQ-0002', 'id_dataentry' => $this->dataEntryTeknik->id, 'tDirektorat_id' => 2, 'pertanyaan' => 'Judul Live V1']);
        $fOpsiB->tags()->sync([$tagLama->id]);
        FaqVersion::create(['id' => 'FAQ-0002-V1', 'tFaqs_id' => 'FAQ-0002', 'jawaban' => '<p>Live V1</p>', 'status' => 'Terbit', 'is_latest' => false]);
        FaqVersion::create(['id' => 'FAQ-0002-V2', 'tFaqs_id' => 'FAQ-0002', 'jawaban' => '<p>Usulan DE V2</p>', 'status' => 'Menunggu Validasi Unit', 'is_latest' => true]);

        $this->actingAs($this->validatorTeknik)
            ->put(route('validator.unit.faq.update', 'FAQ-0002'), [
                'pertanyaan' => 'Judul Baru V2',
                'jawaban'    => '<p>Disunting Validator Unit</p>',
                'tags'       => 'Beasiswa',
            ])
            ->assertRedirect(route('validator.unit.daftarFAQ'))
            ->assertSessionHas('success');

        $fOpsiB->refresh();
        $v2 = FaqVersion::findOrFail('FAQ-0002-V2');
        $this->assertSame('Judul Live V1', $fOpsiB->pertanyaan);
        $this->assertSame(['Cuti'], $fOpsiB->tags()->pluck('nama')->all());
        $this->assertSame('Judul Baru V2', $v2->pertanyaan_draf);
        $this->assertSame([$tagBaru->id], $v2->tags_draf);
        $this->assertSame('Menunggu Validasi Admik', $v2->status);
        $this->assertDatabaseMissing('tfaqsversion', ['id' => 'FAQ-0002-V3']);

        // C. FAQ Terbit & Diterima tidak boleh dihapus oleh Validator Unit
        $fDiterima = Faq::create(['id' => 'FAQ-0003', 'id_dataentry' => $this->dataEntryTeknik->id, 'tDirektorat_id' => 2, 'pertanyaan' => 'Sudah Diterima']);
        $fDiterima->tags()->sync([$tagLama->id]);
        FaqVersion::create(['id' => 'FAQ-0003-V1', 'tFaqs_id' => 'FAQ-0003', 'jawaban' => '<p>Diterima</p>', 'status' => 'Diterima', 'is_latest' => true]);

        $this->actingAs($this->validatorTeknik)
            ->delete(route('validator.unit.faq.destroy', 'FAQ-0002'))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('tfaqs', ['id' => 'FAQ-0002']);

        $this->actingAs($this->validatorTeknik)
            ->delete(route('validator.unit.faq.destroy', 'FAQ-0003'))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('tfaqs', ['id' => 'FAQ-0003']);

        // D. Daftar FAQ unit mendukung sort interaksi dan Pengguna & Akses menampilkan rekan Validator secara read-only
        $this->actingAs($this->validatorTeknik)
            ->get(route('validator.unit.daftarFAQ', ['sort' => 'dislikes_desc']))
            ->assertOk()
            ->assertSee('Dislike');

        $this->actingAs($this->validatorTeknik)
            ->get(route('validator.unit.pengguna-akses'))
            ->assertOk()
            ->assertSee('Validator Teknik 2')
            ->assertSee('DE Teknik');

        $this->actingAs($this->validatorTeknik)
            ->post(route('validator.unit.pengguna.update', $this->validatorTeknikPeer->id), [
                'nama'  => 'Dibajak',
                'email' => 'valft2@ubaya.ac.id',
            ])
            ->assertForbidden();
    }
}
