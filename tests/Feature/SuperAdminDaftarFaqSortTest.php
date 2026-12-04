<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SuperAdminDaftarFaqSortTest extends TestCase
{
    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createMinimalSchema();
        $this->seedData();
    }

    private function createMinimalSchema(): void
    {
        foreach (['tlogmahasiswa', 'tdetail_faqs', 'tfaqsversion', 'tdaftarpustaka', 'ttag', 'tfaqs', 'tusers', 'troles', 'tdirektorat'] as $tbl) {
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
            $table->string('nama', 100);
            $table->string('email', 100)->unique();
            $table->string('password');
            $table->string('avatar')->nullable();
            $table->integer('tRoles_id')->default(1);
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
            $table->timestamps();
        });

        Schema::create('tdetail_faqs', function (Blueprint $table) {
            $table->string('tFaqs_id', 20);
            $table->integer('tTag_id');
        });

        Schema::create('tdaftarpustaka', function (Blueprint $table) {
            $table->increments('id');
            $table->string('judul')->nullable();
            $table->string('link')->nullable();
            $table->string('upload')->nullable();
            $table->string('jenis')->default('Public');
            $table->timestamps();
        });

        Schema::create('tfaqsversion', function (Blueprint $table) {
            $table->string('id', 20)->primary();
            $table->integer('tDaftarPustakas_id')->nullable();
            $table->string('tFaqs_id', 20);
            $table->unsignedSmallInteger('version_number')->default(1);
            $table->integer('id_validator')->nullable();
            $table->text('jawaban');
            $table->text('jawaban_sebelumnya')->nullable();
            $table->string('status', 40)->default('Terbit');
            $table->string('rejected_by_stage', 20)->nullable();
            $table->boolean('is_latest')->default(true);
            $table->text('catatan')->nullable();
            $table->timestamps();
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
    }

    private function seedData(): void
    {
        DB::table('tdirektorat')->insert([
            'id' => 1, 'nama' => 'Direktorat Akademik', 'is_pusat' => 1, 'is_active' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('troles')->insert([
            'id' => 1, 'nama' => 'Super Admin', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->superAdmin = User::create([
            'nama' => 'SuperAdminKMS',
            'email' => 'superadmin@test.local',
            'password' => bcrypt('secret123'),
            'tRoles_id' => 1,
            'tDirektorat_id' => 1,
            'is_active' => true,
        ]);

        // FAQ-0001: 1 view, 3 likes, 0 dislikes | pertanyaan "Charlie" | oldest
        // FAQ-0002: 5 views, 1 like, 2 dislikes (1 explicit + 1 legacy empty+hasil=0) | pertanyaan "Alpha" | middle
        // FAQ-0003: 0 logs at all (NULL left join -> 0) | pertanyaan "Bravo" | newest
        $faqs = [
            ['id' => 'FAQ-0001', 'pertanyaan' => 'Charlie syarat TA', 'updated_at' => '2026-12-01 10:00:00'],
            ['id' => 'FAQ-0002', 'pertanyaan' => 'Alpha prosedur KP', 'updated_at' => '2026-12-02 10:00:00'],
            ['id' => 'FAQ-0003', 'pertanyaan' => 'Bravo pendaftaran yudisium', 'updated_at' => '2026-12-03 10:00:00'],
        ];

        foreach ($faqs as $f) {
            DB::table('tfaqs')->insert([
                'id' => $f['id'],
                'id_dataentry' => $this->superAdmin->id,
                'tDirektorat_id' => 1,
                'pertanyaan' => $f['pertanyaan'],
                'created_at' => $f['updated_at'],
                'updated_at' => $f['updated_at'],
            ]);
            DB::table('tfaqsversion')->insert([
                'id' => $f['id'] . '-V1',
                'tFaqs_id' => $f['id'],
                'version_number' => 1,
                'jawaban' => 'Jawaban ' . $f['id'],
                'status' => 'Terbit',
                'is_latest' => 1,
                'created_at' => $f['updated_at'],
                'updated_at' => $f['updated_at'],
            ]);
        }

        $logs = [
            ['tFaqs_id' => 'FAQ-0001', 'jenis_interaksi' => 'view', 'hasil' => 1],
            ['tFaqs_id' => 'FAQ-0001', 'jenis_interaksi' => 'like', 'hasil' => 1],
            ['tFaqs_id' => 'FAQ-0001', 'jenis_interaksi' => 'like', 'hasil' => 1],
            ['tFaqs_id' => 'FAQ-0001', 'jenis_interaksi' => 'like', 'hasil' => 1],

            ['tFaqs_id' => 'FAQ-0002', 'jenis_interaksi' => 'view', 'hasil' => 1],
            ['tFaqs_id' => 'FAQ-0002', 'jenis_interaksi' => 'view', 'hasil' => 1],
            ['tFaqs_id' => 'FAQ-0002', 'jenis_interaksi' => 'view', 'hasil' => 1],
            ['tFaqs_id' => 'FAQ-0002', 'jenis_interaksi' => 'view', 'hasil' => 1],
            ['tFaqs_id' => 'FAQ-0002', 'jenis_interaksi' => 'view', 'hasil' => 1],
            ['tFaqs_id' => 'FAQ-0002', 'jenis_interaksi' => 'like', 'hasil' => 1],
            ['tFaqs_id' => 'FAQ-0002', 'jenis_interaksi' => 'dislike', 'hasil' => 0],
            ['tFaqs_id' => 'FAQ-0002', 'jenis_interaksi' => '', 'hasil' => 0], // legacy dislike
        ];

        foreach ($logs as $l) {
            DB::table('tlogmahasiswa')->insert($l + ['waktu_pencarian' => now()]);
        }
    }

    public function test_superadmin_daftar_faq_sorts_by_views_likes_dislikes_and_text_accurately(): void
    {
        $cases = [
            'terbaru'       => ['FAQ-0003', 'FAQ-0002', 'FAQ-0001'],
            'terlama'       => ['FAQ-0001', 'FAQ-0002', 'FAQ-0003'],
            'views_desc'    => ['FAQ-0002', 'FAQ-0001', 'FAQ-0003'],
            'views_asc'     => ['FAQ-0003', 'FAQ-0001', 'FAQ-0002'],
            'likes_desc'    => ['FAQ-0001', 'FAQ-0002', 'FAQ-0003'],
            'likes_asc'     => ['FAQ-0003', 'FAQ-0002', 'FAQ-0001'],
            'dislikes_desc' => ['FAQ-0002', 'FAQ-0001', 'FAQ-0003'],
            'dislikes_asc'  => ['FAQ-0003', 'FAQ-0001', 'FAQ-0002'],
            'az'            => ['FAQ-0002', 'FAQ-0003', 'FAQ-0001'],
            'za'            => ['FAQ-0001', 'FAQ-0003', 'FAQ-0002'],
            'kode_asc'      => ['FAQ-0001', 'FAQ-0002', 'FAQ-0003'],
            'kode_desc'     => ['FAQ-0003', 'FAQ-0002', 'FAQ-0001'],
        ];

        foreach ($cases as $sort => $expectedIds) {
            $response = $this->actingAs($this->superAdmin)
                ->get(route('superadmin.daftarFAQ', ['sort' => $sort]));

            $response->assertOk();
            $actualIds = $response->viewData('faqs')->getCollection()->pluck('id')->all();
            $this->assertSame($expectedIds, $actualIds, "Sort '{$sort}' produced unexpected order.");
        }

        // Verify interaction counts displayed match SQL aggregation (including legacy dislike)
        $res = $this->actingAs($this->superAdmin)->get(route('superadmin.daftarFAQ', ['sort' => 'views_desc']));
        $res->assertSee('Views Tertinggi');
        $first = $res->viewData('faqs')->getCollection()->first();
        $this->assertSame('FAQ-0002', $first->id);
        $this->assertSame(5, $first->views_count);
        $this->assertSame(1, $first->likes_count);
        $this->assertSame(2, $first->dislikes_count);
    }
}
