<?php

namespace Tests\Feature;

use App\Models\DaftarPustaka;
use App\Models\Faq;
use App\Models\FaqVersion;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WorkflowAndAuditFixesTest extends TestCase
{
    private User $superAdmin;
    private User $validatorAdmik;
    private User $validatorUnit;
    private User $dataEntryUnit;
    private User $dataEntryPusat;
    private User $inactiveUnitDe;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::store('file')->forget('kms_schema_faqversion_v4');
        Cache::store('file')->forget('kms_schema_daftarpustaka_v3');
        Cache::store('file')->forget('kms_schema_ttag_unit_v1');
        Cache::store('file')->forget('kms_schema_tusers_avatar_v1');
        Cache::store('file')->forget('kms_faq_interaction_summary_all');

        $this->createFullSchema();
        $this->seedUsersAndUnits();
    }

    private function createFullSchema(): void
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

    private function seedUsersAndUnits(): void
    {
        DB::table('tdirektorat')->insert([
            ['id' => 1, 'nama' => 'Direktorat Akademik', 'is_pusat' => 1, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'nama' => 'Fakultas Teknik', 'is_pusat' => 0, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'nama' => 'Unit Nonaktif', 'is_pusat' => 0, 'is_active' => 0, 'created_at' => now(), 'updated_at' => now()],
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
            'nama' => 'Validator Admik', 'email' => 'valadmik@ubaya.ac.id',
            'password' => 'secret123', 'password_encrypted' => Crypt::encryptString('secret123'),
            'tRoles_id' => 3, 'tDirektorat_id' => 1, 'is_active' => true,
        ]);
        $this->validatorUnit = User::create([
            'nama' => 'Validator Teknik', 'email' => 'valft@ubaya.ac.id',
            'password' => 'secret123', 'password_encrypted' => Crypt::encryptString('secret123'),
            'tRoles_id' => 3, 'tDirektorat_id' => 2, 'is_active' => true,
        ]);
        $this->dataEntryUnit = User::create([
            'nama' => 'Data Entry Teknik', 'email' => 'deft@ubaya.ac.id',
            'password' => 'secret123', 'password_encrypted' => Crypt::encryptString('secret123'),
            'tRoles_id' => 2, 'tDirektorat_id' => 2, 'is_active' => true,
        ]);
        $this->dataEntryPusat = User::create([
            'nama' => 'Data Entry Pusat', 'email' => 'depusat@ubaya.ac.id',
            'password' => 'secret123', 'password_encrypted' => Crypt::encryptString('secret123'),
            'tRoles_id' => 2, 'tDirektorat_id' => 1, 'is_active' => true,
        ]);
        $this->inactiveUnitDe = User::create([
            'nama' => 'DE Unit Mati', 'email' => 'demati@ubaya.ac.id',
            'password' => 'secret123', 'password_encrypted' => Crypt::encryptString('secret123'),
            'tRoles_id' => 2, 'tDirektorat_id' => 3, 'is_active' => true,
        ]);
    }

    public function test_superadmin_dashboard_loads_and_counts_faq_with_terbit_v1_and_draf_v2(): void
    {
        Faq::create(['id' => 'FAQ-0001', 'id_dataentry' => $this->dataEntryUnit->id, 'tDirektorat_id' => 2, 'pertanyaan' => 'Pertanyaan live V1']);
        FaqVersion::create([
            'id' => 'FAQ-0001-V1', 'tFaqs_id' => 'FAQ-0001', 'jawaban' => '<p>Jawaban V1</p>', 'status' => 'Terbit', 'is_latest' => false,
        ]);
        FaqVersion::create([
            'id' => 'FAQ-0001-V2', 'tFaqs_id' => 'FAQ-0001', 'jawaban' => '<p>Draf V2</p>', 'status' => 'Draf', 'is_latest' => true,
        ]);

        $this->actingAs($this->superAdmin)
            ->get(route('superadmin.dashboard'))
            ->assertOk()
            ->assertViewHas('terbitCount', 1);
    }

    public function test_password_visibility_restricted_to_superadmin_and_password_update_syncs_encrypted(): void
    {
        $target = $this->dataEntryUnit;

        $this->actingAs($this->superAdmin);
        $this->assertSame('secret123', $target->fresh()->getViewablePassword());

        foreach ([$this->validatorAdmik, $this->validatorUnit, $this->dataEntryPusat] as $nonAdmin) {
            $this->actingAs($nonAdmin);
            $this->assertSame('', $target->fresh()->getViewablePassword());
        }

        $this->actingAs($target)
            ->post(route('dataentry.pengaturanAkun.password'), [
                'current_password'      => 'secret123',
                'password'              => 'newpass999',
                'password_confirmation' => 'newpass999',
            ])
            ->assertRedirect(route('dataentry.pengaturanAkun', ['tab' => 'keamanan']));

        $this->actingAs($this->superAdmin);
        $this->assertSame('newpass999', $target->fresh()->getViewablePassword());
    }

    public function test_faq_version_sanitizes_xss_payloads_while_preserving_editor_tags(): void
    {
        Faq::create(['id' => 'FAQ-0001', 'id_dataentry' => $this->dataEntryPusat->id, 'tDirektorat_id' => 1, 'pertanyaan' => 'Uji XSS']);
        $ver = FaqVersion::create([
            'id'       => 'FAQ-0001-V1',
            'tFaqs_id' => 'FAQ-0001',
            'jawaban'  => '<p style="color:red" onclick="alert(9)">Halo <b>Dunia</b></p><script>alert(1)</script><img src=x onerror="alert(2)"><iframe src="https://evil.test"></iframe><ul><li>Satu</li></ul>',
            'status'   => 'Draf',
        ]);

        $this->assertStringContainsString('<p>Halo <b>Dunia</b></p>', $ver->jawaban);
        $this->assertStringContainsString('<ul><li>Satu</li></ul>', $ver->jawaban);
        $this->assertStringNotContainsString('<script', $ver->jawaban);
        $this->assertStringNotContainsString('onerror', $ver->jawaban);
        $this->assertStringNotContainsString('onclick', $ver->jawaban);
        $this->assertStringNotContainsString('<iframe', $ver->jawaban);
    }

    public function test_opsi_b_draft_metadata_holds_question_and_tags_until_v2_terbit(): void
    {
        $tagLama = Tag::create(['nama' => 'Akademik', 'tDirektorat_id' => 2]);
        $tagBaru = Tag::create(['nama' => 'Beasiswa', 'tDirektorat_id' => 2]);

        $faq = Faq::create(['id' => 'FAQ-0001', 'id_dataentry' => $this->dataEntryUnit->id, 'tDirektorat_id' => 2, 'pertanyaan' => 'Pertanyaan Lama']);
        $faq->tags()->sync([$tagLama->id]);
        FaqVersion::create([
            'id' => 'FAQ-0001-V1', 'tFaqs_id' => 'FAQ-0001', 'jawaban' => '<p>Jawaban V1</p>', 'status' => 'Terbit', 'is_latest' => true,
        ]);

        // Data Entry ajukan revisi V2 dengan pertanyaan & kata kunci baru
        $this->actingAs($this->dataEntryUnit)
            ->put(route('dataentry.faq.update', 'FAQ-0001'), [
                'pertanyaan' => 'Pertanyaan Revisi V2',
                'jawaban'    => '<p>Jawaban Revisi V2</p>',
                'tags'       => 'Beasiswa',
                'status'     => 'submitted',
            ])
            ->assertRedirect(route('dataentry.daftarFAQ'));

        $faq->refresh();
        $v2 = FaqVersion::findOrFail('FAQ-0001-V2');

        $this->assertSame('Pertanyaan Lama', $faq->pertanyaan);
        $this->assertSame(['Akademik'], $faq->tags()->pluck('nama')->all());
        $this->assertSame('Pertanyaan Revisi V2', $v2->pertanyaan_draf);
        $this->assertSame([$tagBaru->id], $v2->tags_draf);
        $this->assertSame('Menunggu Validasi Unit', $v2->status);

        // Validator Unit -> Validator Admik (status Diterima, live masih Pertanyaan Lama)
        $this->actingAs($this->validatorUnit)
            ->post(route('validator.unit.validasiFAQ.approve', 'FAQ-0001'))
            ->assertRedirect();
        $this->actingAs($this->validatorAdmik)
            ->post(route('validator.validasiFAQ.approve', 'FAQ-0001'))
            ->assertRedirect();

        $this->assertSame('Pertanyaan Lama', $faq->fresh()->pertanyaan);
        $this->assertSame('Diterima', $v2->fresh()->status);

        // Terbitkan V2 -> Opsi B mempromosikan pertanyaan_draf & tags_draf lalu membersihkan kolom draf
        $this->actingAs($this->validatorAdmik)
            ->post(route('validator.validasiFAQ.publish'), [
                'faq_ids'      => ['FAQ-0001'],
                'publish_mode' => 'now',
            ])
            ->assertRedirect(route('validator.validasiFAQ'));

        $faq->refresh();
        $v2->refresh();

        $this->assertSame('Terbit', $v2->status);
        $this->assertSame('Pertanyaan Revisi V2', $faq->pertanyaan);
        $this->assertSame(['Beasiswa'], $faq->tags()->pluck('nama')->all());
        $this->assertNull($v2->pertanyaan_draf);
        $this->assertNull($v2->tags_draf);
    }

    public function test_data_entry_destroy_on_faq_with_terbit_and_draf_v2_deletes_only_draf_version(): void
    {
        $faq = Faq::create(['id' => 'FAQ-0001', 'id_dataentry' => $this->dataEntryUnit->id, 'tDirektorat_id' => 2, 'pertanyaan' => 'Pertanyaan Hidup']);
        FaqVersion::create(['id' => 'FAQ-0001-V1', 'tFaqs_id' => 'FAQ-0001', 'jawaban' => '<p>Live</p>', 'status' => 'Terbit', 'is_latest' => false]);
        FaqVersion::create(['id' => 'FAQ-0001-V2', 'tFaqs_id' => 'FAQ-0001', 'pertanyaan_draf' => 'Revisi Draf', 'jawaban' => '<p>Draf V2</p>', 'status' => 'Draf', 'is_latest' => true]);

        $this->actingAs($this->dataEntryUnit)
            ->delete(route('dataentry.faq.destroy', 'FAQ-0001'))
            ->assertRedirect(route('dataentry.daftarFAQ'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('tfaqs', ['id' => 'FAQ-0001']);
        $this->assertDatabaseHas('tfaqsversion', ['id' => 'FAQ-0001-V1', 'status' => 'Terbit', 'is_latest' => 1]);
        $this->assertDatabaseMissing('tfaqsversion', ['id' => 'FAQ-0001-V2']);
    }

    public function test_data_entry_submit_single_faq_rejects_already_terbit_or_waiting_validation(): void
    {
        $tag = Tag::create(['nama' => 'KRS', 'tDirektorat_id' => 2]);

        $faqTerbit = Faq::create(['id' => 'FAQ-0001', 'id_dataentry' => $this->dataEntryUnit->id, 'tDirektorat_id' => 2, 'pertanyaan' => 'Sudah Terbit']);
        $faqTerbit->tags()->sync([$tag->id]);
        FaqVersion::create(['id' => 'FAQ-0001-V1', 'tFaqs_id' => 'FAQ-0001', 'jawaban' => '<p>OK</p>', 'status' => 'Terbit', 'is_latest' => true]);

        $faqWait = Faq::create(['id' => 'FAQ-0002', 'id_dataentry' => $this->dataEntryUnit->id, 'tDirektorat_id' => 2, 'pertanyaan' => 'Sedang Menunggu']);
        $faqWait->tags()->sync([$tag->id]);
        FaqVersion::create(['id' => 'FAQ-0002-V1', 'tFaqs_id' => 'FAQ-0002', 'jawaban' => '<p>Wait</p>', 'status' => 'Menunggu Validasi Unit', 'is_latest' => true]);

        $this->actingAs($this->dataEntryUnit)
            ->postJson(route('dataentry.pengajuan.submit', 'FAQ-0001'))
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->actingAs($this->dataEntryUnit)
            ->postJson(route('dataentry.pengajuan.submit', 'FAQ-0002'))
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->assertSame('Terbit', FaqVersion::find('FAQ-0001-V1')->status);
        $this->assertSame('Menunggu Validasi Unit', FaqVersion::find('FAQ-0002-V1')->status);
    }

    public function test_validator_unit_locks_admik_stage_keeps_own_destroy_and_update_status_demotes_old_terbit(): void
    {
        $tag = Tag::create(['nama' => 'Cuti', 'tDirektorat_id' => 2]);

        // 1. Validator Unit tidak boleh mengubah FAQ yang sudah Menunggu Validasi Admik
        $faqAdmik = Faq::create(['id' => 'FAQ-0001', 'id_dataentry' => $this->dataEntryUnit->id, 'tDirektorat_id' => 2, 'pertanyaan' => 'Terkunci Admik']);
        $faqAdmik->tags()->sync([$tag->id]);
        FaqVersion::create(['id' => 'FAQ-0001-V1', 'tFaqs_id' => 'FAQ-0001', 'jawaban' => '<p>Lama</p>', 'status' => 'Menunggu Validasi Admik', 'is_latest' => true]);

        $this->actingAs($this->validatorUnit)
            ->put(route('validator.unit.faq.update', 'FAQ-0001'), [
                'pertanyaan' => 'Coba Bypass',
                'jawaban'    => '<p>Bypass</p>',
                'tags'       => 'Cuti',
            ])
            ->assertRedirect(route('validator.unit.daftarFAQ'))
            ->assertSessionHas('error');

        $this->assertSame('Terkunci Admik', $faqAdmik->fresh()->pertanyaan);

        // 2. Validator Unit ditolak 403 untuk unit lain, terlindungi pada Menunggu Validasi Admik, namun boleh hapus Ditolak unit sendiri
        $faqPusat = Faq::create(['id' => 'FAQ-0002', 'id_dataentry' => $this->dataEntryPusat->id, 'tDirektorat_id' => 1, 'pertanyaan' => 'Milik Pusat']);
        $faqPusat->tags()->sync([$tag->id]);
        FaqVersion::create(['id' => 'FAQ-0002-V1', 'tFaqs_id' => 'FAQ-0002', 'jawaban' => '<p>Pusat</p>', 'status' => 'Draf', 'is_latest' => true]);

        $this->actingAs($this->validatorUnit)
            ->delete(route('validator.unit.faq.destroy', 'FAQ-0002'))
            ->assertForbidden();

        $this->actingAs($this->validatorUnit)
            ->delete(route('validator.unit.faq.destroy', 'FAQ-0001'))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('tfaqs', ['id' => 'FAQ-0001']);

        $faqUnitRejected = Faq::create(['id' => 'FAQ-0004', 'id_dataentry' => $this->dataEntryUnit->id, 'tDirektorat_id' => 2, 'pertanyaan' => 'Ditolak Unit Sendiri']);
        $faqUnitRejected->tags()->sync([$tag->id]);
        FaqVersion::create(['id' => 'FAQ-0004-V1', 'tFaqs_id' => 'FAQ-0004', 'jawaban' => '<p>Ditolak</p>', 'status' => 'Ditolak', 'is_latest' => true]);

        $this->actingAs($this->validatorUnit)
            ->delete(route('validator.unit.faq.destroy', 'FAQ-0004'))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('tfaqs', ['id' => 'FAQ-0004']);

        // 3. Validator Admik diblokir melompati Draf -> Terbit lewat updateStatus
        $this->actingAs($this->validatorAdmik)
            ->post(route('validator.faq.updateStatus', 'FAQ-0002'), ['status' => 'Terbit'])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame('Draf', FaqVersion::find('FAQ-0002-V1')->status);

        // 4. Penarikan FAQ (V1 & V2 sama-sama Terbit -> V2 Ditolak harus menurunkan V1 ke Diterima)
        $faqMulti = Faq::create(['id' => 'FAQ-0003', 'id_dataentry' => $this->dataEntryPusat->id, 'tDirektorat_id' => 1, 'pertanyaan' => 'Multi Versi']);
        $faqMulti->tags()->sync([$tag->id]);
        FaqVersion::create(['id' => 'FAQ-0003-V1', 'tFaqs_id' => 'FAQ-0003', 'jawaban' => '<p>V1</p>', 'status' => 'Terbit', 'is_latest' => false]);
        FaqVersion::create(['id' => 'FAQ-0003-V2', 'tFaqs_id' => 'FAQ-0003', 'jawaban' => '<p>V2</p>', 'status' => 'Terbit', 'is_latest' => true]);

        $this->actingAs($this->validatorAdmik)
            ->post(route('validator.faq.updateStatus', 'FAQ-0003'), [
                'status'  => 'Ditolak',
                'catatan' => 'Kebijakan dicabut sementara.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('Ditolak', FaqVersion::find('FAQ-0003-V2')->status);
        $this->assertSame('Diterima', FaqVersion::find('FAQ-0003-V1')->status);
    }

    public function test_per_unit_tag_and_pustaka_ownership_and_long_link_storage(): void
    {
        $tagUnit1 = Tag::create(['nama' => 'Tag Pusat', 'tDirektorat_id' => 1]);
        $tagUnit2 = Tag::create(['nama' => 'Tag Teknik', 'tDirektorat_id' => 2]);
        $dpUnit1  = DaftarPustaka::create(['judul' => 'Doc Pusat', 'link' => 'https://pusat.ac.id/1', 'tDirektorat_id' => 1]);

        // Unit 2 tidak boleh edit/hapus milik Unit 1 (403)
        $this->actingAs($this->dataEntryUnit)
            ->post(route('dataentry.katakunci.update', $tagUnit1->id), ['nama' => 'Dibajak'])
            ->assertForbidden();
        $this->actingAs($this->dataEntryUnit)
            ->delete(route('dataentry.katakunci.destroy', $tagUnit1->id))
            ->assertForbidden();
        $this->actingAs($this->dataEntryUnit)
            ->delete(route('dataentry.sumberpustaka.destroy', $dpUnit1->id))
            ->assertForbidden();

        // Tag milik Unit 2 dipakai FAQ Unit 1 -> Data Entry Unit 2 ditolak ubah (redirect error)
        $faqUnit1 = Faq::create(['id' => 'FAQ-0001', 'id_dataentry' => $this->dataEntryPusat->id, 'tDirektorat_id' => 1, 'pertanyaan' => 'FAQ Pusat']);
        $faqUnit1->tags()->sync([$tagUnit2->id]);

        $this->actingAs($this->dataEntryUnit)
            ->post(route('dataentry.katakunci.update', $tagUnit2->id), ['nama' => 'Ubah Sepihak'])
            ->assertRedirect(route('dataentry.katakunci'))
            ->assertSessionHas('error');

        // Link > 60 karakter (150 karakter) tersimpan utuh melalui sumberpustaka.store
        $longUrl = 'https://akademik.ubaya.ac.id/dokumen/' . str_repeat('panduan-krs-', 9) . 'end';
        $this->assertGreaterThan(130, strlen($longUrl));

        $this->actingAs($this->dataEntryUnit)
            ->post(route('dataentry.sumberpustaka.store'), [
                'judul'       => 'Pedoman Panjang',
                'source_kind' => 'link',
                'link'        => $longUrl,
            ])
            ->assertRedirect(route('dataentry.sumberpustaka'))
            ->assertSessionHas('success');

        $savedDp = DaftarPustaka::where('judul', 'Pedoman Panjang')->first();
        $this->assertNotNull($savedDp);
        $this->assertSame($longUrl, $savedDp->link);
        $this->assertSame(2, (int) $savedDp->tDirektorat_id);

        // Validator Admik boleh ubah milik unit manapun
        $this->actingAs($this->validatorAdmik)
            ->post(route('validator.katakunci.update', $tagUnit2->id), ['nama' => 'Tag Teknik Resmi'])
            ->assertRedirect(route('validator.katakunci'))
            ->assertSessionHas('success');
        $this->assertSame('Tag Teknik Resmi', $tagUnit2->fresh()->nama);
    }

    public function test_inactive_unit_blocks_login_and_authenticated_route_access(): void
    {
        $this->post(route('login.submit'), [
            'email'    => 'demati@ubaya.ac.id',
            'password' => 'secret123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($this->inactiveUnitDe)
            ->get(route('dataentry.daftarFAQ'))
            ->assertForbidden();
        $this->assertGuest();

        // Super Admin di unit manapun tetap bisa masuk ke rute admin
        $this->superAdmin->update(['tDirektorat_id' => 3]);
        $this->actingAs($this->superAdmin->fresh())
            ->get(route('superadmin.dashboard'))
            ->assertOk();
    }

    public function test_portal_mahasiswa_redirect_riwayat_visibility_and_log_access_published_check(): void
    {
        // Akses langsung /mahasiswa tanpa NRP -> redirect ke /portal
        $this->get(route('mahasiswa.faq'))->assertRedirect(route('portal'));

        // Mode guest mengunjungi /mahasiswa -> redirect ke /portal
        $this->get(route('guest.faq'))->assertOk();
        $this->get(route('mahasiswa.faq'))->assertRedirect(route('portal'));

        // Dengan ?nrp=... valid -> simpan sesi & redirect ke /mahasiswa lalu 200 OK
        $this->get('/mahasiswa?nrp=160423001')->assertRedirect(route('mahasiswa.faq'));
        $this->get(route('mahasiswa.faq'))->assertOk();

        // Riwayat FAQ Draf -> 404; Riwayat FAQ Terbit + V2 Diterima -> 200 hanya menampilkan V1 Terbit
        $faqDraft = Faq::create(['id' => 'FAQ-0001', 'id_dataentry' => $this->dataEntryPusat->id, 'tDirektorat_id' => 1, 'pertanyaan' => 'Belum Terbit']);
        FaqVersion::create(['id' => 'FAQ-0001-V1', 'tFaqs_id' => 'FAQ-0001', 'jawaban' => '<p>Draf</p>', 'status' => 'Draf', 'is_latest' => true]);

        $this->get(route('mahasiswa.faq.riwayat', 'FAQ-0001'))->assertNotFound();

        $faqPub = Faq::create(['id' => 'FAQ-0002', 'id_dataentry' => $this->dataEntryPusat->id, 'tDirektorat_id' => 1, 'pertanyaan' => 'Sudah Terbit']);
        FaqVersion::create(['id' => 'FAQ-0002-V1', 'tFaqs_id' => 'FAQ-0002', 'jawaban' => '<p>Konten V1 Live</p>', 'status' => 'Terbit', 'is_latest' => false]);
        FaqVersion::create(['id' => 'FAQ-0002-V2', 'tFaqs_id' => 'FAQ-0002', 'jawaban' => '<p>Rahasia V2 Diterima</p>', 'status' => 'Diterima', 'is_latest' => true]);

        $this->get(route('mahasiswa.faq.riwayat', 'FAQ-0002'))
            ->assertOk()
            ->assertSee('Konten V1 Live')
            ->assertDontSee('Rahasia V2 Diterima');

        // logFaqAccess mengabaikan ID FAQ non-Terbit ketika tabel tfaqsversion tersedia
        $this->postJson(route('faq.log-access'), [
            'items' => [
                ['faq_id' => 'FAQ-0001', 'jenis_interaksi' => 'view', 'keyword' => 'draf', 'hasil' => 1],
                ['faq_id' => 'FAQ-0002', 'jenis_interaksi' => 'view', 'keyword' => 'terbit', 'hasil' => 1],
            ],
        ])->assertOk();

        $this->assertDatabaseMissing('tlogmahasiswa', ['tFaqs_id' => 'FAQ-0001']);
        $this->assertDatabaseHas('tlogmahasiswa', ['tFaqs_id' => 'FAQ-0002', 'jenis_interaksi' => 'view']);
    }

    public function test_avatar_upload_blocks_php_filename_and_forces_safe_server_extension(): void
    {
        $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

        // 1. Nama berkas berbahaya (.php) ditolak validasi dan tidak pernah tersimpan
        $tmpPhp = tempnam(sys_get_temp_dir(), 'ava_');
        file_put_contents($tmpPhp, $pngBinary . '<?php echo "owned"; ?>');
        $phpNamedUpload = new UploadedFile($tmpPhp, 'shell.php', 'image/png', null, true);

        $this->actingAs($this->dataEntryUnit)
            ->from(route('dataentry.pengaturanAkun'))
            ->post(route('dataentry.pengaturanAkun.avatar'), ['avatar' => $phpNamedUpload])
            ->assertRedirect(route('dataentry.pengaturanAkun'))
            ->assertSessionHasErrorsIn('avatar', ['avatar']);
        $this->assertNull($this->dataEntryUnit->fresh()->avatar);

        // 2. Gambar valid dengan ekstensi klien yang salah/berbeda (mis. klaim .jpg padahal isi PNG) tetap disimpan memakai ekstensi deteksi server (.png) + terlindungi .htaccess
        $tmpPng = tempnam(sys_get_temp_dir(), 'ava_');
        file_put_contents($tmpPng, $pngBinary);
        $validUpload = new UploadedFile($tmpPng, 'foto.jpg', 'image/png', null, true);

        $this->actingAs($this->dataEntryUnit)
            ->post(route('dataentry.pengaturanAkun.avatar'), ['avatar' => $validUpload])
            ->assertRedirect(route('dataentry.pengaturanAkun'));

        $storedPath = $this->dataEntryUnit->fresh()->avatar;
        $this->assertNotEmpty($storedPath);
        $this->assertStringEndsWith('.png', $storedPath);
        $this->assertFileExists(public_path('uploads/avatars/.htaccess'));

        // Bersihkan file avatar pengujian dan .htaccess agar workspace tetap bersih
        @unlink(public_path($storedPath));
        @unlink(public_path('uploads/avatars/.htaccess'));
        @rmdir(public_path('uploads/avatars'));
        @rmdir(public_path('uploads'));
    }

    public function test_plain_text_jawaban_does_not_double_encode_nbsp_across_status_transitions(): void
    {
        Faq::create(['id' => 'FAQ-0010', 'id_dataentry' => $this->dataEntryPusat->id, 'tDirektorat_id' => 1, 'pertanyaan' => 'Jadwal Semester']);
        $ver = FaqVersion::create([
            'id'       => 'FAQ-0010-V1',
            'tFaqs_id' => 'FAQ-0010',
            'jawaban'  => 'Sesuai standar kemendikbud &amp; aturan kampus&nbsp;',
            'status'   => 'Menunggu Validasi Admik',
        ]);

        // Simulasikan transisi status 2x (Diterima -> Terbit) tanpa mengubah jawaban
        $ver->update(['status' => 'Diterima', 'id_validator' => $this->validatorAdmik->id]);
        $ver->update(['status' => 'Terbit', 'id_validator' => $this->validatorAdmik->id]);

        $fresh = $ver->fresh();
        $this->assertSame('Sesuai standar kemendikbud &amp; aturan kampus', $fresh->jawaban);
        $this->assertStringNotContainsString('&amp;amp;', $fresh->jawaban);
        $this->assertStringNotContainsString('nbsp;', $fresh->jawaban);
    }

    public function test_superadmin_is_monitoring_only_and_cannot_override_or_reject_faq(): void
    {
        Faq::create(['id' => 'FAQ-0011', 'id_dataentry' => $this->dataEntryPusat->id, 'tDirektorat_id' => 1, 'pertanyaan' => 'Sudah Tayang']);
        $ver = FaqVersion::create(['id' => 'FAQ-0011-V1', 'tFaqs_id' => 'FAQ-0011', 'jawaban' => '<p>Resmi</p>', 'status' => 'Terbit', 'is_latest' => true]);

        $this->assertFalse(\Illuminate\Support\Facades\Route::has('superadmin.faq.updateStatus'));

        $this->actingAs($this->superAdmin)
            ->post(route('validator.faq.updateStatus', 'FAQ-0011'), [
                'status'  => 'Ditolak',
                'catatan' => 'Coba override super admin',
            ])
            ->assertForbidden();

        $this->assertSame('Terbit', $ver->fresh()->status);
    }

    public function test_unit_and_user_creation_respects_is_active_false_when_unchecked(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('superadmin.kelolaUnit.store'), [
                'nama'      => 'Unit Uji Nonaktif',
                'is_active' => '0',
            ])
            ->assertRedirect();

        $unitA = \App\Models\Direktorat::where('nama', 'Unit Uji Nonaktif')->firstOrFail();
        $this->assertFalse((bool) $unitA->is_active);

        $this->actingAs($this->superAdmin)
            ->post(route('superadmin.kelolaUnit.store'), [
                'nama' => 'Unit Tanpa Key Aktif',
            ])
            ->assertRedirect();

        $unitB = \App\Models\Direktorat::where('nama', 'Unit Tanpa Key Aktif')->firstOrFail();
        $this->assertFalse((bool) $unitB->is_active);

        $this->actingAs($this->superAdmin)
            ->post(route('superadmin.pengguna.store'), [
                'nama'           => 'Staf Nonaktif',
                'email'          => 'stafnonaktif@ubaya.ac.id',
                'password'       => 'Sandi1234',
                'tRoles_id'      => 2,
                'tDirektorat_id' => 1,
                'is_active'      => '0',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('tusers', ['email' => 'stafnonaktif@ubaya.ac.id', 'is_active' => 0]);

        // Super Admin tidak menyimpan password_encrypted dan password lemah tanpa angka ditolak
        $this->actingAs($this->superAdmin)
            ->post(route('superadmin.pengguna.store'), [
                'nama'           => 'Admin Kedua',
                'email'          => 'admin2@ubaya.ac.id',
                'password'       => 'AdminKms99',
                'tRoles_id'      => 1,
                'tDirektorat_id' => 1,
                'is_active'      => '1',
            ])
            ->assertRedirect();

        $admin2 = User::where('email', 'admin2@ubaya.ac.id')->firstOrFail();
        $this->assertNull($admin2->password_encrypted);
        $this->actingAs($this->superAdmin);
        $this->assertSame('', $admin2->getViewablePassword());
    }

    public function test_dataentry_pengajuan_loads_and_daftar_faq_terbit_filter_keeps_faq_with_draf_v2(): void
    {
        $faq = Faq::create(['id' => 'FAQ-0012', 'id_dataentry' => $this->dataEntryUnit->id, 'tDirektorat_id' => 2, 'pertanyaan' => 'Terbit Plus Draf']);
        FaqVersion::create(['id' => 'FAQ-0012-V1', 'tFaqs_id' => 'FAQ-0012', 'jawaban' => '<p>V1 Live</p>', 'status' => 'Terbit', 'is_latest' => false]);
        FaqVersion::create(['id' => 'FAQ-0012-V2', 'tFaqs_id' => 'FAQ-0012', 'jawaban' => '<p>V2 Draf</p>', 'status' => 'Draf', 'is_latest' => true]);

        $this->actingAs($this->dataEntryUnit)
            ->get(route('dataentry.pengajuan'))
            ->assertOk()
            ->assertSee('Terbit Plus Draf');

        $this->assertSame(['Terbit' => 1], Faq::countLatestByStatus(['Terbit'], null, 2));
        $this->assertSame(['FAQ-0012'], Faq::whereLatestVersionIn(['Terbit'])->pluck('id')->all());
    }

    public function test_uas_crud_fixes_delete_faq_with_logs_rename_pusat_inactive_logout_and_de_publik_scope(): void
    {
        // 1. Validator ADMIK hapus FAQ yang memiliki log mahasiswa -> sukses & tFaqs_id jadi NULL
        Faq::create(['id' => 'FAQ-0020', 'id_dataentry' => $this->dataEntryPusat->id, 'tDirektorat_id' => 1, 'pertanyaan' => 'FAQ Berlog']);
        FaqVersion::create(['id' => 'FAQ-0020-V1', 'tFaqs_id' => 'FAQ-0020', 'jawaban' => '<p>Isi</p>', 'status' => 'Terbit', 'is_latest' => true]);
        DB::table('tlogmahasiswa')->insert([
            'jenis_interaksi' => 'view', 'keyword' => 'buka-faq', 'hasil' => 1, 'waktu_pencarian' => now(), 'tFaqs_id' => 'FAQ-0020',
        ]);

        $this->actingAs($this->validatorAdmik)
            ->from(route('validator.daftarFAQ'))
            ->delete(route('validator.faq.destroy', 'FAQ-0020'))
            ->assertRedirect(route('validator.daftarFAQ'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('tfaqs', ['id' => 'FAQ-0020']);
        $this->assertDatabaseHas('tlogmahasiswa', ['keyword' => 'buka-faq', 'tFaqs_id' => null]);

        // 2. Super Admin ubah nama Direktorat Akademik (Pusat) tanpa field is_active (switch disabled) -> sukses; eksplisit 0 tetap ditolak
        $this->actingAs($this->superAdmin)
            ->from(route('superadmin.kelolaUnit'))
            ->post(route('superadmin.kelolaUnit.update', 1), ['nama' => 'Direktorat Akademik Pusat'])
            ->assertRedirect(route('superadmin.kelolaUnit'))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('tdirektorat', ['id' => 1, 'nama' => 'Direktorat Akademik Pusat', 'is_active' => 1]);

        $this->actingAs($this->superAdmin)
            ->from(route('superadmin.kelolaUnit'))
            ->post(route('superadmin.kelolaUnit.update', 1), ['nama' => 'Direktorat Akademik', 'is_active' => '0'])
            ->assertRedirect(route('superadmin.kelolaUnit'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('tdirektorat', ['id' => 1, 'is_active' => 1]);

        // 3. Data Entry Admik (Pusat) scope=publik hanya memuat versi Terbit (bukan versi Ditolak);
        //    Data Entry Unit dibatasi ke scope unit dan tidak boleh melihat FAQ Pusat via scope=publik maupun endpoint detail JSON.
        Faq::create(['id' => 'FAQ-0021', 'id_dataentry' => $this->dataEntryPusat->id, 'tDirektorat_id' => 1, 'pertanyaan' => 'FAQ Pusat Publik']);
        FaqVersion::create(['id' => 'FAQ-0021-V1', 'tFaqs_id' => 'FAQ-0021', 'jawaban' => '<p>Live V1</p>', 'status' => 'Terbit', 'is_latest' => false]);
        FaqVersion::create(['id' => 'FAQ-0021-V2', 'tFaqs_id' => 'FAQ-0021', 'jawaban' => '<p>Revisi Ditolak V2</p>', 'status' => 'Ditolak', 'is_latest' => true]);

        $respPusat = $this->actingAs($this->dataEntryPusat)
            ->get(route('dataentry.daftarFAQ', ['scope' => 'publik']))
            ->assertOk();
        $loadedPubFaq = $respPusat->viewData('faqs')->firstWhere('id', 'FAQ-0021');
        $this->assertNotNull($loadedPubFaq);
        $this->assertSame(['Terbit'], $loadedPubFaq->versions->pluck('status')->all());

        $respUnit = $this->actingAs($this->dataEntryUnit)
            ->get(route('dataentry.daftarFAQ', ['scope' => 'publik']))
            ->assertOk();
        $this->assertNull($respUnit->viewData('faqs')->firstWhere('id', 'FAQ-0021'));
        $this->assertSame('unit', $respUnit->viewData('scope'));

        $this->actingAs($this->dataEntryUnit)
            ->getJson(route('dataentry.faq.show', 'FAQ-0021'))
            ->assertForbidden();

        // 4. Akun staf dinonaktifkan -> abort 403 dan langsung logout
        $this->dataEntryUnit->update(['is_active' => false]);
        $this->actingAs($this->dataEntryUnit->fresh())
            ->get(route('dataentry.daftarFAQ'))
            ->assertForbidden();
        $this->assertGuest();
    }

    public function test_data_entry_excel_import_flow_preview_update_and_uncheck_all_guards(): void
    {
        Tag::create(['nama' => 'Cuti Akademik', 'tDirektorat_id' => 1]);
        Tag::create(['nama' => 'Beasiswa', 'tDirektorat_id' => 1]);

        Faq::create(['id' => 'FAQ-0030', 'id_dataentry' => $this->dataEntryPusat->id, 'tDirektorat_id' => 1, 'pertanyaan' => 'Bagaimana prosedur pengajuan cuti akademik?']);
        FaqVersion::create(['id' => 'FAQ-0030-V1', 'tFaqs_id' => 'FAQ-0030', 'jawaban' => '<p>Lewat portal.</p>', 'status' => 'Terbit', 'is_latest' => true]);

        // 1. Generate & upload file .xlsx asli melalui endpoint uploadExcel
        $xlsxPath = \App\Services\FileImportParser::generateXlsx(
            ['No', 'Pertanyaan', 'Jawaban', 'Kata Kunci'],
            [
                ['1', 'Bagaimana cara mengajukan beasiswa kampus?', 'Isi formulir beasiswa di portal.', 'besiswa'],
                ['2', 'Bagaimana cara mengajukan beasiswa kampus?', 'Duplikat di file yang sama.', 'Beasiswa'],
                ['3', 'Syarat pindah prodi?', '   ', 'Beasiswa'],
            ],
            'Template FAQ'
        );

        try {
            $upload = new UploadedFile(
                $xlsxPath,
                'import_faq.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $this->actingAs($this->dataEntryUnit)
                ->post(route('dataentry.uploadExcel'), ['file_faq' => $upload])
                ->assertRedirect(route('dataentry.pratinjau'))
                ->assertSessionHas('success');
        } finally {
            @unlink($xlsxPath);
        }

        $items = session('uploaded_faqs', []);
        $this->assertCount(3, $items);
        $this->assertSame(['Beasiswa'], $items[0]['tags']); // fuzzy match 'besiswa' -> 'Beasiswa'
        $this->assertSame('ready', $items[0]['status']);
        $this->assertSame($items[0]['id'], $items[1]['in_file_duplicate']);
        $this->assertSame('incomplete', $items[2]['status']);

        // 2. Edit baris kedua agar tidak lagi duplikat & menyerupai FAQ-0030 (cek threshold 30% & update in_file_duplicate)
        $secondKey = $items[1]['row_key'];
        $updateResp = $this->actingAs($this->dataEntryUnit)
            ->postJson(route('dataentry.pratinjau.updateItem'), [
                'id'         => $secondKey,
                'pertanyaan' => 'Bagaimana prosedur cuti kuliah?',
                'jawaban'    => 'Ajukan ke dosen wali.',
                'tags'       => 'cuti',
            ])
            ->assertOk()
            ->json();

        $this->assertSame('success', $updateResp['status']);
        $this->assertNull($updateResp['item']['in_file_duplicate']);
        $this->assertSame(['Cuti Akademik'], $updateResp['item']['tags']);
        $this->assertNotEmpty($updateResp['item']['similar_candidates']);

        // 3. Submit baris pertama saja sebagai pengajuan -> status Menunggu Validasi Unit & sisa 2 di session
        $this->actingAs($this->dataEntryUnit)
            ->post(route('dataentry.pratinjau.submit'), [
                'action'       => 'submit',
                'selected_ids' => [$items[0]['row_key']],
            ])
            ->assertRedirect(route('dataentry.daftarFAQ'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('tfaqs', [
            'id'             => $items[0]['id'],
            'tDirektorat_id' => $this->dataEntryUnit->tDirektorat_id,
        ]);
        $this->assertDatabaseHas('tfaqsversion', [
            'tFaqs_id' => $items[0]['id'],
            'status'   => 'Menunggu Validasi Unit',
        ]);
        $this->assertCount(2, session('uploaded_faqs', []));

        // 4. Uncheck semua pada saveImport Kata Kunci & Sumber Pustaka -> ditolak, tidak menyimpan apa pun
        $tagCountBefore = Tag::count();
        $this->actingAs($this->dataEntryUnit)
            ->withSession(['uploaded_keywords' => ['Magang', 'KP'], 'uploaded_keywords_file' => 'kw.xlsx'])
            ->post(route('dataentry.katakunci.saveImport'), [])
            ->assertRedirect(route('dataentry.katakunci'))
            ->assertSessionHas('error');
        $this->assertSame($tagCountBefore, Tag::count());

        $pustakaCountBefore = DaftarPustaka::count();
        $this->actingAs($this->dataEntryUnit)
            ->withSession([
                'uploaded_sources'      => [['judul' => 'Pedoman', 'link' => 'https://example.com', 'is_valid' => true]],
                'uploaded_sources_file' => 'src.xlsx',
            ])
            ->post(route('dataentry.sumberpustaka.saveImport'), [])
            ->assertRedirect(route('dataentry.sumberpustaka'))
            ->assertSessionHas('error');
        $this->assertSame($pustakaCountBefore, DaftarPustaka::count());
    }
}
