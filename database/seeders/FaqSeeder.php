<?php

namespace Database\Seeders;

use App\Models\DaftarPustaka;
use App\Models\Direktorat;
use App\Models\Faq;
use App\Models\FaqValidasiLog;
use App\Models\FaqVersion;
use App\Models\Tag;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FaqSeeder extends Seeder
{
    /**
     * Seeder FAQ terstruktur:
     * - Direktorat Akademik (Admik): 98 FAQ Bagian II + 127 FAQ Bagian V Panduan Akademik Mahasiswa UBAYA (1 versi, Terbit)
     * - Masing-masing Direktorat/Unit (8 Fakultas): 5 FAQ per Unit (2 FAQ = 1 versi, 3 FAQ = rentang 2–3 versi)
     * Total = 265 FAQ.
     */
    public function run(): void
    {
        DaftarPustaka::ensurePublicPrivateEnum();
        FaqVersion::ensureIndonesianStatusEnum();

        $this->call([
            DirektoratSeeder::class,
            RoleSeeder::class,
            UserSeeder::class,
            SumberPustakaSeeder::class,
            KataKunciSeeder::class,
        ]);

        $dataEntry = User::where('email', 'dataentrykms@gmail.com')->first()
            ?? User::where('tRoles_id', 2)->first()
            ?? User::first();

        $validator = User::where('email', 'validatorkms@gmail.com')->first()
            ?? User::where('tRoles_id', 3)->first()
            ?? User::first();

        if (!$dataEntry || !$validator) {
            throw new \RuntimeException('UserSeeder harus dijalankan lebih dulu (akun DataEntryKMS / ValidatorKMS belum ada).');
        }

        $deId        = $dataEntry->id;
        $validatorId = $validator->id;
        $pusatDirId  = Direktorat::pusatId();

        $pustakaUbaya    = DaftarPustaka::where('link', 'https://ubaya.id/pedoman-mahasiswa')->first()
            ?? DaftarPustaka::where('judul', 'Bagian II Panduan Akademik Mahasiswa UBAYA')->first()
            ?? DaftarPustaka::first();
        $pustakaUbayaBab5 = DaftarPustaka::where('link', 'https://ubaya.id/pedoman-mahasiswa#bab-5')->first()
            ?? DaftarPustaka::where('judul', 'Bagian V Layanan dan Fasilitas - Panduan Akademik Mahasiswa UBAYA')->first()
            ?? $pustakaUbaya;
        $pustakaAkademik = DaftarPustaka::where('link', 'https://akademik.kampus.ac.id/pedoman-2026')->first() ?? $pustakaUbaya;
        $pustakaBaak     = DaftarPustaka::where('link', 'https://baak.kampus.ac.id/standar-operasional')->first() ?? $pustakaAkademik;
        $pustakaKrs      = DaftarPustaka::where('link', 'https://akademik.kampus.ac.id/panduan-krs')->first() ?? $pustakaAkademik;
        $pustakaBeasiswa = DaftarPustaka::where('link', 'https://kemahasiswaan.kampus.ac.id/beasiswa')->first() ?? $pustakaAkademik;
        $pustakaTa       = DaftarPustaka::where('link', 'https://akademik.kampus.ac.id/pedoman-ta')->first() ?? $pustakaAkademik;
        $pustakaUkt      = DaftarPustaka::where('link', 'https://keuangan.kampus.ac.id/sop-ukt')->first() ?? $pustakaAkademik;
        $pustakaKalender = DaftarPustaka::where('link', 'https://akademik.kampus.ac.id/kalender-2026')->first() ?? $pustakaAkademik;

        $tagMap = Tag::pluck('id', 'nama')->all();

        $dirByName = Direktorat::pluck('id', 'nama')->all();
        $resolveDir = fn (string $name, int $fallbackId) => (int) ($dirByName[$name] ?? $fallbackId);

        // =========================================================================
        // 1. DIREKTORAT AKADEMIK (ADMIK): 98 FAQ Panduan Akademik Mahasiswa UBAYA
        // =========================================================================
        $admikRawRows = [
            ['Apa itu siklus akademik di UBAYA?', 'Siklus akademik mencakup kegiatan sejak mahasiswa diterima di UBAYA hingga menyelesaikan studi dan kelulusan, termasuk admisi, registrasi, MOB, perkuliahan, dan wisuda.', ['Umum', 'Akademik', 'Wisuda', 'Administrasi Akademik']],
            ['Berapa lama masa studi normal program sarjana?', 'Masa studi normal program sarjana adalah 8 semester.', ['Umum', 'Akademik']],
            ['Berapa batas maksimal masa studi yang disebutkan dalam panduan?', 'Panduan menyebut masa studi maksimal 14 semester untuk rangkaian studi sarjana.', ['Umum', 'Akademik']],
            ['Apa itu Sistem Kredit Semester (SKS)?', 'SKS adalah sistem penyelenggaraan pendidikan yang menyatakan beban studi mahasiswa, beban kerja tenaga pengajar, dan beban penyelenggaraan pendidikan dalam satuan kredit semester.', ['Umum', 'Akademik']],
            ['Apa saja semester dalam satu tahun akademik?', 'Satu tahun akademik terdiri atas semester gasal, semester genap, dan program perbaikan yang dapat diselenggarakan di antara semester gasal dan genap.', ['Umum', 'Akademik']],
            ['Berapa menit beban belajar untuk 1 SKS perkuliahan setiap minggu?', '1 SKS perkuliahan setara dengan 170 menit kegiatan per minggu selama satu semester.', ['Akademik']],
            ['Apa pembagian kegiatan dalam 170 menit per 1 SKS perkuliahan?', 'Pembagiannya adalah 50 menit tatap muka terjadwal, 60 menit kegiatan akademik terstruktur, dan 60 menit kegiatan akademik mandiri.', ['Akademik']],
            ['Apa contoh kegiatan akademik terstruktur?', 'Contohnya mengerjakan soal-soal dan kegiatan responsi yang diarahkan tenaga pengajar.', ['Akademik']],
            ['Apa contoh kegiatan akademik mandiri?', 'Contohnya membaca buku acuan atau referensi untuk mendalami dan mempersiapkan tugas akademik.', ['Akademik']],
            ['Berapa beban belajar 1 SKS praktikum?', '1 SKS praktikum setara dengan 45 jam per semester.', ['Akademik', 'Praktikum', 'Laboratorium']],
            ['Berapa beban belajar 1 SKS praktik kerja?', '1 SKS praktik kerja setara dengan 45 jam per semester.', ['Akademik', 'Kerja Praktik', 'Magang MBKM']],
            ['Berapa beban belajar 1 SKS tugas akhir?', '1 SKS tugas akhir setara dengan 45 jam per semester.', ['Akademik', 'Tugas Akhir']],
            ['Berapa lama waktu pengerjaan tugas akhir menurut panduan?', 'Dalam kondisi tertentu, tugas akhir dapat diselesaikan dalam 3 bulan sampai 2 semester, dihitung sejak penerbitan Surat Tugas Membimbing Akhir hingga ujian tugas akhir.', ['Akademik', 'Tugas Akhir', 'Surat Akademik']],
            ['Apa itu IPS?', 'IPS adalah ukuran keberhasilan mahasiswa dalam menempuh mata kuliah pada suatu semester.', ['Akademik']],
            ['Apa itu IPK?', 'IPK adalah ukuran keberhasilan mahasiswa yang dihitung sejak awal studi sampai semester terakhir yang telah diikuti.', ['Akademik']],
            ['Apa itu IPKm?', 'IPKm dihitung seperti IPK sejak awal studi hingga semester terakhir tanpa memperhitungkan mata kuliah yang mendapat nilai E, dan digunakan untuk transkrip akademik serta evaluasi studi.', ['Akademik', 'Transkrip Nilai']],
            ['Bagaimana IPS dihitung secara umum?', 'IPS dihitung dengan menjumlahkan hasil perkalian SKS dan bobot nilai setiap mata kuliah dalam semester, lalu membaginya dengan jumlah SKS semester tersebut.', ['Akademik']],
            ['Bagaimana IPK dihitung secara umum?', 'IPK dihitung dari jumlah hasil perkalian SKS dan bobot nilai seluruh mata kuliah yang ditempuh sejak semester pertama sampai semester terakhir, dibagi total SKS.', ['Akademik']],
            ['Apa ketentuan umum Program Perbaikan?', 'Program Perbaikan berlangsung paling sedikit 8 minggu, beban mahasiswa paling banyak 9 SKS, dan mengikuti beban belajar untuk memenuhi capaian pembelajaran.', ['Akademik']],
            ['Jika Program Perbaikan berupa tatap muka, berapa kali pertemuan minimal?', 'Jika berupa perkuliahan tatap muka, paling sedikit 16 kali termasuk UTS dan UAS.', ['Akademik']],
            ['Bagaimana prosedur mengikuti Program Perbaikan?', 'Mahasiswa melihat jadwal perencanaan studi dan jadwal kuliah semester pendek yang ditawarkan prodi, melakukan perencanaan studi dan melunasi pembayaran, mengikuti kuliah, mengikuti ujian, lalu menerima hasil semester pendek.', ['Akademik', 'Rencana Studi', 'Biaya Kuliah']],
            ['Apa jalur penerimaan mahasiswa baru yang disebutkan panduan?', 'Panduan mencantumkan jalur Tes Potensi Akademik (TPA), JPMK prestasi akademik, JPMK prestasi olahraga dan seni, serta Rekognisi Pembelajaran Lampau (RPL).', ['Umum', 'Administrasi Akademik']],
            ['Apa itu JPMK prestasi akademik?', 'JPMK prestasi akademik ditujukan bagi siswa SMA yang memiliki prestasi akademik sesuai persyaratan yang ditetapkan.', ['Administrasi Akademik', 'Akademik', 'Prestasi & Lomba']],
            ['Apa itu JPMK prestasi olahraga dan seni?', 'Jalur ini ditujukan bagi atlet/olahragawan pada cabang tertentu dan seniman pada bidang seni tertentu dengan prestasi nasional atau daerah.', ['Administrasi Akademik', 'Prestasi & Lomba']],
            ['Apa itu RPL?', 'RPL ditujukan bagi pendaftar yang pernah menempuh pendidikan dan/atau memiliki pengalaman kerja atau pembelajaran relevan yang dapat direkognisi sebagai SKS untuk melanjutkan pendidikan formal.', ['Akademik', 'Administrasi Akademik']],
            ['Berapa SKS maksimal yang dapat direkognisi dalam RPL program sarjana?', 'Panduan menyebut rekognisi dapat mencapai 70 persen dari total mata kuliah syarat kelulusan program studi.', ['Akademik', 'Administrasi Akademik']],
            ['Apakah mata kuliah wajib universitas dan Tugas Akhir dapat direkognisi melalui RPL?', 'Panduan menyatakan mata kuliah wajib yang dikelola universitas dan Tugas Akhir tidak dapat direkognisi.', ['Akademik', 'Tugas Akhir', 'Administrasi Akademik']],
            ['Apa itu mutasi mahasiswa?', 'Mutasi adalah perpindahan mahasiswa antar-program studi di lingkungan UBAYA sebelum dinyatakan lulus dari program studi asal.', ['Pindah Prodi', 'Administrasi Akademik']],
            ['Apa syarat umum mutasi antar-program studi di UBAYA?', 'Syaratnya telah menjadi mahasiswa di program studi asal minimal 1 semester, melunasi kewajiban keuangan terkait, memenuhi syarat akademik prodi tujuan, dan tersedia kuota.', ['Pindah Prodi', 'Administrasi Akademik', 'Biaya Kuliah']],
            ['Bagaimana mengajukan mutasi antar-program studi?', 'Mahasiswa mengajukan permohonan kepada Direktorat Administrasi Akademik dengan melengkapi dokumen yang disyaratkan sebelum masa perencanaan studi.', ['Pindah Prodi', 'Administrasi Akademik', 'Rencana Studi']],
            ['Berapa maksimal SKS yang dapat dialihkreditkan saat mutasi?', 'Maksimal 50% dengan nilai B atau lebih tinggi, berdasarkan ketentuan panduan.', ['Pindah Prodi', 'Akademik']],
            ['Apakah mata kuliah wajib universitas bisa dialihkreditkan saat mutasi?', 'Mata kuliah wajib yang dikelola universitas tidak dapat dialihkreditkan dan harus diambil oleh mahasiswa mutasi.', ['Pindah Prodi', 'Akademik']],
            ['Apa syarat IPK mahasiswa pindahan dari perguruan tinggi lain?', 'Panduan mencantumkan IPK minimal 2,50 pada program studi di perguruan tinggi asal.', ['Pindah Prodi', 'Administrasi Akademik', 'Akademik']],
            ['Berapa lama setelah mengundurkan diri mahasiswa pindahan harus mengajukan mutasi ke UBAYA?', 'Panduan menyebut pengajuan paling lambat 2 semester setelah tanggal pengunduran diri dari program studi asal.', ['Pindah Prodi', 'Administrasi Akademik']],
            ['Berapa maksimal SKS yang dapat dialihkreditkan bagi mahasiswa pindahan?', 'Maksimal 50% dari total mata kuliah syarat kelulusan program studi di UBAYA dengan nilai B atau lebih tinggi; mata kuliah wajib universitas tetap harus diambil.', ['Pindah Prodi', 'Akademik']],
            ['Apa syarat IPK untuk mahasiswa lintas jalur?', 'IPK minimal 2,50 pada skala 4 di program studi perguruan tinggi asal.', ['Administrasi Akademik', 'Akademik']],
            ['Bagaimana mahasiswa lintas jalur mendaftar?', 'Calon mahasiswa lintas jalur harus mendaftar melalui jalur Rekognisi Pembelajaran Lampau (RPL).', ['Administrasi Akademik', 'Akademik']],
            ['Apa yang dimaksud perencanaan studi?', 'Perencanaan studi adalah kegiatan pengambilan mata kuliah yang dilakukan mahasiswa setiap semester setelah menyelesaikan administrasi keuangan.', ['Rencana Studi', 'KRS', 'Biaya Kuliah']],
            ['Bagaimana tahapan pengambilan mata kuliah?', 'Tahapan meliputi konsultasi akademik, input mata kuliah, perubahan rencana studi, dan penerbitan kartu studi.', ['Rencana Studi', 'KRS', 'Akademik']],
            ['Di mana mahasiswa dapat mengunduh KHS?', 'KHS semester sebelumnya dapat diunduh secara online melalui my.ubaya.ac.id.', ['Akademik', 'Transkrip Nilai', 'Layanan Mahasiswa']],
            ['Kapan mahasiswa dapat melakukan perencanaan studi?', 'Mahasiswa dapat melakukan perencanaan studi setelah memenuhi kewajiban pembayaran UPP sesuai ketentuan yang berlaku.', ['Rencana Studi', 'KRS', 'Biaya Kuliah']],
            ['Apakah mahasiswa semester 1 perlu melakukan perencanaan studi sendiri?', 'Untuk semester 1, penentuan mata kuliah dilakukan melalui plotting sehingga mahasiswa tidak perlu melakukan perencanaan studi sendiri.', ['Rencana Studi', 'KRS', 'Akademik']],
            ['Kapan perubahan rencana studi dapat dilakukan?', 'Perubahan rencana studi hanya dapat dilakukan pada masa perencanaan studi sesuai ketentuan dan jadwal fakultas.', ['Rencana Studi', 'KRS']],
            ['Apa yang harus dilakukan jika nama mahasiswa tidak tercantum dalam presensi atau kartu studi?', 'Mahasiswa wajib mengajukan komplain kepada Wakil Dekan/Wakil Dekan I; komplain dapat diterima sampai akhir minggu ke-3 perkuliahan.', ['Rencana Studi', 'Layanan Mahasiswa', 'Administrasi Akademik']],
            ['Apa akibat tidak melakukan perencanaan studi sampai batas akhir?', 'Mahasiswa kehilangan hak mengikuti perkuliahan semester tersebut dan harus mengajukan BSS/MSS/BST. Jika tidak mengajukan, kewajiban UPP semester tersebut tetap berlaku dan semester itu diperhitungkan dalam masa studi.', ['Rencana Studi', 'Cuti Akademik', 'Biaya Kuliah', 'Administrasi Akademik']],
            ['Apa tujuan pendampingan akademik?', 'Pendampingan akademik bertujuan meningkatkan kesadaran dan kemandirian mahasiswa agar dapat menyelesaikan studi dengan baik sesuai minat dan kemampuan.', ['Akademik', 'Layanan Mahasiswa']],
            ['Siapa yang diwajibkan mengikuti pendampingan akademik menurut panduan?', 'Mahasiswa yang tercantum dalam daftar mahasiswa bermasalah didorong atau diutamakan untuk mendapat pendampingan; mahasiswa mutasi wajib selama 1 semester dan mahasiswa baru selama 2 semester.', ['Akademik', 'Layanan Mahasiswa', 'Pindah Prodi']],
            ['Kriteria apa yang disebut untuk mahasiswa bermasalah secara akademik?', 'Panduan menyebut antara lain IPK kurang dari 2,00 dan SKS kumulatif kurang dari 9 pada akhir semester 1, kurang dari 18 pada akhir semester 2, atau kurang dari 27 pada akhir semester 3.', ['Akademik']],
            ['Apa peran konselor sebaya?', 'Konselor sebaya mendampingi mahasiswa, memantau indikator akademik, memberikan pendampingan teratur, membantu perencanaan studi dan kegiatan kokurikuler, serta menawarkan bantuan kepada mahasiswa yang berpotensi mengalami kesulitan.', ['Layanan Mahasiswa', 'Rencana Studi']],
            ['Bagaimana mahasiswa yang mengalami masalah pribadi atau psikologis dapat memperoleh bantuan?', 'Panduan menyebut mahasiswa dapat memanfaatkan Layanan Konseling.', ['Umum', 'Layanan Mahasiswa']],
            ['Berapa minggu perkuliahan dalam satu semester reguler menurut uraian siklus?', 'Uraian menyebut 14 minggu perkuliahan, terdiri dari 7 minggu sebelum UTS dan 7 minggu sesudah UTS.', ['Umum', 'Akademik']],
            ['Jika dosen tidak hadir sampai 15 menit setelah jadwal, apa yang dapat dilakukan mahasiswa?', 'Mahasiswa diperbolehkan meninggalkan ruang kuliah apabila dosen belum hadir sampai 15 menit dari waktu yang ditetapkan.', ['Umum', 'Akademik']],
            ['Bagaimana presensi perkuliahan dilakukan?', 'Mahasiswa mengisi presensi melalui sistem presensi yang dibuka sebelum perkuliahan dimulai; tidak mengisi presensi dinyatakan tidak hadir.', ['Akademik', 'Administrasi Akademik']],
            ['Berapa minimal kehadiran untuk memenuhi syarat UAS?', 'Kehadiran termasuk izin minimal 75%. Pada kondisi tertentu, kebijakan dapat menurunkan persentase minimum hingga 50%.', ['Akademik']],
            ['Bagaimana persentase kehadiran dihitung?', 'Panduan menyebut persentase kehadiran dihitung berdasarkan data presensi selama 14 minggu perkuliahan.', ['Akademik']],
            ['Apa itu tinjau silang presensi?', 'Tinjau silang presensi adalah proses mahasiswa melakukan cross-check rekam kehadiran kuliah sesuai jadwal yang ditentukan unit terkait.', ['Akademik', 'Administrasi Akademik']],
            ['Di mana mahasiswa memeriksa rekam kehadiran?', 'Mahasiswa memeriksa rekam kehadiran melalui my.ubaya.ac.id.', ['Akademik', 'Layanan Mahasiswa']],
            ['Apa yang dilakukan jika ada kesalahan pada presensi?', 'Mahasiswa mengikuti proses tinjau silang presensi sesuai jadwal yang ditentukan untuk memeriksa dan menindaklanjuti rekam kehadiran.', ['Akademik', 'Layanan Mahasiswa', 'Administrasi Akademik']],
            ['Bagaimana perkuliahan online diatur?', 'Perkuliahan daring/online diatur melalui Peraturan Rektor Universitas Surabaya Nomor 059 Tahun 2020 dan Panduan Pembelajaran Online bagi Dosen UBAYA.', ['Umum', 'Akademik']],
            ['Apa jenis penilaian hasil belajar mahasiswa?', 'Penilaian hasil belajar berbentuk penilaian formatif dan penilaian sumatif.', ['Akademik']],
            ['Apa tujuan penilaian formatif?', 'Penilaian formatif bertujuan memantau perkembangan belajar, memberikan umpan balik agar mahasiswa memenuhi capaian pembelajaran, dan memperbaiki proses pembelajaran.', ['Akademik']],
            ['Apa tujuan penilaian sumatif?', 'Penilaian sumatif menilai pencapaian hasil belajar sebagai dasar penentuan kelulusan mata kuliah dan program studi.', ['Akademik']],
            ['Apa bentuk penilaian sumatif yang disebut panduan?', 'Bentuknya dapat berupa ujian tertulis, ujian lisan, penilaian proyek, penilaian uji kompetensi, dan bentuk sejenis.', ['Akademik']],
            ['Apa tujuan remedial?', 'Remedial memberi kesempatan memperbaiki hasil pembelajaran yang belum mencapai standar kompetensi minimal dan mendukung pembelajaran berkelanjutan.', ['Akademik']],
            ['Siapa yang dapat mengikuti remedial?', 'Peserta remedial adalah mahasiswa yang belum mencapai nilai minimal sesuai kebijakan program studi.', ['Akademik']],
            ['Mata kuliah apa yang dapat diremedial?', 'Panduan menyebut semua mata kuliah yang memiliki evaluasi hasil pembelajaran pada semester berjalan dapat menjadi mata kuliah remedial.', ['Akademik']],
            ['Berapa kali remedial dapat dilaksanakan?', 'Pelaksanaan proses remedial maksimum 1 kali.', ['Akademik']],
            ['Apakah nilai remedial dapat dibatasi?', 'Panduan menyebut maksimum nilai hasil remedial sesuai kebijakan program studi, misalnya maksimum nilai C.', ['Akademik']],
            ['Siapa yang mengatur pelaksanaan remedial?', 'Remedial dapat dilakukan oleh Tim Dosen/Dosen Pengampu, dengan persetujuan Ketua Program Studi/Wakil Dekan/Dekan sesuai ketentuan.', ['Akademik']],
            ['Bagaimana hasil remedial dilaporkan?', 'Hasil remedial diolah dan dilaporkan oleh Tim Dosen/Dosen Pengampu melalui my.ubaya.ac.id sesuai jadwal validasi nilai akhir semester.', ['Akademik', 'Administrasi Akademik']],
            ['Kapan UTS biasanya dilaksanakan?', 'UTS dapat dilaksanakan bersama-sama setelah minggu ke-7 perkuliahan.', ['Akademik']],
            ['Kapan UAS biasanya dilaksanakan?', 'UAS dapat dilaksanakan bersama-sama setelah minggu ke-14 perkuliahan.', ['Akademik']],
            ['Apa syarat mengikuti UTS?', 'Persyaratan UTS yang dicantumkan adalah terdaftar dalam presensi kuliah.', ['Akademik']],
            ['Apa syarat mengikuti UAS?', 'Persyaratan UAS yang dicantumkan adalah terdaftar dalam presensi kuliah dan memiliki kehadiran minimum sesuai kebijakan program studi.', ['Akademik']],
            ['Apa aturan umum saat mengikuti ujian?', 'Mahasiswa wajib menunjukkan kartu mahasiswa, berpakaian rapi dan sopan serta bersepatu, menempati tempat yang ditentukan, mengikuti petunjuk penyimpanan barang, dan melakukan presensi ujian.', ['Umum', 'Akademik', 'Administrasi Akademik']],
            ['Apa larangan saat ujian?', 'Larangan meliputi terlambat lebih dari 15 menit, meninggalkan ruang tanpa izin, mengganggu peserta, berbicara, pinjam-meminjam, menyontek, membuat catatan untuk kecurangan, dan membawa atau mengaktifkan alat komunikasi.', ['Umum', 'Akademik']],
            ['Apa sanksi yang dapat diberikan atas pelanggaran ujian?', 'Tindakan dapat berupa peringatan, dikeluarkan dan tidak diperkenankan mengikuti ujian, pengguguran hasil ETS/EAS, pengguguran seluruh mata kuliah semester, skorsing, atau pemecatan.', ['Umum', 'Akademik']],
            ['Bagaimana nilai akhir mata kuliah dinilai?', 'Nilai akhir (NA) merupakan gabungan komponen penilaian yang ditentukan sesuai capaian pembelajaran mata kuliah; NA dikonversi menjadi nilai huruf.', ['Akademik']],
            ['Nilai NA berapa yang mendapat A?', 'Panduan mencantumkan NA > 81 untuk nilai huruf A, bobot 4.', ['Akademik']],
            ['Nilai NA berapa yang mendapat AB?', 'Panduan mencantumkan 73 < NA < 81 untuk nilai huruf AB, bobot 3,5.', ['Akademik']],
            ['Nilai NA berapa yang mendapat B?', 'Panduan mencantumkan 66 < NA < 73 untuk nilai huruf B, bobot 3.', ['Akademik']],
            ['Nilai NA berapa yang mendapat BC?', 'Panduan mencantumkan 60 < NA < 66 untuk nilai huruf BC, bobot 2,5.', ['Akademik']],
            ['Nilai NA berapa yang mendapat C?', 'Panduan mencantumkan 55 < NA < 60 untuk nilai huruf C, bobot 2.', ['Akademik']],
            ['Nilai NA berapa yang mendapat D?', 'Panduan mencantumkan 40 < NA < 55 untuk nilai huruf D, bobot 1.', ['Akademik']],
            ['Nilai NA berapa yang mendapat E?', 'Panduan mencantumkan NA < 40 untuk nilai huruf E, bobot 0.', ['Akademik']],
            ['Jika mahasiswa mengulang mata kuliah, nilai mana yang diperhitungkan?', 'Jika mata kuliah diulang, nilai yang diperhitungkan adalah nilai terakhir.', ['Akademik']],
            ['Apa evaluasi studi mahasiswa?', 'Evaluasi keberhasilan studi ditentukan oleh IPS, IPK, dan jumlah SKS yang berhasil diselesaikan, dan dilakukan pada akhir semester, dua tahun pertama, dua tahun kedua, serta batas waktu studi.', ['Akademik']],
            ['Apa yang dimaksud BSS?', 'BSS adalah Berhenti Studi Sementara, status sementara ketika mahasiswa menghentikan studi sesuai prosedur dan ketentuan panduan.', ['Cuti Akademik', 'Administrasi Akademik']],
            ['Apa yang dimaksud MSS?', 'MSS adalah Mundur Studi Sementara, status sementara sesuai prosedur yang dijelaskan dalam panduan.', ['Cuti Akademik', 'Administrasi Akademik']],
            ['Apa itu BST?', 'BST adalah Berhenti Studi Tetap, yaitu status mahasiswa yang mengundurkan diri secara tetap sebelum menyelesaikan seluruh program studi.', ['Cuti Akademik', 'Administrasi Akademik']],
            ['Apa penyebab BST yang disebut dalam panduan?', 'BST dapat disebabkan tidak membayar UPP dua semester berturut-turut, mutasi, pindah perguruan tinggi lain, evaluasi studi, keinginan sendiri, atau tidak aktif.', ['Administrasi Akademik', 'Biaya Kuliah', 'Pindah Prodi']],
            ['Apa akibat tidak membayar UPP selama dua semester berturut-turut?', 'Mahasiswa dianggap mengundurkan diri dan dinyatakan BST, serta menerima surat keterangan pernah terdaftar dan transkrip akademik.', ['Administrasi Akademik', 'Biaya Kuliah', 'Transkrip Nilai', 'Surat Akademik']],
            ['Bagaimana mengajukan pindah ke perguruan tinggi lain?', 'Mahasiswa mengisi formulir permohonan pindah dan melengkapi lampiran melalui sistem my.ubaya.ac.id sesuai panduan.', ['Pindah Prodi', 'Administrasi Akademik', 'Layanan Mahasiswa']],
            ['Apa yang diterima mahasiswa yang BST karena pindah ke perguruan tinggi lain?', 'Mahasiswa menerima surat keterangan pindah dan transkrip akademik selama menjadi mahasiswa UBAYA.', ['Pindah Prodi', 'Surat Akademik', 'Transkrip Nilai', 'Administrasi Akademik']],
            ['Apa akibat BST karena evaluasi studi?', 'Mahasiswa yang tidak memenuhi syarat melanjutkan karena evaluasi studi dinyatakan BST dan menerima surat keterangan pernah terdaftar serta transkrip akademik.', ['Akademik', 'Surat Akademik', 'Transkrip Nilai', 'Administrasi Akademik']],
            ['Bagaimana BST atas keinginan sendiri diajukan?', 'Mahasiswa mengisi formulir yang tersedia melalui sistem my.ubaya.ac.id; keputusan diterbitkan oleh Rektor.', ['Administrasi Akademik', 'Layanan Mahasiswa']],
            ['Apa akibat mahasiswa tidak aktif selama 7 minggu sejak awal semester?', 'Mahasiswa dapat dinyatakan BST setelah pertimbangan fakultas, dengan syarat tidak memiliki tunggakan keuangan pada semester aktif terakhir.', ['Administrasi Akademik', 'Biaya Kuliah']],
            ['Apa ketentuan khusus jika mahasiswa baru tidak aktif selama 7 minggu pada semester pertamanya?', 'Panduan menyebut mahasiswa tersebut dianggap keluar mundur (KM) dan tidak mendapat surat keterangan ataupun transkrip akademik.', ['Administrasi Akademik', 'Transkrip Nilai']],
        ];

        // 1B. DIREKTORAT AKADEMIK (ADMIK): 127 FAQ Bagian V Layanan dan Fasilitas UBAYA
        $admikBab5RawRows = [
            // Layanan Sistem Informasi (14)
            ['Apa alamat email resmi yang diberikan kepada mahasiswa aktif UBAYA?', 'Mahasiswa aktif UBAYA memperoleh alamat email dengan format s[NRP]@student.ubaya.ac.id. Pedoman memberi contoh format s160815123@student.ubaya.ac.id.', ['Sistem Informasi', 'Layanan Mahasiswa', 'Umum']],
            ['Bagaimana cara login pertama kali ke Gooaya?', 'Akses https://gooaya.ubaya.ac.id. Menurut pedoman, username awal menggunakan format s[NRP] dan password awal menggunakan PIN mahasiswa.', ['Sistem Informasi', 'Layanan Mahasiswa', 'Umum']],
            ['Untuk apa email Gooaya digunakan?', 'Email mahasiswa digunakan sebagai sarana komunikasi resmi terkait kegiatan perkuliahan, administrasi akademik, dan kegiatan kemahasiswaan UBAYA. Mahasiswa diminta memeriksa email secara berkala.', ['Sistem Informasi', 'Layanan Mahasiswa', 'Akademik', 'Administrasi Akademik']],
            ['Bagaimana cara mengganti password Gooaya?', 'Pedoman mengarahkan mahasiswa untuk membuka my.ubaya.ac.id, lalu memilih menu Akun dan Ubah Password. Password awal disarankan segera diganti demi keamanan akun.', ['Sistem Informasi', 'Layanan Mahasiswa']],
            ['Saya lupa password akun UBAYA. Bagaimana cara mengatasinya?', 'Buka my.ubaya.ac.id sebelum login, kemudian pilih tautan Lupa Password. Pedoman juga mencantumkan tautan https://my.ubaya.ac.id/index.php/forgetpassword_formusername.', ['Sistem Informasi', 'Layanan Mahasiswa', 'Umum']],
            ['Apa yang harus dilakukan jika akun Gooaya tersuspend?', 'Pedoman mengarahkan pengguna ke halaman bantuan Google untuk akun yang ditangguhkan: https://support.google.com/accounts/contact/suspended. Ikuti petunjuk pemulihan yang tersedia pada halaman tersebut.', ['Sistem Informasi', 'Layanan Mahasiswa']],
            ['Apa fungsi portal myUBAYA?', 'myUBAYA merupakan portal web yang dapat diakses civitas akademika. Portal ini menyediakan akses ke berbagai informasi dan layanan akademik maupun administrasi universitas.', ['Sistem Informasi', 'Layanan Mahasiswa', 'Administrasi Akademik', 'Umum']],
            ['Informasi apa saja yang dapat dilihat mahasiswa melalui myUBAYA?', 'Pedoman menyebutkan data nilai transkrip, Kartu Studi (KS), pembayaran USP/UPP, informasi buku yang dipinjam, skorsing buku, pemesanan pinjam buku, kewajiban mahasiswa, dan pendaftaran KRS online.', ['Sistem Informasi', 'KRS', 'Transkrip Nilai', 'Biaya Kuliah', 'Perpustakaan']],
            ['Untuk masalah apa mahasiswa dapat menghubungi Helpdesk SIM?', 'Helpdesk SIM menangani pertanyaan, pelayanan, dan dukungan teknis terkait aplikasi atau produk yang digunakan civitas akademika. Cakupannya antara lain myUBAYA, SISKA, SINTA, keluhan software, Gooaya, Microsoft 365, Azure, jaringan, dan telepon.', ['Sistem Informasi', 'Layanan Mahasiswa', 'Fasilitas Kampus']],
            ['Bagaimana cara menghubungi Helpdesk SIM UBAYA?', 'Pedoman mencantumkan email adm_sim@unit.ubaya.ac.id, telepon ekstensi 3000, dan WhatsApp Hotline 0821 222 111 31.', ['Sistem Informasi', 'Layanan Mahasiswa', 'Umum']],
            ['Bagaimana cara menggunakan Wi-Fi kampus UBAYA?', 'Pilih jaringan Wi-Fi bernama Ubaya Hotspot. Setelah terhubung, login menggunakan snrp dan PIN mahasiswa sebagaimana dijelaskan dalam pedoman.', ['Sistem Informasi', 'Fasilitas Kampus', 'Layanan Mahasiswa', 'Umum']],
            ['Apa itu Microsoft Azure UBAYA dan siapa yang dapat memanfaatkannya?', 'Pedoman menjelaskan Microsoft Azure sebagai program kerja sama UBAYA dan Microsoft yang menyediakan fasilitas produk Microsoft berlisensi secara gratis bagi mahasiswa aktif UBAYA. Dokumen mencantumkan akses https://imagine.ubaya.ac.id.', ['Sistem Informasi', 'Fasilitas Kampus', 'Layanan Mahasiswa']],
            ['Bagaimana cara mengaktifkan Office 365 Education?', 'Mahasiswa aktif dapat mendaftar Office 365 Education melalui myUBAYA pada menu/tautan akun software: https://my.ubaya.ac.id/index.php/akunsoftware_list. Pedoman menyebut Word, Excel, PowerPoint, Outlook, dan OneNote sebagai aplikasi yang tersedia.', ['Sistem Informasi', 'Fasilitas Kampus', 'Layanan Mahasiswa']],
            ['Di mana panduan presensi mahasiswa dapat ditemukan?', 'Panduan instalasi, panduan penggunaan untuk mahasiswa, dan video panduan presensi dapat dilihat melalui https://sim.ubaya.ac.id/mahasiswa/.', ['Sistem Informasi', 'Akademik', 'Layanan Mahasiswa']],

            // Layanan Keuangan (26)
            ['Apa saja komponen biaya studi mahasiswa UBAYA?', 'Pedoman menyebut dua komponen utama biaya studi, yaitu Uang Sumbangan Pendidikan (USP) dan Uang Penyelenggaraan Pendidikan (UPP). Biaya khusus tertentu, misalnya parkir kendaraan, dapat dikenakan sesuai fasilitas yang digunakan.', ['Biaya Kuliah', 'Administrasi Akademik', 'Umum']],
            ['Apa yang dimaksud dengan USP?', 'USP adalah sumbangan dari mahasiswa baru yang diterima pada program studi di UBAYA. Besarnya ditetapkan berdasarkan nilai TPA; bagi mahasiswa yang diterima melalui jalur tertentu, pedoman menyebut penetapan berdasarkan nilai studi SMA/SMK.', ['Biaya Kuliah', 'Administrasi Akademik']],
            ['Apakah USP dapat dibayar secara angsuran?', 'Ya. Pedoman menyebut USP dapat diangsur sebanyak lima kali.', ['Biaya Kuliah', 'Administrasi Akademik']],
            ['Apa yang dimaksud dengan UPP?', 'UPP adalah biaya yang dibebankan kepada mahasiswa untuk menunjang penyelenggaraan pendidikan setiap semester selama mahasiswa masih terdaftar di program studi UBAYA, kecuali mahasiswa berstatus BSS.', ['Biaya Kuliah', 'Administrasi Akademik', 'Cuti Akademik']],
            ['Bagaimana pilihan pembayaran UPP?', 'UPP dapat dibayar lunas atau secara angsuran. Pedoman menyebut skema angsuran UPP terbagi menjadi lima kali sesuai jadwal yang ditetapkan.', ['Biaya Kuliah', 'Administrasi Akademik']],
            ['Fasilitas apa saja yang sudah termasuk dalam UPP menurut pedoman?', 'Pedoman mencantumkan fasilitas akademik seperti perkuliahan, bimbingan akademik, praktikum, perpustakaan, UTS, UAS, bimbingan dan ujian skripsi/tugas akhir, serta layanan pemakaian komputer. Fasilitas non-akademik yang disebut antara lain kemahasiswaan, bimbingan dan konseling, olahraga dan kesenian, asuransi kecelakaan, Warta UBAYA, internet, dan layanan administrasi.', ['Biaya Kuliah', 'Fasilitas Kampus', 'Layanan Mahasiswa', 'Praktikum', 'Tugas Akhir']],
            ['Apakah biaya penelitian atau kebutuhan skripsi sudah termasuk UPP?', 'Tidak. Pedoman menyebut biaya yang muncul terkait kegiatan skripsi, seperti survei, alat dan bahan, serta fotokopi, tidak termasuk dalam UPP.', ['Biaya Kuliah', 'Tugas Akhir']],
            ['Bagaimana ketentuan UPP jika mahasiswa melewati masa studi normal?', 'Pedoman menyatakan UPP diberlakukan secara berjenjang mengikuti UPP mahasiswa angkatan berikutnya apabila mahasiswa belum menyelesaikan studi setelah masa normal. Contoh dalam dokumen: untuk masa studi normal delapan semester, UPP semester IX dan X mengikuti UPP angkatan T+1; bila belum selesai setelah semester X, mengikuti UPP angkatan T+2, dan seterusnya.', ['Biaya Kuliah', 'Akademik', 'Administrasi Akademik']],
            ['Apa itu BPPP?', 'BPPP adalah biaya yang dikenakan kepada mahasiswa yang mengikuti atau mendaftar perkuliahan perbaikan. Besarnya ditentukan oleh Rektor dan waktu pelaksanaannya tercantum dalam kalender akademik.', ['Biaya Kuliah', 'Akademik', 'Administrasi Akademik']],
            ['Berapa UPP mahasiswa yang sudah menyelesaikan skripsi tetapi masih mengambil mata kuliah?', 'Menurut pedoman, jika mahasiswa sudah menyelesaikan skripsi/tugas akhir tetapi masih mengambil satu mata kuliah, UPP ditetapkan 20% dari ketentuan UPP yang berlaku; dua mata kuliah 35%; dan tiga mata kuliah 50%.', ['Biaya Kuliah', 'Tugas Akhir', 'Akademik']],
            ['Berapa UPP jika mahasiswa hanya tinggal menyelesaikan skripsi atau tugas akhir?', 'Pedoman menyebut UPP ditetapkan sebesar 60% dari ketentuan UPP yang berlaku bagi mahasiswa yang tinggal menyelesaikan skripsi atau tugas akhir.', ['Biaya Kuliah', 'Tugas Akhir', 'Akademik']],
            ['Bagaimana mekanisme pembayaran USP dan UPP secara angsuran?', 'Pedoman menjelaskan bahwa mahasiswa baru membuka rekening tabungan di Kampus UBAYA untuk pembayaran USP dan UPP. Pembayaran dilakukan dengan menabung ke rekening mahasiswa, kemudian dana didebet otomatis sesuai jadwal yang telah ditentukan.', ['Biaya Kuliah', 'Administrasi Akademik', 'Layanan Mahasiswa']],
            ['Kapan angsuran pertama USP harus dibayar?', 'Pedoman menyebut pembayaran angsuran pertama USP merupakan salah satu syarat daftar ulang sebagai mahasiswa UBAYA.', ['Biaya Kuliah', 'Administrasi Akademik']],
            ['Bagaimana jika mahasiswa ingin membayar USP atau UPP secara lunas?', 'Pedoman menyebut pembayaran lunas USP dilakukan pada saat penerimaan mahasiswa baru dan dapat dilakukan melalui BCA atau BRI Virtual Account. Pembayaran lunas UPP dilakukan menjelang masa perencanaan studi pada awal semester, mengikuti kalender akademik.', ['Biaya Kuliah', 'Rencana Studi', 'Administrasi Akademik']],
            ['Dalam kondisi apa pengembalian USP atau UPP dapat dilakukan?', 'Pedoman menyebut beberapa kondisi, antara lain mahasiswa mengundurkan diri, BSS, MSS, mutasi/pindah program studi, terkena evaluasi studi, atau lulus sehingga terdapat selisih pembayaran.', ['Biaya Kuliah', 'Cuti Akademik', 'Pindah Prodi', 'Administrasi Akademik']],
            ['Bagaimana pengembalian USP dan UPP bagi mahasiswa baru yang mengundurkan diri?', 'Menurut pedoman, mahasiswa baru yang mengundurkan diri sebelum batas waktu yang ditentukan UBAYA berhak memperoleh pengembalian USP dan UPP yang telah dibayarkan setelah dikurangi 50% dari USP yang telah ditetapkan.', ['Biaya Kuliah', 'Administrasi Akademik']],
            ['Apakah mahasiswa BSS dapat menerima pengembalian UPP?', 'Ya. Pedoman menyatakan mahasiswa BSS yang terlanjur membayar UPP dapat menerima pengembalian UPP.', ['Biaya Kuliah', 'Cuti Akademik', 'Administrasi Akademik']],
            ['Bagaimana penghitungan pengembalian UPP bagi mahasiswa MSS?', 'Pedoman menyatakan mahasiswa MSS hanya membayar UPP sampai bulan diterimanya surat permohonan MSS. Jika terdapat kelebihan pembayaran, selisih tersebut dapat dikembalikan. Dokumen memberikan contoh penghitungan pada halaman 8.', ['Biaya Kuliah', 'Cuti Akademik', 'Administrasi Akademik']],
            ['Apa yang harus dilakukan jika mahasiswa pindah program studi dan masih memiliki kelebihan pembayaran UPP?', 'Pedoman menyebut mahasiswa perlu melunasi UPP pada program studi lama terlebih dahulu, kemudian menyelesaikan pembayaran USP dan UPP untuk program studi baru. Jika terdapat UPP program lama yang terlanjur dibayar, mahasiswa berhak menerima pengembalian sesuai ketentuan.', ['Biaya Kuliah', 'Pindah Prodi', 'Administrasi Akademik']],
            ['Apakah UPP dapat dikembalikan jika mahasiswa terkena evaluasi studi?', 'Pedoman menyatakan mahasiswa yang terkena evaluasi studi tetapi telah terlanjur membayar UPP berhak menerima pengembalian UPP.', ['Biaya Kuliah', 'Akademik', 'Administrasi Akademik']],
            ['Bagaimana pengembalian UPP bagi mahasiswa yang sudah lulus?', 'Kelulusan dinyatakan dengan surat keputusan atau keterangan lulus dari Fakultas/Politeknik UBAYA. Jika pembayaran UPP melebihi jumlah yang seharusnya dibayar, mahasiswa berhak menerima pengembalian selisih sesuai ketentuan.', ['Biaya Kuliah', 'Yudisium', 'Administrasi Akademik']],
            ['Berapa biaya administrasi keterlambatan angsuran USP/UPP menurut pedoman?', 'Untuk keterlambatan angsuran kedua dan seterusnya, pedoman mencantumkan biaya administrasi sebesar Rp75.000 untuk Politeknik, Rp150.000 untuk program S-1, dan Rp300.000 untuk Fakultas Kedokteran.', ['Biaya Kuliah', 'Administrasi Akademik', 'Politeknik Ubaya', 'Fakultas Kedokteran']],
            ['Berapa denda jika pembayaran UPP belum lunas sampai batas akhir pembayaran?', 'Pedoman mencantumkan denda tambahan sebesar Rp250.000 untuk Politeknik, Rp500.000 untuk program S-1, dan Rp1.000.000 untuk Fakultas Kedokteran, di luar denda yang telah dikenakan sebelumnya.', ['Biaya Kuliah', 'Administrasi Akademik', 'Politeknik Ubaya', 'Fakultas Kedokteran']],
            ['Apa akibat jika tunggakan USP atau UPP tidak diselesaikan sampai akhir semester?', 'Menurut pedoman, mahasiswa yang tidak menyelesaikan masalah keterlambatan pembayaran USP dan/atau UPP sampai akhir semester tidak memperoleh Kartu Hasil Studi (KHS) dan tidak dapat melanjutkan studi pada semester berikutnya.', ['Biaya Kuliah', 'Transkrip Nilai', 'Administrasi Akademik']],
            ['Mengapa autodebet angsuran dari rekening mahasiswa bisa gagal?', 'Pedoman menyebut beberapa penyebab: saldo berada di bawah saldo minimum bank, mahasiswa membuka rekening baru tetapi tidak melaporkannya ke Bagian Keuangan sehingga rekening belum terdaftar di UBAYA, atau rekening ditutup bank karena tidak aktif.', ['Biaya Kuliah', 'Administrasi Akademik', 'Layanan Mahasiswa']],
            ['Bagaimana mahasiswa disarankan memantau pembayaran USP dan UPP?', 'Pedoman menghimbau mahasiswa untuk mengaktifkan Klik BCA dan mengontrol pembayaran melalui myUBAYA.', ['Biaya Kuliah', 'Sistem Informasi', 'Layanan Mahasiswa']],

            // Kewirausahaan dan Inkubasi Bisnis (7)
            ['Apa fungsi Ubaya Innovaction Hub (UIH)?', 'UIH merupakan hub yang menghubungkan dan memfasilitasi kegiatan kewirausahaan dan inovasi di UBAYA. UIH juga menjalin kemitraan dengan pihak eksternal seperti perusahaan, startup, masyarakat, lembaga pemerintah, dan LSM.', ['Kewirausahaan', 'Fasilitas Kampus', 'Layanan Mahasiswa']],
            ['Divisi apa saja yang terdapat dalam UIH?', 'Pedoman menyebut empat divisi: Center for Industrial Innovation and Entrepreneurship Studies; Inkubator dan Akselerator Bisnis; Legal dan Kekayaan Intelektual; serta Kemitraan dan Pengembangan Pasar.', ['Kewirausahaan', 'Fasilitas Kampus']],
            ['Apa tugas Center for Industrial Innovation and Entrepreneurship Studies?', 'Divisi ini bertugas mengembangkan dan mengimplementasikan kurikulum kewirausahaan dan inovasi.', ['Kewirausahaan', 'Akademik']],
            ['Apa layanan Inkubator dan Akselerator Bisnis UIH?', 'Pedoman menyebut divisi Inkubator dan Akselerator Bisnis menyelenggarakan program rutin mentoring dan coaching untuk startup enthusiast.', ['Kewirausahaan', 'Layanan Mahasiswa', 'Magang MBKM']],
            ['Apa layanan divisi Legal dan Kekayaan Intelektual UIH?', 'Divisi Legal dan Kekayaan Intelektual memberikan layanan pengurusan Hak Kekayaan Intelektual (HKI).', ['Kewirausahaan', 'Layanan Mahasiswa']],
            ['Apa fokus divisi Kemitraan dan Pengembangan Pasar UIH?', 'Divisi ini berfokus membangun dan memelihara kerja sama dengan berbagai pihak.', ['Kewirausahaan', 'Karir & Alumni']],
            ['Apa arti filosofi LOVE yang digunakan UIH?', 'LOVE merupakan singkatan dari Local Wisdom, Omniconnectivity, Virtue, dan Ecological Harmony. Pedoman mengaitkannya dengan kearifan lokal, keterhubungan universal, welas asih/kepedulian, serta keselarasan lingkungan.', ['Kewirausahaan', 'Umum']],

            // Layanan Perpustakaan (47)
            ['Apa peran perpustakaan UBAYA bagi kegiatan perguruan tinggi?', 'Perpustakaan merupakan unsur penunjang perguruan tinggi yang berperan mendukung pelaksanaan Tri Dharma Perguruan Tinggi, yaitu pendidikan dan pengajaran, penelitian, serta pengabdian kepada masyarakat.', ['Perpustakaan', 'Fasilitas Kampus', 'Umum']],
            ['Apa tugas utama perpustakaan perguruan tinggi menurut pedoman?', 'Pedoman menyebut tugas perpustakaan meliputi mengembangkan koleksi, mengolah dan melestarikan bahan pustaka, memberikan layanan informasi kepada masyarakat perguruan tinggi, serta mengelola administrasi dan organisasi perpustakaan.', ['Perpustakaan', 'Fasilitas Kampus']],
            ['Apa saja fungsi perpustakaan UBAYA?', 'Pedoman menjelaskan fungsi edukasi, informasi, riset, dokumentasi, rekreasi, dan deposit karya/pengetahuan yang dihasilkan sivitas akademika.', ['Perpustakaan', 'Fasilitas Kampus']],
            ['Apa yang dilayani oleh bagian informasi perpustakaan?', 'Bagian layanan informasi memberikan informasi umum mengenai koleksi dan jenis koleksi, serta cara menemukan informasi yang tersedia di dalam maupun di luar perpustakaan.', ['Perpustakaan', 'Layanan Mahasiswa']],
            ['Apa yang dimaksud dengan layanan sirkulasi perpustakaan?', 'Layanan sirkulasi menangani peminjaman buku untuk dibawa pulang, pengembalian, perpanjangan, dan pemesanan buku. Pedoman menyebut pemesanan serta perpanjangan dapat dilakukan langsung atau secara online.', ['Perpustakaan', 'Layanan Mahasiswa']],
            ['Di mana koleksi perpustakaan UBAYA berada?', 'Pedoman menyebut koleksi berada di lantai III dan IV gedung perpustakaan Kampus Tenggilis serta di Perpustakaan Kampus Ngagel lantai I.', ['Perpustakaan', 'Fasilitas Kampus']],
            ['Di mana koleksi pascasarjana ditempatkan?', 'Koleksi pascasarjana berada di lantai III-a gedung perpustakaan Kampus Tenggilis.', ['Perpustakaan', 'Fasilitas Kampus']],
            ['Di mana koleksi referensi dan layanan penelusuran artikel jurnal berada?', 'Menurut pedoman, koleksi referensi seperti kamus, handbook, dan ensiklopedia berada di lantai V-B. Layanan informasi penelusuran artikel jurnal berada di lantai II.', ['Perpustakaan', 'Fasilitas Kampus']],
            ['Apa yang termasuk koleksi khusus perpustakaan?', 'Layanan koleksi khusus mencakup koleksi yang diterbitkan secara terbatas, seperti tesis, laporan penelitian, dan makalah. Pedoman menempatkannya di lantai III-a.', ['Perpustakaan', 'Tugas Akhir']],
            ['Apa layanan jurnal dan majalah di perpustakaan?', 'Layanan ini menyediakan koleksi jurnal dan majalah tercetak serta membantu penelusuran informasi artikel dari jurnal dan majalah.', ['Perpustakaan', 'Layanan Mahasiswa']],
            ['Apa saja yang termasuk layanan audio visual dan internet?', 'Pedoman menyebut layanan pemanfaatan koleksi audio visual seperti kaset, laserdisc, CD-ROM, penelusuran informasi melalui internet, e-book yang dilanggan perpustakaan, dan penggunaan multimedia di ruang mini theatre. Layanan tersebut disebut berada di lantai IV-B gedung perpustakaan Kampus Tenggilis.', ['Perpustakaan', 'Fasilitas Kampus']],
            ['Apa itu Pusdokham di perpustakaan UBAYA?', 'Pusat Dokumentasi Hak Asasi Manusia (Pusdokham) menyediakan informasi bidang hak asasi manusia pada lingkup regional, nasional, dan internasional. Pedoman menyebut kerja sama dengan Komnas HAM dan lembaga HAM internasional, serta lokasi layanan di lantai IV-A gedung perpustakaan Kampus Tenggilis.', ['Perpustakaan', 'Fasilitas Kampus', 'Fakultas Hukum']],
            ['Apa fungsi layanan peminjaman loker di perpustakaan?', 'Layanan loker digunakan untuk menitipkan barang yang tidak diperlukan saat menggunakan fasilitas perpustakaan, seperti tas, jaket, atau map.', ['Perpustakaan', 'Fasilitas Kampus']],
            ['Apa ketentuan penggunaan loker perpustakaan?', 'Loker hanya digunakan oleh pengunjung yang sedang berada di perpustakaan. Kunci tidak boleh dibawa keluar perpustakaan, dan pengguna bertanggung jawab atas kunci serta barang yang dititipkan. Waktu penggunaan mengikuti jam layanan perpustakaan.', ['Perpustakaan', 'Fasilitas Kampus']],
            ['Identitas apa yang perlu diserahkan untuk menggunakan loker?', 'Pedoman menyebut pengguna menyerahkan kartu identitas berupa KTP, SIM, atau KTM untuk menggunakan kunci loker.', ['Perpustakaan', 'Fasilitas Kampus', 'Layanan Mahasiswa']],
            ['Apakah mahasiswa UBAYA harus mendaftar untuk menjadi anggota perpustakaan?', 'Pedoman menyatakan sivitas akademika secara langsung menjadi anggota perpustakaan. Mahasiswa dihimbau mengikuti kegiatan literasi informasi agar mengenal layanan dan fasilitas perpustakaan.', ['Perpustakaan', 'Layanan Mahasiswa', 'Umum']],
            ['Bagaimana masyarakat umum dapat menjadi anggota Peminat Pustaka UBAYA?', 'Peminat Pustaka ditujukan bagi masyarakat umum, lingkungan bisnis, dan profesi lain. Pedoman mengarahkan pengguna melihat ketentuan keanggotaan pada http://elib.ubaya.ac.id/lib/layanan/keanggotaan/ dan menghubungi layanan administrasi perpustakaan di lantai II.', ['Perpustakaan', 'Umum']],
            ['Kapan perpustakaan UBAYA buka menurut pedoman?', 'Jadwal yang tercantum adalah Senin-Jumat pukul 08.15-19.00 WIB dan Sabtu pukul 08.15-11.30 WIB. Jam operasional dapat berubah, sehingga perlu dikonfirmasi sebelum berkunjung.', ['Perpustakaan', 'Fasilitas Kampus', 'Umum']],
            ['Bagaimana cara menghubungi perpustakaan UBAYA?', 'Pedoman mencantumkan telepon 031-2981340, email pustaka2@unit.ubaya.ac.id, WhatsApp +6285157571362, Instagram @ubayalibrary, dan Facebook ubayalibrary.', ['Perpustakaan', 'Layanan Mahasiswa', 'Umum']],
            ['Bagaimana cara mencari posisi atau ketersediaan buku di perpustakaan?', 'Bagan pencarian pada pedoman menjelaskan bahwa mahasiswa dapat mencari melalui komputer OPAC di perpustakaan atau katalog online digilib.ubaya.ac.id. Jika mengetahui posisi buku dan statusnya tersedia, mahasiswa dapat menuju rak buku.', ['Perpustakaan', 'Sistem Informasi', 'Layanan Mahasiswa']],
            ['Apa yang dilakukan jika buku yang dicari tidak tersedia?', 'Bagan pencarian koleksi pada pedoman mengarahkan mahasiswa untuk melakukan pemesanan, baik dengan datang langsung ke petugas maupun secara online.', ['Perpustakaan', 'Layanan Mahasiswa']],
            ['Apa syarat dasar peminjaman buku oleh mahasiswa?', 'Bagan layanan peminjaman menyebut syarat peminjaman adalah mahasiswa berstatus aktif dan tidak sedang dalam masa skorsing.', ['Perpustakaan', 'Layanan Mahasiswa']],
            ['Berapa jumlah dan lama peminjaman buku untuk mahasiswa secara umum?', 'Pedoman menyebut mahasiswa secara umum dapat meminjam tujuh buku dengan jangka waktu satu bulan.', ['Perpustakaan', 'Layanan Mahasiswa']],
            ['Berapa buku yang dapat dipinjam mahasiswa yang sedang menyusun tugas akhir?', 'Mahasiswa yang sedang menyusun tugas akhir dapat meminjam sepuluh judul buku dengan jangka waktu satu minggu menurut pedoman.', ['Perpustakaan', 'Tugas Akhir', 'Layanan Mahasiswa']],
            ['Apa perbedaan buku berlabel merah dan berlabel hitam?', 'Buku berlabel merah hanya dapat dibaca di ruang baca, referensi, atau diskusi dan tidak boleh dibawa pulang kecuali mendapat izin Direktur Perpustakaan. Buku berlabel hitam dapat dibaca di ruang baca/diskusi atau dipinjam untuk dibawa keluar perpustakaan.', ['Perpustakaan', 'Fasilitas Kampus']],
            ['Apa syarat untuk memperpanjang masa peminjaman buku?', 'Perpanjangan diperbolehkan jika buku belum dipesan oleh pembaca/peminjam lain dan masa peminjaman belum terlambat. Perpanjangan diberikan untuk satu periode peminjaman berikutnya.', ['Perpustakaan', 'Layanan Mahasiswa']],
            ['Berapa kali peminjaman buku dapat diperpanjang?', 'Pedoman menyebut perpanjangan dapat dilakukan sebanyak empat kali, sepanjang syarat perpanjangan terpenuhi.', ['Perpustakaan', 'Layanan Mahasiswa']],
            ['Bagaimana cara memperpanjang peminjaman buku?', 'Pedoman menyebut dua cara: datang langsung ke perpustakaan dengan membawa buku ke bagian peminjaman, atau memperpanjang secara online melalui situs http://digilib.ubaya.ac.id/.', ['Perpustakaan', 'Sistem Informasi', 'Layanan Mahasiswa']],
            ['Bagaimana cara melakukan perpanjangan buku secara online?', 'Bagan perpanjangan online mengarahkan mahasiswa login ke https://digilib.ubaya.ac.id menggunakan NRP dan password myUBAYA, lalu membuka fitur Laporan Peminjaman. Buku yang sudah terlambat atau sedang terkena ketentuan tertentu tidak dapat diperpanjang otomatis.', ['Perpustakaan', 'Sistem Informasi', 'Layanan Mahasiswa']],
            ['Apakah pemesanan buku secara online dapat dilakukan untuk semua buku?', 'Catatan pada bagan pemesanan menyebut pemesanan buku/order online hanya dapat dilakukan untuk buku yang sedang dipinjam.', ['Perpustakaan', 'Sistem Informasi']],
            ['Bagaimana proses pengembalian buku perpustakaan?', 'Mahasiswa menyerahkan buku kepada petugas di counter layanan sirkulasi. Petugas memeriksa kondisi dan kelengkapan buku, kemudian memproses pengembalian apabila memenuhi ketentuan.', ['Perpustakaan', 'Layanan Mahasiswa']],
            ['Apa sanksi keterlambatan pengembalian buku selama 1-3 hari?', 'Pedoman menyebut keterlambatan satu sampai tiga hari mendapat peringatan dan peminjam tidak diperkenankan meminjam buku selama satu bulan.', ['Perpustakaan', 'Administrasi Akademik']],
            ['Apa sanksi keterlambatan pengembalian buku selama 4-6 hari?', 'Pedoman menyebut keterlambatan empat sampai enam hari mendapat peringatan dan peminjam tidak diperkenankan meminjam buku selama dua bulan.', ['Perpustakaan', 'Administrasi Akademik']],
            ['Apa yang harus dilakukan jika buku perpustakaan rusak?', 'Jika kerusakan masih dapat diperbaiki, peminjam harus mengganti biaya perbaikan. Jika kerusakan tidak dapat diperbaiki, peminjam harus mengganti dengan buku baru; apabila buku sudah tidak diterbitkan, penggantian mengikuti ketentuan buku hilang.', ['Perpustakaan', 'Administrasi Akademik']],
            ['Apa ketentuan jika mahasiswa menghilangkan buku perpustakaan?', 'Peminjam diwajibkan mengganti dengan buku yang sama dan asli, bukan fotokopi, replika, atau bajakan. Jika buku sudah tidak diterbitkan kembali, penggantian dilakukan dengan buku yang memiliki subjek sama.', ['Perpustakaan', 'Administrasi Akademik']],
            ['Siapa yang perlu mengurus layanan bebas pinjam perpustakaan?', 'Pedoman menyebut bebas pinjam diperlukan untuk keperluan Berhenti Studi Sementara (BSS), Mundur Studi Sementara (MSS), Berhenti Studi Tetap (BST), dan kelulusan sebagai persyaratan akademik fakultas.', ['Perpustakaan', 'Cuti Akademik', 'Yudisium', 'Administrasi Akademik']],
            ['Bagaimana cara mengajukan surat bebas pinjam perpustakaan?', 'Pastikan tidak memiliki pinjaman buku, lalu ajukan melalui myUBAYA: pilih fitur Perpus, pilih Bebas Pustaka, pilih Bebas Pustaka Baru, dan lengkapi formulir online. Petugas akan melakukan verifikasi; surat tersedia di myUBAYA untuk dicetak mandiri.', ['Perpustakaan', 'Surat Akademik', 'Sistem Informasi', 'Layanan Mahasiswa']],
            ['Karya ilmiah apa saja yang wajib diserahkan ke perpustakaan?', 'Pedoman mencantumkan Laporan Akhir, Skripsi, Tesis, Laporan Kerja Praktek, serta karya ilmiah mahasiswa yang meraih juara I sampai III pada tingkat universitas, regional, nasional, atau internasional.', ['Perpustakaan', 'Tugas Akhir', 'Kerja Praktik', 'Prestasi & Lomba']],
            ['Bagaimana ketentuan bentuk penyerahan karya ilmiah ke perpustakaan?', 'Pedoman menyebut karya ilmiah diserahkan dalam bentuk softcopy. Laporan kerja praktek juga disebut perlu diserahkan dalam bentuk cetak.', ['Perpustakaan', 'Tugas Akhir', 'Kerja Praktik']],
            ['Bagaimana cara mahasiswa melakukan unggah mandiri skripsi atau laporan akhir?', 'Pedoman mengarahkan mahasiswa mengunggah file melalui website perpustakaan http://digilib.ubaya.ac.id/. Mahasiswa perlu terdaftar dengan status TA pada database perpustakaan. Jika belum terdaftar, hubungi petugas perpustakaan bagian sirkulasi.', ['Perpustakaan', 'Tugas Akhir', 'Sistem Informasi']],
            ['Apa saja yang perlu diperhatikan sebelum mengunggah karya ilmiah?', 'File yang diunggah harus sesuai dengan data fakultas/program studi. Data judul tugas akhir dan nama pembimbing diambil otomatis; jika ada revisi setelah sidang, perbaikan perlu dilakukan melalui admin fakultas/program studi sebelum unggah.', ['Perpustakaan', 'Tugas Akhir', 'Administrasi Akademik']],
            ['Berapa ukuran maksimal file unggah mandiri karya ilmiah?', 'Pedoman menetapkan ukuran total keseluruhan file yang diunggah maksimal 10 MB.', ['Perpustakaan', 'Tugas Akhir']],
            ['Bagaimana mahasiswa mendapatkan surat setelah unggah mandiri diverifikasi?', 'Setelah file diverifikasi petugas perpustakaan, mahasiswa dapat mengunduh dan mencetak sendiri surat bukti unggah mandiri.', ['Perpustakaan', 'Surat Akademik', 'Tugas Akhir']],
            ['Bagaimana cara menggunakan layanan pengecekan similarity Turnitin?', 'Pedoman menyebut mahasiswa perlu mendaftar secara online melalui website perpustakaan. Setelah itu mahasiswa menerima email berisi Class ID dan password untuk login dan mengunggah file, lalu dapat mengunduh hasil pengecekan.', ['Perpustakaan', 'Tugas Akhir', 'Layanan Mahasiswa']],
            ['Apa alamat website untuk pengecekan similarity yang dicantumkan pedoman?', 'Pedoman mencantumkan alamat http://turnitin.com/ untuk pengecekan tingkat kemiripan karya ilmiah.', ['Perpustakaan', 'Tugas Akhir']],
            ['Apa itu Calyptra dan bagaimana pembagian rumpun jurnalnya?', 'Pedoman menyebut publikasi artikel jurnal tugas akhir dikelompokkan menjadi Calyptra Sosial dan Humaniora; Calyptra Sains dan Teknologi; serta Calyptra Kesehatan dan Kedokteran. Pembagian bidang ilmu dijelaskan pada bagian publikasi jurnal di dokumen.', ['Perpustakaan', 'Tugas Akhir', 'Akademik']],
            ['Apakah ketentuan layanan perpustakaan selama pandemi dalam pedoman otomatis berlaku sekarang?', 'Tidak dapat dipastikan dari dokumen ini. Bagian 5.9.5 secara khusus berjudul layanan perpustakaan selama pandemi dan memuat ketentuan seperti masker, pemindaian aplikasi, pemeriksaan suhu, serta prosedur layanan online. Ketentuan tersebut perlu dikonfirmasi kembali sebelum dianggap berlaku.', ['Perpustakaan', 'Layanan Mahasiswa']],

            // Layanan Pusat Bahasa (7)
            ['Apa fungsi Ubaya Language Center (ULC)?', 'ULC berfungsi meningkatkan kemampuan bahasa asing, mempersiapkan peserta menghadapi tes bahasa asing, menyediakan layanan tes bahasa, serta layanan penerjemahan dan proofreading.', ['Pusat Bahasa', 'Fasilitas Kampus', 'Layanan Mahasiswa']],
            ['Siapa yang dapat memanfaatkan layanan ULC?', 'Pedoman menyebut layanan ULC ditujukan bagi mahasiswa, dosen, karyawan non-dosen, alumni, keluarga besar UBAYA, dan masyarakat umum.', ['Pusat Bahasa', 'Layanan Mahasiswa', 'Umum']],
            ['Bahasa apa saja yang disediakan dalam kursus ULC?', 'Pedoman mencantumkan kursus bahasa Inggris, Mandarin, Jepang, Prancis, Jerman, Belanda, serta Bahasa Indonesia untuk Penutur Asing (BIPA).', ['Pusat Bahasa', 'Fasilitas Kampus']],
            ['Kelas bahasa Inggris apa saja yang ditawarkan ULC?', 'Kursus bahasa Inggris yang disebutkan meliputi Communicative English, Grammar, Business English, English Paper Writing, dan English Presentation. ULC juga menerima kelas yang disesuaikan dengan kebutuhan peserta.', ['Pusat Bahasa', 'Layanan Mahasiswa']],
            ['Apakah ULC menyediakan kursus bahasa yang disesuaikan dengan kebutuhan peserta?', 'Ya. Pedoman menyebut ULC menerima kelas bahasa Inggris customized, misalnya untuk kebutuhan administrasi kantor atau presentasi. Kursus Mandarin juga dapat diarahkan untuk kebutuhan bisnis atau tujuan tertentu seperti wisata dan restoran.', ['Pusat Bahasa', 'Layanan Mahasiswa']],
            ['Tes bahasa apa saja yang dapat dipersiapkan melalui ULC?', 'Pedoman mencantumkan persiapan tes bahasa Inggris PBT, iBT, IELTS, TOEIC, dan English Score; bahasa Korea KLPT; bahasa Jepang JLPT; bahasa Prancis DELF/DALF; serta bahasa Mandarin HSK.', ['Pusat Bahasa', 'Yudisium', 'Layanan Mahasiswa']],
            ['Bagaimana cara menghubungi atau mengunjungi ULC UBAYA?', 'Pedoman mengarahkan pengguna datang ke Gedung FG lantai 2 atau menghubungi telepon (031) 2981388, HP 085733011417, email ulc@unit.ubaya.ac.id, dan Instagram ulcubaya.', ['Pusat Bahasa', 'Layanan Mahasiswa', 'Umum']],

            // Layanan Kesehatan (3)
            ['Apa tujuan Klinik Medis Universitas Surabaya?', 'Pedoman menjelaskan klinik sebagai layanan kesehatan bagi komunitas kampus dan masyarakat. Misinya memberikan pelayanan kesehatan preventif dan kuratif bagi mahasiswa serta keluarga besar UBAYA, sekaligus membuka layanan preventif dan kuratif untuk masyarakat umum.', ['Layanan Kesehatan', 'Fasilitas Kampus', 'Layanan Mahasiswa', 'Umum']],
            ['Fasilitas apa saja yang tersedia di Klinik UBAYA?', 'Fasilitas yang tercantum dalam pedoman meliputi Poli Umum, Poli Gigi, Farmasi, Laboratorium, Apotek, dan ruang tunggu.', ['Layanan Kesehatan', 'Fasilitas Kampus']],
            ['Kapan jam operasional Klinik UBAYA menurut pedoman?', 'Pedoman mencantumkan jam kerja Senin-Jumat pukul 08.00-16.30 dan Sabtu serta Minggu libur. Jam layanan dapat berubah, sehingga perlu dikonfirmasi sebelum berkunjung.', ['Layanan Kesehatan', 'Fasilitas Kampus', 'Umum']],

            // Layanan e-learning (6)
            ['Apa nama fasilitas e-learning yang disediakan UBAYA?', 'UBAYA menyediakan fasilitas e-learning bernama UBAYA Learning Space atau ULS.', ['E-Learning', 'Sistem Informasi', 'Fasilitas Kampus']],
            ['Apa saja manfaat UBAYA Learning Space (ULS) bagi mahasiswa?', 'ULS merupakan platform pembelajaran online untuk mengakses materi dari dosen. Beberapa dosen menggunakannya untuk pengumpulan tugas, kuis online, forum diskusi, pertukaran pendapat, dan latihan argumentasi.', ['E-Learning', 'Akademik', 'Layanan Mahasiswa']],
            ['Bagaimana cara mengakses ULS?', 'ULS dapat diakses melalui uls.ubaya.ac.id. Menurut pedoman, mahasiswa UBAYA yang aktif otomatis memiliki akses dan menggunakan username serta password yang sama dengan myUBAYA.', ['E-Learning', 'Sistem Informasi', 'Layanan Mahasiswa']],
            ['Apakah mahasiswa baru perlu melakukan aktivasi ULS?', 'Ya. Pedoman menyebut mahasiswa baru atau mahasiswa yang belum pernah mengakses ULS perlu melakukan aktivasi untuk pertama kali. Prosedur aktivasi dirujuk melalui panduan bergambar dalam dokumen.', ['E-Learning', 'Sistem Informasi', 'Layanan Mahasiswa']],
            ['Apakah semua mata kuliah menggunakan ULS untuk kegiatan belajar?', 'Pedoman menyebut semua mata kuliah tersedia pada ULS, tetapi mahasiswa diminta menanyakan kepada dosen pengampu apakah mata kuliah tersebut menggunakan ULS untuk materi, tugas, evaluasi, atau diskusi.', ['E-Learning', 'Akademik']],
            ['Apa yang harus dilakukan jika mengalami kendala menggunakan ULS?', 'Pedoman menyarankan mahasiswa bertanya kepada dosen pengampu jika pertanyaannya terkait mata kuliah, memeriksa panduan dan video tutorial ULS, lalu membuat tiket melalui myUBAYA pada menu Fitur > Tiket/Laporan. Jika perlu, mahasiswa dapat menghubungi elearning@unit.ubaya.ac.id atau Hotline PPKP 081217910004 dengan menyertakan nama, NRP, strata, fakultas, dan masalah yang dialami.', ['E-Learning', 'Sistem Informasi', 'Layanan Mahasiswa']],

            // Career Assistance Center (14)
            ['Apa fokus layanan Career Development pada CAC UBAYA?', 'Divisi Career Development (CD) pada Career Assistance Center (CAC) berfokus pada perencanaan dan pengembangan karir mahasiswa secara berkelanjutan melalui kegiatan yang membangun pengetahuan, keterampilan, dan pengalaman, termasuk seminar, workshop, dan pelatihan.', ['Karir & Alumni', 'Layanan Mahasiswa', 'Fasilitas Kampus']],
            ['Bagaimana tahapan pengembangan karir mahasiswa menurut CAC?', 'Pedoman membagi tahapan menjadi fase Inisiasi-Dependen (semester 1-3), fase Pertumbuhan-Independen (semester 3-5), dan fase Kematangan-Interdependent (semester 6 dan seterusnya).', ['Karir & Alumni', 'Layanan Mahasiswa']],
            ['Apa tujuan fase Inisiasi-Dependen dalam pengembangan karir?', 'Pada fase semester 1-3, mahasiswa diarahkan untuk menyadari potensi karir dan mengenal konsep dasar mengenai karir.', ['Karir & Alumni', 'Layanan Mahasiswa']],
            ['Apa tujuan fase Pertumbuhan-Independen?', 'Pada fase semester 3-5, mahasiswa mulai menjadi lebih mandiri serta belajar mengembangkan kemampuan sebagai anggota tim dan bekerja sama dengan baik.', ['Karir & Alumni', 'Layanan Mahasiswa']],
            ['Apa tujuan fase Kematangan-Interdependent?', 'Pada fase semester 6 dan seterusnya, mahasiswa diarahkan mengembangkan karakter kepemimpinan dan kemampuan mengelola lingkungan secara efektif untuk mempersiapkan diri memasuki dunia kerja.', ['Karir & Alumni', 'Layanan Mahasiswa']],
            ['Apa perbedaan Self-Improvement Programs dan Career Development Programs?', 'Self-Improvement Programs berfokus mengenali dan meningkatkan potensi diri dalam relasi dengan orang lain. Career Development Programs berfokus meningkatkan keterampilan berkarir. Contoh kegiatannya dijelaskan pada pedoman, antara lain leadership training, interpersonal skill training, time management training, presentation training, English camp, dan career camp.', ['Karir & Alumni', 'Layanan Mahasiswa']],
            ['Apa itu Leadership & Career Development Center (LCDC)?', 'LCDC merupakan kelompok sebaya mahasiswa UBAYA yang bergabung di CAC untuk belajar pengetahuan dan keterampilan pengembangan diri. Kelompok ini juga membantu aktivitas kantor CAC dan program kegiatan di dalam maupun luar kota.', ['Karir & Alumni', 'Layanan Mahasiswa']],
            ['Apa peran divisi Relationship and Resources Development (RRD)?', 'RRD mengembangkan jejaring yang saling menguntungkan antara pemangku kepentingan internal dan eksternal CAC UBAYA. Divisi ini juga mengembangkan sumber daya dan mengidentifikasi peluang kerja sama dengan industri, alumni, serta pihak lain.', ['Karir & Alumni']],
            ['Apa fungsi Career Service pada CAC UBAYA?', 'Career Service berperan sebagai mediator antara UBAYA, industri, dan institusi lain yang membutuhkan tenaga profesional. Layanan ini ditujukan bagi mahasiswa dan alumni, termasuk informasi karir, lowongan, akses database pelamar, rekrutmen, serta peluang magang atau pekerjaan.', ['Karir & Alumni', 'Magang MBKM', 'Layanan Mahasiswa']],
            ['Apa perbedaan rekrutmen reguler dan Campus Recruitment?', 'Pedoman menyebut rekrutmen reguler dijadwalkan berdasarkan permintaan dunia industri/usaha (DUDI). Campus Recruitment diselenggarakan UBAYA dua kali setahun menjelang wisuda.', ['Karir & Alumni', 'Wisuda']],
            ['Apakah CAC menyediakan database pelamar kerja?', 'Ya. Pedoman menyebut CAC menyediakan database mahasiswa dan/atau alumni yang siap bekerja, baik untuk pekerjaan penuh waktu maupun paruh waktu/magang, agar perusahaan dapat mencari sumber daya manusia.', ['Karir & Alumni', 'Magang MBKM']],
            ['Di mana mahasiswa dapat memperoleh informasi lowongan kerja dari CAC?', 'Pedoman menyebut informasi karir disebarkan melalui website career.ubaya.ac.id, Buletin Kerja yang terbit setiap tanggal 1, 11, dan 21 setiap bulan, Warta UBAYA pada pertengahan bulan, serta papan pengumuman di kantor CAC.', ['Karir & Alumni', 'Layanan Mahasiswa']],
            ['Apakah mahasiswa dapat memperoleh pengalaman kerja sebelum lulus?', 'Pedoman menyebut CAC melayani kebutuhan perusahaan untuk tenaga sementara, proyek penelitian tertentu, magang, dan cooperative academic education selama mahasiswa masih kuliah.', ['Karir & Alumni', 'Magang MBKM', 'Kerja Praktik']],
            ['Pelatihan apa yang disediakan CAC untuk membantu pelamar kerja?', 'Pedoman menyebut layanan pembekalan berupa seminar, misalnya wawasan dunia kerja dan etika kerja, serta workshop seperti penulisan surat lamaran dan wawancara kerja.', ['Karir & Alumni', 'Layanan Mahasiswa']],

            // Rujukan Bab Lain (3)
            ['Di mana informasi layanan informasi dan administrasi akademik pada bagian 5.1 dijelaskan?', 'Bagian 5.1 BAB V menyatakan bahwa layanan informasi dan administrasi akademik sama dengan materi pada BAB II Bagian 2.1. Rincian layanan tidak diulang pada bagian ini.', ['Umum', 'Akademik', 'Administrasi Akademik']],
            ['Di mana informasi administrasi kegiatan KO dan ekstrakurikuler pada bagian 5.4 dijelaskan?', 'Bagian 5.4 BAB V menyatakan bahwa layanan informasi dan administrasi kegiatan KO dan ekstrakurikuler sama dengan pembahasan pada BAB IV. Rincian tidak diulang dalam dokumen BAB V ini.', ['Umum', 'Layanan Mahasiswa']],
            ['Di mana informasi administrasi beasiswa pada bagian 5.12 dijelaskan?', 'Bagian 5.12 BAB V menyatakan bahwa layanan informasi dan administrasi beasiswa sama dengan pembahasan pada BAB VI. Rincian layanan beasiswa tidak diulang pada bagian ini.', ['Beasiswa', 'Administrasi Akademik', 'Umum']],
        ];

        $admikFaqs = array_merge(
            array_map(fn (array $row) => [
                'dir_id'      => $pusatDirId,
                'pertanyaan'  => $row[0],
                'jawaban'     => $row[1],
                'status'      => 'Terbit',
                'versi_count' => 1,
                'tags'        => $row[2],
                'pustaka_id'  => $pustakaUbaya?->id,
            ], $admikRawRows),
            array_map(fn (array $row) => [
                'dir_id'      => $pusatDirId,
                'pertanyaan'  => $row[0],
                'jawaban'     => $row[1],
                'status'      => 'Terbit',
                'versi_count' => 1,
                'tags'        => $row[2],
                'pustaka_id'  => $pustakaUbayaBab5?->id,
            ], $admikBab5RawRows)
        );

        // =========================================================================
        // 2. MASING-MASING UNIT / FAKULTAS (8 UNIT x 5 FAQ = 40 FAQ)
        //    Setiap unit: 3 FAQ rentang 2–3 versi + 2 FAQ 1 versi
        // =========================================================================
        $unitDefs = [
            [
                'nama' => 'Fakultas Teknik',
                'id'   => $resolveDir('Fakultas Teknik', 2),
                'faqs' => [
                    ['Apa saja syarat pendaftaran usulan judul Tugas Akhir (TA) dan Capstone Design Fakultas Teknik?', 'Mahasiswa FT yang telah menempuh minimal 120 SKS dengan IPK >= 2.00 tanpa nilai E dapat mengajukan usulan judul TA melalui SIM Tugas Akhir FT setelah memperoleh persetujuan calon Dosen Pembimbing.', 'Terbit', 3, ['Fakultas Teknik', 'Teknik', 'Tugas Akhir'], $pustakaTa?->id],
                    ['Bagaimana prosedur peminjaman alat ukur dan instrumen laboratorium di Fakultas Teknik?', 'Peminjaman osiloskop, multimeter, dan perangkat lab diajukan ke teknisi laboratorium dengan mengisi Kartu Bon Alat serta menitipkan KTM aktif dan mengembalikannya sebelum pukul 17.00 WIB.', 'Terbit', 3, ['Fakultas Teknik', 'Teknik', 'Laboratorium', 'Praktikum'], $pustakaBaak?->id],
                    ['Berapa durasi minimal dan syarat konversi Kerja Praktik (KP) atau Magang MBKM di Fakultas Teknik?', 'Mahasiswa minimal telah lulus 90 SKS untuk memprogram KP dengan durasi minimal 160 jam kerja (1 bulan penuh) atau 1 semester untuk skema Magang MBKM dengan persetujuan Learning Agreement Kaprodi.', 'Terbit', 2, ['Fakultas Teknik', 'Teknik', 'Kerja Praktik', 'Magang MBKM'], $pustakaAkademik?->id],
                    ['Bagaimana syarat pendaftaran Yudisium dan batas skor minimal TOEFL di Fakultas Teknik?', 'Pendaftaran Yudisium FT mewajibkan bebas lab seluruh laboratorium teknik, bebas perpustakaan, naskah TA dengan Turnitin maksimal 20%, serta sertifikat TOEFL/EPT minimal 475.', 'Terbit', 1, ['Fakultas Teknik', 'Teknik', 'Yudisium'], $pustakaTa?->id],
                    ['Bagaimana pengajuan surat dispensasi kuliah bagi delegasi lomba inovasi dan robotika Fakultas Teknik?', 'Mahasiswa delegasi mengajukan surat permohonan dispensasi ke Bagian Kemahasiswaan FT minimal H-3 kegiatan disertai surat tugas dan jadwal resmi lomba.', 'Menunggu Validasi Unit', 1, ['Fakultas Teknik', 'Teknik', 'Prestasi & Lomba', 'Surat Akademik'], $pustakaBaak?->id],
                ],
            ],
            [
                'nama' => 'Fakultas Farmasi',
                'id'   => $resolveDir('Fakultas Farmasi', 3),
                'faqs' => [
                    ['Apa saja aturan Keselamatan Laboratorium dan pemakaian APD selama praktikum di Fakultas Farmasi?', 'Seluruh praktikan Farmasi wajib mengenakan jas laboratorium bersih berkancing penuh, masker medis, sarung tangan nitril saat menangani reagen, sepatu tertutup, dan menampung limbah kimia sesuai kode wadah B3.', 'Terbit', 3, ['Fakultas Farmasi', 'Praktikum', 'Laboratorium'], $pustakaAkademik?->id],
                    ['Bagaimana alur pendaftaran dan syarat masuk Program Studi Profesi Apoteker (PSPA)?', 'Lulusan Sarjana Farmasi dengan IPK >= 2.75 dapat mendaftar seleksi masuk PSPA melalui portal admisi dengan mengunggah transkrip nilai akademik, ijazah/SKL, serta mengikuti ujian kompetensi dasar kefarmasian.', 'Terbit', 3, ['Fakultas Farmasi', 'Akademik', 'Yudisium'], $pustakaAkademik?->id],
                    ['Bagaimana ketentuan Praktik Kerja Profesi Apoteker (PKPA) di rumah sakit, apotek, dan industri farmasi?', 'PKPA dilaksanakan secara bergilir di rumah sakit pendidikan, apotek jejaring, puskesmas, dan industri farmasi mitra dengan bimbingan preseptor lapangan serta evaluasi logbook harian dan ujian komprehensif.', 'Terbit', 2, ['Fakultas Farmasi', 'Kerja Praktik', 'Magang MBKM'], $pustakaBaak?->id],
                    ['Bagaimana prosedur inhal atau praktikum susulan di laboratorium kimia dan teknologi farmasi?', 'Mahasiswa yang sakit atau bertugas resmi wajib menyerahkan surat keterangan dokter/tugas maksimal 3 hari kerja kepada koordinator praktikum untuk dijadwalkan praktikum susulan di akhir modul.', 'Terbit', 1, ['Fakultas Farmasi', 'Praktikum', 'Akademik'], $pustakaAkademik?->id],
                    ['Apa syarat kelengkapan pengajuan seminar hasil penelitian dan sidang skripsi Fakultas Farmasi?', 'Mahasiswa menyerahkan draf naskah final yang ditandatangani kedua pembimbing, surat keterangan bebas alat dan bahan lab penelitian, serta hasil uji plagiarisme Turnitin sesuai ambang batas fakultas.', 'Terbit', 1, ['Fakultas Farmasi', 'Tugas Akhir', 'Yudisium'], $pustakaTa?->id],
                ],
            ],
            [
                'nama' => 'Fakultas Bisnis & Ekonomika',
                'id'   => $resolveDir('Fakultas Bisnis & Ekonomika', 4),
                'faqs' => [
                    ['Bagaimana alur pengajuan judul dan seminar proposal skripsi di Fakultas Bisnis & Ekonomika (FBE)?', 'Mahasiswa FBE yang telah lulus minimal 110 SKS termasuk Metodologi Penelitian mengajukan proposal skripsi ke departemen terkait setelah disetujui Dosen Pembimbing untuk dijadwalkan seminar proposal.', 'Terbit', 3, ['Fakultas Bisnis dan Ekonomika', 'Tugas Akhir', 'Akademik'], $pustakaTa?->id],
                    ['Bagaimana mekanisme konversi SKS kegiatan magang perusahaan dan proyek bisnis MBKM di FBE?', 'Mahasiswa mengajukan proposal konversi dan Learning Agreement sebelum program berjalan ke Tim Kurikulum Departemen FBE agar capaian kerja di perusahaan mitra dapat dikonversi hingga 20 SKS.', 'Terbit', 3, ['Fakultas Bisnis dan Ekonomika', 'Kerja Praktik', 'Magang MBKM'], $pustakaAkademik?->id],
                    ['Bagaimana cara mendaftar akses ruang komputer data pasar modal (Galeri Investasi) FBE?', 'Mahasiswa FBE aktif dapat mendaftar ke pengelola Galeri Investasi Bursa Efek dengan menunjukkan KTM untuk mendapatkan akses terminal data keuangan, Bloomberg/IDX, serta pelatihan analisis pasar modal.', 'Terbit', 2, ['Fakultas Bisnis dan Ekonomika', 'Fasilitas', 'Layanan Mahasiswa'], $pustakaAkademik?->id],
                    ['Apa saja jalur tugas akhir non-skripsi yang tersedia bagi mahasiswa FBE?', 'Selain skripsi konvensional, mahasiswa FBE dapat memilih jalur Artikel Ilmiah Terpublikasi di jurnal terakreditasi atau Rencana Bisnis/Business Plan terverifikasi inkubator bisnis sesuai pedoman departemen.', 'Terbit', 1, ['Fakultas Bisnis dan Ekonomika', 'Tugas Akhir', 'Akademik'], $pustakaTa?->id],
                    ['Bagaimana prosedur pengajuan surat izin survei dan pengambilan data riset ke perusahaan bagi mahasiswa FBE?', 'Surat izin pengumpulan data penelitian diajukan melalui tata usaha FBE dengan melampirkan lembar persetujuan proposal dari pembimbing dan nama perusahaan/instansi tujuan.', 'Terbit', 1, ['Fakultas Bisnis dan Ekonomika', 'Surat Akademik', 'Tugas Akhir'], $pustakaBaak?->id],
                ],
            ],
            [
                'nama' => 'Fakultas Kedokteran',
                'id'   => $resolveDir('Fakultas Kedokteran', 5),
                'faqs' => [
                    ['Apa saja persyaratan mengikuti program Kepaniteraan Klinik (Koas) di rumah sakit pendidikan Fakultas Kedokteran?', 'Mahasiswa wajib telah lulus jenjang Sarjana Kedokteran (S.Ked), lulus seluruh blok klinik dasar dan OSCE komprehensif, melunasi administrasi stase, serta mengikuti orientasi keselamatan pasien rumah sakit jejaring.', 'Terbit', 3, ['Fakultas Kedokteran', 'Akademik', 'Praktikum'], $pustakaAkademik?->id],
                    ['Bagaimana aturan pengulangan dan ujian remedi blok pembelajaran atau OSCE di Fakultas Kedokteran?', 'Mahasiswa yang belum memenuhi batas nilai lulus blok atau stase OSCE berhak mengikuti ujian remedi maksimal satu kali pada periode yang dijadwalkan dengan mendaftar ke tim pengelola blok terkait.', 'Terbit', 3, ['Fakultas Kedokteran', 'Akademik', 'Layanan Mahasiswa'], $pustakaAkademik?->id],
                    ['Bagaimana ketentuan penggunaan ruang Skills Lab dan peminjaman manekin latihan klinis FK?', 'Mahasiswa dapat melakukan reservasi ruang Skills Lab mandiri bersama kelompok belajar melalui admin laboratorium keterampilan klinis minimal H-1 dengan wajib menaati tata tertib perawatan alat peraga medis.', 'Terbit', 2, ['Fakultas Kedokteran', 'Laboratorium', 'Fasilitas'], $pustakaBaak?->id],
                    ['Bagaimana alur pendaftaran Ujian Kompetensi Mahasiswa Program Profesi Dokter (UKMPPD) di FK?', 'Peserta yang telah menuntaskan seluruh rotasi stase kepaniteraan klinik mendaftar melalui koordinator profesi dokter FK dengan melampirkan buku nilai logbook stase yang telah disahkan.', 'Terbit', 1, ['Fakultas Kedokteran', 'Yudisium', 'Akademik'], $pustakaAkademik?->id],
                    ['Bagaimana prosedur pengurusan izin tidak mengikuti kegiatan blok atau stase karena kondisi darurat medis?', 'Mahasiswa melaporkan ketidakhadiran sesegera mungkin ke koordinator blok/pembimbing klinik dan menyerahkan surat keterangan rawat/dokter resmi maksimal 2x24 jam.', 'Terbit', 1, ['Fakultas Kedokteran', 'Layanan Mahasiswa', 'Administrasi Akademik'], $pustakaBaak?->id],
                ],
            ],
            [
                'nama' => 'Fakultas Industri Kreatif',
                'id'   => $resolveDir('Fakultas Industri Kreatif', 6),
                'faqs' => [
                    ['Apa saja syarat kelulusan pameran karya dan sidang Tugas Akhir di Fakultas Industri Kreatif (FIK)?', 'Mahasiswa FIK wajib menyelesaikan purwarupa karya desain/produk kreatif beserta laporan pengantar karya, mengikuti pameran tugas akhir fakultas, dan lulus evaluasi dewan penguji studio.', 'Terbit', 3, ['Fakultas Industri Kreatif', 'Tugas Akhir', 'Yudisium'], $pustakaTa?->id],
                    ['Bagaimana prosedur peminjaman studio fotografi, ruang rekaman, dan peralatan workshop di FIK?', 'Peminjaman studio dan perangkat produksi multimedia diajukan secara daring melalui sistem peminjaman fasilitas FIK minimal 2 hari sebelum pemakaian dengan persetujuan koordinator laboratorium studio.', 'Terbit', 3, ['Fakultas Industri Kreatif', 'Laboratorium', 'Fasilitas'], $pustakaBaak?->id],
                    ['Bagaimana ketentuan pengajuan portofolio magang industri kreatif untuk konversi mata kuliah studio?', 'Mahasiswa melampirkan portofolio karya, surat penerimaan agensi/studio mitra yang disetujui dosen wali, dan menyusun laporan proyek industri di akhir semester.', 'Terbit', 2, ['Fakultas Industri Kreatif', 'Kerja Praktik', 'Magang MBKM'], $pustakaAkademik?->id],
                    ['Bagaimana aturan jam akses ruang kerja studio desain dan workshop kayu/tekstil di luar jam kuliah?', 'Penggunaan studio di luar jam kuliah reguler diperbolehkan hingga pukul 20.00 WIB dengan mencatatkan KTM pada petugas keamanan gedung FIK serta wajib menjaga kebersihan area kerja.', 'Terbit', 1, ['Fakultas Industri Kreatif', 'Fasilitas', 'Layanan Mahasiswa'], $pustakaBaak?->id],
                    ['Apakah karya Tugas Akhir FIK wajib didaftarkan Hak Kekayaan Intelektual (HKI) sebelum yudisium?', 'FIK mendorong pendaftaran Hak Cipta atau Desain Industri melalui Sentra HKI universitas; karya terpilih difasilitasi pendanaan pendaftaran HKI oleh fakultas.', 'Terbit', 1, ['Fakultas Industri Kreatif', 'Tugas Akhir', 'Yudisium'], $pustakaAkademik?->id],
                ],
            ],
            [
                'nama' => 'Fakultas Hukum',
                'id'   => $resolveDir('Fakultas Hukum', 7),
                'faqs' => [
                    ['Apa saja persyaratan mengikuti kegiatan Kemahiran Hukum dan Peradilan Semu (Moot Court) di Fakultas Hukum?', 'Program Peradilan Semu terbuka bagi mahasiswa Fakultas Hukum semester 4 ke atas yang telah lulus Hukum Acara Pidana dan Hukum Acara Perdata dengan mendaftar ke Laboratorium Kemahiran Hukum.', 'Terbit', 3, ['Fakultas Hukum', 'Praktikum', 'Akademik'], $pustakaAkademik?->id],
                    ['Bagaimana alur pendaftaran ujian proposal dan penulisan hukum (skripsi) di Fakultas Hukum?', 'Mahasiswa FH yang telah menyelesaikan minimal 115 SKS mengajukan matriks permasalahan hukum ke Ketua Bagian Peminatan untuk penetapan dosen pembimbing dan jadwal ujian proposal.', 'Terbit', 3, ['Fakultas Hukum', 'Tugas Akhir', 'Akademik'], $pustakaTa?->id],
                    ['Bagaimana ketentuan magang di kantor advokat, pengadilan, atau kejaksaan untuk konversi SKS Fakultas Hukum?', 'Magang profesi hukum berlangsung minimal 8 minggu efektif di instansi mitra resmi yang ditetapkan fakultas, disertai logbook penanganan perkara dan laporan evaluasi pembimbing lapangan.', 'Terbit', 2, ['Fakultas Hukum', 'Kerja Praktik', 'Magang MBKM'], $pustakaAkademik?->id],
                    ['Bagaimana cara mengakses database jurnal hukum dan himpunan putusan pengadilan di Perpustakaan FH?', 'Mahasiswa login ke jaringan Wi-Fi atau VPN kampus menggunakan akun SSO untuk mengakses database hukum terlanggan serta ruang baca referensi undang-undang.', 'Terbit', 1, ['Fakultas Hukum', 'Fasilitas', 'Layanan Mahasiswa'], $pustakaBaak?->id],
                    ['Bagaimana prosedur permohonan surat pengantar penelitian lapangan ke instansi penegak hukum bagi mahasiswa FH?', 'Permohonan diajukan ke tata usaha FH dengan melampirkan lembar pengesahan proposal skripsi untuk diterbitkan surat pengantar resmi Dekanat menuju instansi tujuan.', 'Terbit', 1, ['Fakultas Hukum', 'Surat Akademik', 'Tugas Akhir'], $pustakaBaak?->id],
                ],
            ],
            [
                'nama' => 'Fakultas Psikologi',
                'id'   => $resolveDir('Fakultas Psikologi', 8),
                'faqs' => [
                    ['Bagaimana prosedur peminjaman alat tes psikologi dan akses ruang observasi di Laboratorium Psikologi?', 'Peminjaman alat tes psikologi hanya diizinkan untuk keperluan praktikum asesmen atau penelitian skripsi di bawah supervisi dosen penanggung jawab dengan melampirkan surat rekomendasi resmi laboratorium.', 'Terbit', 3, ['Fakultas Psikologi', 'Laboratorium', 'Praktikum'], $pustakaAkademik?->id],
                    ['Apa saja persyaratan pengajuan kelaikan etik (Ethical Clearance) untuk penelitian skripsi Fakultas Psikologi?', 'Mahasiswa wajib mengunggah protokol penelitian, instrumen kuesioner/wawancara, serta formulir Informed Consent ke komite etik penelitian fakultas sebelum turun mengambil data responden.', 'Terbit', 3, ['Fakultas Psikologi', 'Tugas Akhir', 'Akademik'], $pustakaTa?->id],
                    ['Bagaimana ketentuan praktik pengabdian masyarakat dan magang asisten psikolog industri/pendidikan di F.Psi?', 'Mahasiswa semester 6 ke atas dapat mendaftar magang terstruktur di unit layanan konseling, sekolah mitra, atau divisi HRD perusahaan selama minimal 1 semester untuk konversi SKS.', 'Terbit', 2, ['Fakultas Psikologi', 'Kerja Praktik', 'Magang MBKM'], $pustakaAkademik?->id],
                    ['Bagaimana alur pendaftaran layanan konseling akademik dan kesehatan mental gratis bagi mahasiswa?', 'Mahasiswa dapat menjadwalkan sesi konseling rahasia bersama psikolog/konselor unit layanan psikologi kampus melalui portal kemahasiswaan atau datang ke loket layanan konseling.', 'Terbit', 1, ['Fakultas Psikologi', 'Layanan Mahasiswa', 'Umum'], $pustakaBaak?->id],
                    ['Bagaimana syarat pendaftaran Program Magister Profesi Psikologi setelah lulus Sarjana Psikologi?', 'Lulusan S1 Psikologi dengan IPK minimal 3.00 dapat mendaftar seleksi administrasi, TPA, dan wawancara kesesuaian minat peminatan Klinis, Pendidikan, atau Industri & Organisasi.', 'Terbit', 1, ['Fakultas Psikologi', 'Akademik', 'Yudisium'], $pustakaAkademik?->id],
                ],
            ],
            [
                'nama' => 'Fakultas Teknobiologi',
                'id'   => $resolveDir('Fakultas Teknobiologi', 9),
                'faqs' => [
                    ['Apa saja prosedur biosafety dan penggunaan Laminar Air Flow (LAF) di Laboratorium Bioteknologi?', 'Praktikan dan peneliti riset wajib melakukan sterilisasi area kerja menggunakan alkohol 70%, menyalakan lampu UV minimal 15 menit sebelum penggunaan LAF, mengenakan jas lab bersih, dan menangani kultur sesuai protokol BSL.', 'Terbit', 3, ['Fakultas Teknobiologi', 'Laboratorium', 'Praktikum'], $pustakaAkademik?->id],
                    ['Bagaimana prosedur pemakaian peralatan instrumen seperti PCR, Spektrofotometer, dan Autoklaf di Teknobiologi?', 'Mahasiswa wajib mendaftarkan jadwal penggunaan alat melalui buku log laboratorium dan memperoleh pendampingan laboran tersertifikasi saat mengoperasikan instrumen berpresisi tinggi.', 'Terbit', 3, ['Fakultas Teknobiologi', 'Laboratorium', 'Fasilitas'], $pustakaBaak?->id],
                    ['Bagaimana ketentuan Kerja Praktik dan riset tugas akhir di industri pangan, bioteknologi, atau balai riset?', 'Mahasiswa minimal menempuh 95 SKS dengan lulus praktikum dasar mikrobiologi dan biokimia untuk mengajukan penempatan magang atau kolaborasi riset skripsi di industri/lembaga penelitian mitra.', 'Terbit', 2, ['Fakultas Teknobiologi', 'Kerja Praktik', 'Tugas Akhir'], $pustakaTa?->id],
                    ['Bagaimana tata cara sterilisasi dan pemusnahan limbah kultur mikrobiologi setelah praktikum atau riset selesai?', 'Seluruh media dan wadah berisi kultur mikroba wajib disterilisasi menggunakan autoklaf pada suhu 121 C selama minimal 15 menit sebelum dibuang ke tempat pembuangan limbah biologis.', 'Terbit', 1, ['Fakultas Teknobiologi', 'Laboratorium', 'Praktikum'], $pustakaAkademik?->id],
                    ['Apa saja kelengkapan berkas bebas laboratorium sebagai syarat pendaftaran yudisium Fakultas Teknobiologi?', 'Mahasiswa menyerahkan bukti penyimpanan stok kultur/sampel penelitian, daftar inventaris alat yang telah dikembalikan dalam kondisi baik, serta tanda tangan bebas tanggungan dari kepala laboratorium.', 'Terbit', 1, ['Fakultas Teknobiologi', 'Yudisium', 'Laboratorium'], $pustakaTa?->id],
                ],
            ],
        ];

        $allItems = [];
        $seq = 1;
        $baseTime = Carbon::create(2026, 11, 20, 9, 0, 0, 'Asia/Jakarta');

        foreach ($admikFaqs as $item) {
            $allItems[] = [
                'id'          => sprintf('FAQ-%04d', $seq),
                'dir_id'      => $item['dir_id'],
                'pertanyaan'  => $item['pertanyaan'],
                'jawaban'     => $item['jawaban'],
                'status'      => $item['status'],
                'versi_count' => $item['versi_count'],
                'tags'        => $item['tags'],
                'pustaka_id'  => $item['pustaka_id'],
                'created_at'  => $baseTime->copy()->subHours($seq * 3),
            ];
            $seq++;
        }

        foreach ($unitDefs as $uDef) {
            foreach ($uDef['faqs'] as $fRow) {
                $allItems[] = [
                    'id'          => sprintf('FAQ-%04d', $seq),
                    'dir_id'      => $uDef['id'],
                    'pertanyaan'  => $fRow[0],
                    'jawaban'     => $fRow[1],
                    'status'      => $fRow[2],
                    'versi_count' => $fRow[3],
                    'tags'        => $fRow[4],
                    'pustaka_id'  => $fRow[5],
                    'created_at'  => $baseTime->copy()->subHours($seq * 3),
                ];
                $seq++;
            }
        }

        $revisionNotes = [
            1 => ' (Edisi awal panduan akademik sebelum penyesuaian prosedur daring).',
            2 => ' (Pembaruan alur layanan melalui portal sistem informasi akademik).',
        ];

        // Bersihkan FAQ berlebih di luar 265 FAQ hasil seeder baru agar jumlah persis sesuai ketentuan
        $seededIds = array_column($allItems, 'id');
        if (Schema::hasTable('tfaq_alternatif')) {
            DB::table('tfaq_alternatif')->whereNotIn('tFaqs_id', $seededIds)->delete();
        }
        DB::table('tfaq_validasi_log')->whereNotIn('tFaqs_id', $seededIds)->delete();
        DB::table('tlogmahasiswa')->whereNotIn('tFaqs_id', $seededIds)->delete();
        DB::table('tdetail_faqs')->whereNotIn('tFaqs_id', $seededIds)->delete();
        DB::table('tfaqsversion')->whereNotIn('tFaqs_id', $seededIds)->delete();
        DB::table('tfaqs')->whereNotIn('id', $seededIds)->delete();

        foreach ($allItems as $idx => $item) {
            $faq = Faq::updateOrCreate(
                ['id' => $item['id']],
                [
                    'id_dataentry'   => $deId,
                    'tDirektorat_id' => $item['dir_id'],
                    'pertanyaan'     => $item['pertanyaan'],
                    'created_at'     => $item['created_at'],
                    'updated_at'     => $item['created_at'],
                ]
            );

            $versiTotal = max(1, min(3, (int) $item['versi_count']));
            $createdVersionIds = [];

            // Bersihkan log lama FAQ ini agar seeder idempotent
            DB::table('tfaq_validasi_log')->where('tFaqs_id', $faq->id)->delete();

            for ($v = 1; $v <= $versiTotal; $v++) {
                $versionId = $faq->id . '-V' . $v;
                $createdVersionIds[] = $versionId;
                $isLatest = ($v === $versiTotal);

                $versionJawaban = $isLatest
                    ? $item['jawaban']
                    : rtrim((string) $item['jawaban'], '.') . '.' . ($revisionNotes[$v] ?? " (Revisi versi {$v}).");

                $versionStatus = $isLatest ? $item['status'] : 'Terbit';
                $versionValidatorId = ($versionStatus === 'Menunggu Validasi Unit' || $versionStatus === 'Draf')
                    ? null
                    : $validatorId;

                $versionTime = $item['created_at']->copy()->subDays(($versiTotal - $v) * 10);

                FaqVersion::updateOrCreate(
                    ['id' => $versionId],
                    [
                        'tDaftarPustakas_id' => $item['pustaka_id'],
                        'tFaqs_id'           => $faq->id,
                        'version_number'     => $v,
                        'id_validator'       => $versionValidatorId,
                        'jawaban'            => $versionJawaban,
                        'status'             => $versionStatus,
                        'rejected_by_stage'  => null,
                        'catatan'            => null,
                        'created_at'         => $versionTime,
                        'updated_at'         => $versionTime,
                    ]
                );

                $isPusat = ((int) $item['dir_id'] === $pusatDirId);
                FaqValidasiLog::record($faq->id, $versionId, 'pengajuan', 'ajukan', $deId, 'Mengajukan versi ' . $v . '.');
                if ($versionStatus === 'Menunggu Validasi Admik' && !$isPusat) {
                    FaqValidasiLog::record($faq->id, $versionId, 'unit', 'setujui', $validatorId, 'Disetujui pada tahap Unit.');
                } elseif (in_array($versionStatus, ['Diterima', 'Terbit'], true)) {
                    if (!$isPusat) {
                        FaqValidasiLog::record($faq->id, $versionId, 'unit', 'setujui', $validatorId, 'Disetujui pada tahap Unit.');
                    }
                    FaqValidasiLog::record($faq->id, $versionId, 'admik', 'setujui', $validatorId, 'Diterima oleh Validator Admik.');
                    if ($versionStatus === 'Terbit') {
                        FaqValidasiLog::record($faq->id, $versionId, 'publikasi', 'terbit', $validatorId, 'Diterbitkan ke portal mahasiswa.');
                    }
                }
            }

            FaqVersion::where('tFaqs_id', $faq->id)
                ->whereNotIn('id', $createdVersionIds)
                ->delete();

            FaqVersion::syncLatestFlag($faq->id);

            $tagIds = [];
            foreach ($item['tags'] as $tName) {
                if (isset($tagMap[$tName])) {
                    $tagIds[] = $tagMap[$tName];
                }
            }
            $faq->tags()->sync($tagIds);
        }
    }
}
