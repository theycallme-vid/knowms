<?php

namespace Tests\Unit;

use App\Http\Controllers\PortalController;
use App\Models\Faq;
use App\Models\Tag;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class DynamicCategorySelectionTest extends TestCase
{
    private function makeFaq(string $id, string $pertanyaan, array $tagNames): Faq
    {
        $faq = new Faq();
        $faq->id = $id;
        $faq->pertanyaan = $pertanyaan;
        $faq->setRelation('tags', collect($tagNames)->map(function (string $name) {
            $tag = new Tag();
            $tag->nama = $name;
            return $tag;
        }));

        return $faq;
    }

    public function test_faculty_codes_18_and_19_match_correctly(): void
    {
        $faqs = new Collection([
            $this->makeFaq('FAQ-FK', 'Bagaimana jadwal koas Fakultas Kedokteran?', ['Fakultas Kedokteran', 'Ujian Profesi']),
            $this->makeFaq('FAQ-FIK', 'Bagaimana pameran tugas akhir Fakultas Industri Kreatif?', ['Fakultas Industri Kreatif', 'Tugas Akhir']),
        ]);

        $rankedFk = PortalController::rankFaqsForStudent($faqs, '19', '23', 7, collect());
        $fkFaq = $rankedFk->firstWhere('id', 'FAQ-FK');
        $fikFaq = $rankedFk->firstWhere('id', 'FAQ-FIK');

        $this->assertTrue($fkFaq->is_own_fakultas);
        $this->assertFalse($fkFaq->is_other_fakultas);
        $this->assertFalse($fikFaq->is_own_fakultas);
        $this->assertTrue($fikFaq->is_other_fakultas);

        $rankedFik = PortalController::rankFaqsForStudent($faqs, '18', '23', 7, collect());
        $this->assertTrue($rankedFik->firstWhere('id', 'FAQ-FIK')->is_own_fakultas);
        $this->assertTrue($rankedFik->firstWhere('id', 'FAQ-FK')->is_other_fakultas);
    }

    public function test_fk_senior_gets_tugas_and_profesi_and_excludes_other_faculty_faqs(): void
    {
        $faqs = new Collection([
            $this->makeFaq('FAQ-1', 'Syarat kelulusan S.Ked dan Tugas Akhir Fakultas Kedokteran?', ['Fakultas Kedokteran', 'Tugas Akhir']),
            $this->makeFaq('FAQ-2', 'Alur pendaftaran UKMPPD dan jadwal koas Fakultas Kedokteran?', ['Fakultas Kedokteran', 'Ujian Profesi']),
            $this->makeFaq('FAQ-3', 'Tata tertib praktikum anatomi Fakultas Kedokteran?', ['Fakultas Kedokteran', 'Praktikum', 'Laboratorium']),
            $this->makeFaq('FAQ-4', 'Alur ujian profesi apoteker Fakultas Farmasi?', ['Fakultas Farmasi', 'Ujian Profesi']),
            $this->makeFaq('FAQ-5', 'Cara akses Wi-Fi dan SSO kampus untuk seluruh mahasiswa?', ['Umum', 'Fasilitas Kampus']),
        ]);

        $ranked = PortalController::rankFaqsForStudent($faqs, '19', '23', 7, collect());
        $categories = PortalController::buildExploreCategories($ranked, '19', 'Fakultas Kedokteran', 7, false, 2);
        $dynamicKeys = array_slice(array_column($categories, 'key'), 6);

        $this->assertSame(['tugas', 'profesi'], $dynamicKeys);
        $this->assertContains('profesi', $ranked->firstWhere('id', 'FAQ-2')->category_keys);
        $this->assertNotContains('profesi', $ranked->firstWhere('id', 'FAQ-4')->category_keys);
    }

    public function test_maba_does_not_get_tugas_akhir_even_when_ta_has_many_faqs(): void
    {
        $faqs = new Collection([
            $this->makeFaq('FAQ-TA1', 'Usulan judul Tugas Akhir Fakultas Teknik?', ['Fakultas Teknik', 'Tugas Akhir']),
            $this->makeFaq('FAQ-TA2', 'Batas SKS Tugas Akhir Fakultas Teknik?', ['Fakultas Teknik', 'Tugas Akhir']),
            $this->makeFaq('FAQ-TA3', 'Pendaftaran Sempro Tugas Akhir Fakultas Teknik?', ['Fakultas Teknik', 'Tugas Akhir']),
            $this->makeFaq('FAQ-TA4', 'Berkas sidang skripsi Fakultas Teknik?', ['Fakultas Teknik', 'Tugas Akhir']),
            $this->makeFaq('FAQ-TA5', 'Ganti pembimbing Tugas Akhir Fakultas Teknik?', ['Fakultas Teknik', 'Tugas Akhir']),
            $this->makeFaq('FAQ-PR1', 'Pendaftaran praktikum laboratorium Fakultas Teknik?', ['Fakultas Teknik', 'Praktikum']),
            $this->makeFaq('FAQ-FS1', 'Akses workstation dan fasilitas laboratorium Fakultas Teknik?', ['Fakultas Teknik', 'Fasilitas Kampus']),
            $this->makeFaq('FAQ-LM1', 'Info prestasi dan lomba mahasiswa Fakultas Teknik?', ['Fakultas Teknik', 'Prestasi & Lomba']),
        ]);

        $ranked = PortalController::rankFaqsForStudent($faqs, '16', '26', 1, collect());
        $categories = PortalController::buildExploreCategories($ranked, '16', 'Fakultas Teknik', 1, false, 2);
        $dynamicKeys = array_slice(array_column($categories, 'key'), 6);

        $this->assertNotContains('tugas', $dynamicKeys);
        $this->assertSame(['fasilitas', 'prestasi'], $dynamicKeys);
    }

    public function test_gatekeeper_never_shows_empty_topic_and_fbe_sem5_gets_kp_magang(): void
    {
        $faqs = new Collection([
            $this->makeFaq('FAQ-FBE1', 'Program Magang MBKM Fakultas Bisnis dan Ekonomika?', ['Fakultas Bisnis dan Ekonomika', 'Magang MBKM']),
            $this->makeFaq('FAQ-FBE2', 'Ketentuan Tugas Akhir Fakultas Bisnis dan Ekonomika?', ['Fakultas Bisnis dan Ekonomika', 'Tugas Akhir']),
            $this->makeFaq('FAQ-FT1', 'Praktikum osiloskop Fakultas Teknik?', ['Fakultas Teknik', 'Praktikum', 'Laboratorium']),
            $this->makeFaq('FAQ-FK1', 'Ujian Profesi UKMPPD Fakultas Kedokteran?', ['Fakultas Kedokteran', 'Ujian Profesi']),
        ]);

        $ranked = PortalController::rankFaqsForStudent($faqs, '13', '24', 5, collect());
        $categories = PortalController::buildExploreCategories($ranked, '13', 'Fakultas Bisnis dan Ekonomika', 5, false, 2);
        $dynamicKeys = array_slice(array_column($categories, 'key'), 6);

        $this->assertNotContains('praktikum', $dynamicKeys);
        $this->assertNotContains('profesi', $dynamicKeys);
        $this->assertSame(['kp_magang', 'tugas'], $dynamicKeys);
    }

    public function test_segment_logs_self_correct_dynamic_category_choice(): void
    {
        $faqs = new Collection([
            $this->makeFaq('FAQ-H1', 'Praktikum peradilan semu Fakultas Hukum?', ['Fakultas Hukum', 'Praktikum']),
            $this->makeFaq('FAQ-H2', 'Magang lembaga bantuan hukum dan Kerja Praktik Fakultas Hukum?', ['Fakultas Hukum', 'Kerja Praktik']),
            $this->makeFaq('FAQ-H3', 'Lomba debat hukum nasional Fakultas Hukum?', ['Fakultas Hukum', 'Prestasi & Lomba']),
        ]);

        $logStats = new Collection([
            (object) [
                'faq_id'          => 'FAQ-H2',
                'session_key'     => '12-25',
                'jenis_interaksi' => 'view',
                'hasil'           => 1,
                'total_akses'     => 4,
            ],
        ]);

        $ranked = PortalController::rankFaqsForStudent($faqs, '12', '25', 3, $logStats);
        $categories = PortalController::buildExploreCategories($ranked, '12', 'Fakultas Hukum', 3, false, 2);
        $dynamicKeys = array_slice(array_column($categories, 'key'), 6);

        $this->assertSame('kp_magang', $dynamicKeys[0]);
    }

    public function test_guest_mode_selects_top_two_topics_by_global_popularity(): void
    {
        $faqs = new Collection([
            $this->makeFaq('FAQ-G1', 'Fasilitas perpustakaan dan Wi-Fi kampus?', ['Umum', 'Fasilitas Kampus']),
            $this->makeFaq('FAQ-G2', 'Program Magang MBKM kampus?', ['Umum', 'Magang MBKM']),
            $this->makeFaq('FAQ-G3', 'Syarat Tugas Akhir mahasiswa?', ['Umum', 'Tugas Akhir']),
        ]);

        $logStats = new Collection([
            (object) ['faq_id' => 'FAQ-G1', 'session_key' => 'GUEST', 'jenis_interaksi' => 'view', 'hasil' => 1, 'total_akses' => 12],
            (object) ['faq_id' => 'FAQ-G2', 'session_key' => 'GUEST', 'jenis_interaksi' => 'view', 'hasil' => 1, 'total_akses' => 8],
            (object) ['faq_id' => 'FAQ-G3', 'session_key' => 'GUEST', 'jenis_interaksi' => 'view', 'hasil' => 1, 'total_akses' => 1],
        ]);

        $ranked = PortalController::rankFaqsForStudent($faqs, null, null, null, $logStats);
        $categories = PortalController::buildExploreCategories($ranked, null, null, null, true, 2);
        $dynamicKeys = array_slice(array_column($categories, 'key'), 4);

        $this->assertSame(['fasilitas', 'kp_magang'], $dynamicKeys);
    }
}
