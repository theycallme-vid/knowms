<?php

namespace App\Http\Controllers\dataentry;

use App\Http\Controllers\Concerns\HandlesFaqCatalogAndImport;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\DaftarPustaka;
use App\Models\Direktorat;
use App\Models\Faq;
use App\Models\FaqValidasiLog;
use App\Models\FaqVersion;
use App\Models\Tag;
use App\Models\User;
use App\Services\FaqSimilarityService;
use App\Services\FileImportParser;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

class FaqController extends Controller
{
    use HandlesFaqCatalogAndImport;

    protected function catalogRoutePrefix(?Request $request = null): string
    {
        return 'dataentry.';
    }

    protected function catalogViewPrefix(): string
    {
        return 'dataentry';
    }

    private function targetSubmitStatus(?Faq $faq = null): string
    {
        if ($faq !== null) {
            return $faq->isPusatUnit() ? 'Menunggu Validasi Admik' : 'Menunggu Validasi Unit';
        }
        $user = Auth::user();
        return ($user && !$user->isPusat()) ? 'Menunggu Validasi Unit' : 'Menunggu Validasi Admik';
    }

    private function assertDataEntryOwnership(Faq $faq): void
    {
        $ownDirId = Auth::user()?->getEffectiveDirektoratId() ?? 1;
        if ((int) ($faq->tDirektorat_id ?: 1) !== $ownDirId) {
            abort(403, 'Akses ditolak: Anda hanya dapat mengelola FAQ milik unit Anda sendiri.');
        }
    }

    /**
     * Menu 1: Menampilkan Daftar FAQ Data Entry (mendukung tab FAQ Unit Saya & tab Read-Only FAQ Terbit Semua Unit).
     */
    public function daftarFAQ(Request $request)
    {
        if (auth()->check()) {
            auth()->user()->loadMissing(['role', 'direktorat']);
        }

        $ownDirId         = Auth::user()?->getEffectiveDirektoratId() ?? 1;
        $unitName         = Auth::user()?->getUnitName() ?? 'Direktorat Akademik';
        $scope            = $request->input('scope') === 'publik' ? 'publik' : 'unit';
        $selectedUnitId   = ($scope === 'publik' && $request->filled('unit_id') && $request->unit_id !== 'all' && $request->unit_id !== 'Semua')
            ? (int) $request->unit_id
            : null;
        $kataKunciOptions = collect();
        $direktorats      = collect();

        try {
            DaftarPustaka::ensurePublicPrivateEnum();
            FaqVersion::ensureIndonesianStatusEnum();
            FaqVersion::processDueScheduledPublications();

            $kataKunciOptions  = Tag::orderBy('nama', 'asc')->pluck('nama');
            $direktorats       = Direktorat::orderByDesc('is_pusat')->orderBy('nama', 'asc')->get();
            $selectedKataKunci = trim((string) $request->input('kata_kunci', $request->input('fakultas', 'Semua')));
            if ($selectedKataKunci === '') {
                $selectedKataKunci = 'Semua';
            }

            $nonDraftStatuses = [
                'Menunggu Validasi Unit',
                'Menunggu Validasi Admik',
                'Ditolak',
                'Diterima',
                'Terbit',
            ];

            $query = Faq::with([
                'dataEntry',
                'direktorat',
                'tags',
                'versions' => fn ($q) => $q->where('status', '!=', 'Draf')
                    ->orderByDesc('version_number')
                    ->orderBy('updated_at', 'desc'),
                'versions.daftarPustaka',
                'versions.validator',
            ]);

            if ($scope === 'publik') {
                $query->whereHas('versions', fn ($q) => $q->where('status', 'Terbit'));
                if ($selectedUnitId) {
                    $query->where('tDirektorat_id', $selectedUnitId);
                }
            } else {
                $query->where('tDirektorat_id', $ownDirId)
                    ->whereHas('versions', fn ($q) => $q->whereIn('status', $nonDraftStatuses));
            }

            if ($request->filled('search')) {
                $query->searchKeyword((string) $request->search, true);
            }

            if ($selectedKataKunci !== 'Semua') {
                $query->whereHas('tags', fn ($q) => $q->where('nama', $selectedKataKunci));
            }

            if ($scope === 'unit' && $request->filled('status') && $request->status !== 'Semua') {
                $rawStFilter = strtolower(trim((string) $request->status));
                if (in_array($rawStFilter, ['submitted', 'menunggu validasi'], true)) {
                    $query->whereLatestVersionIn(['Menunggu Validasi Unit', 'Menunggu Validasi Admik']);
                } elseif ($rawStFilter === 'menunggu validasi unit') {
                    $query->whereLatestVersionIn(['Menunggu Validasi Unit']);
                } elseif ($rawStFilter === 'menunggu validasi admik') {
                    $query->whereLatestVersionIn(['Menunggu Validasi Admik']);
                } else {
                    $statusFilter = match ($rawStFilter) {
                        'approved', 'disetujui' => 'Diterima',
                        'rejected'              => 'Ditolak',
                        'active'                => 'Terbit',
                        default                 => $request->status,
                    };
                    $query->whereLatestVersionIn([$statusFilter]);
                }
            }

            $sort = $request->get('sort', 'terbaru');
            match ($sort) {
                'terlama' => $query->oldest('updated_at'),
                'az'      => $query->orderBy('pertanyaan'),
                default   => $query->latest('updated_at'),
            };

            $faqs = $query->paginate(6)->withQueryString();
            $interactionSummary = \App\Models\LogMahasiswa::getFaqInteractionSummary($faqs->getCollection()->pluck('id')->all());
            $faqs->getCollection()->transform(function ($f) use ($interactionSummary) {
                $latestVer = $f->latest_version;
                if ($latestVer && !empty($latestVer->pertanyaan_draf)) {
                    $f->pertanyaan = $latestVer->pertanyaan_draf;
                }
                if ($latestVer && is_array($latestVer->tags_draf) && !empty($latestVer->tags_draf)) {
                    $f->setRelation('tags', Tag::whereIn('id', $latestVer->tags_draf)->orderBy('nama')->get());
                }
                $st = $interactionSummary[$f->id] ?? ['views' => 0, 'likes' => 0, 'dislikes' => 0];
                $f->views_count    = $st['views'];
                $f->likes_count    = $st['likes'];
                $f->dislikes_count = $st['dislikes'];
                return $f;
            });

            $statusCounts   = Faq::countLatestByStatus($nonDraftStatuses, $selectedKataKunci, $ownDirId);
            $totalAktif     = $statusCounts['Terbit'];
            $totalApproved  = $statusCounts['Diterima'];
            $totalSubmitted = ($statusCounts['Menunggu Validasi Unit'] ?? 0) + ($statusCounts['Menunggu Validasi Admik'] ?? 0);
            $totalRejected  = $statusCounts['Ditolak'];
            $totalFaq       = $totalAktif + $totalApproved + $totalSubmitted + $totalRejected;
            $totalInaktif   = 0;
            $totalDraft     = 0;

            $total          = $totalFaq;
            $publishedCount = $totalAktif;
            $approvedCount  = $totalApproved;
            $submittedCount = $totalSubmitted;
            $rejectedCount  = $totalRejected;
            $draftCount     = $totalDraft;

            $tags = Tag::orderBy('nama', 'asc')->get();
        } catch (Throwable $e) {
            $faqs           = new LengthAwarePaginator([], 0, 6);
            $totalFaq       = 0;
            $totalAktif     = 0;
            $totalApproved  = 0;
            $totalSubmitted = 0;
            $totalRejected  = 0;
            $totalInaktif   = 0;
            $totalDraft     = 0;
            $total          = 0;
            $publishedCount = 0;
            $approvedCount  = 0;
            $submittedCount = 0;
            $rejectedCount  = 0;
            $draftCount     = 0;
            $tags           = collect();
        }

        return view('dataentry.daftarFAQ', compact(
            'faqs',
            'kataKunciOptions',
            'direktorats',
            'selectedUnitId',
            'scope',
            'ownDirId',
            'unitName',
            'totalFaq',
            'totalAktif',
            'totalApproved',
            'totalSubmitted',
            'totalRejected',
            'totalInaktif',
            'totalDraft',
            'total',
            'draftCount',
            'submittedCount',
            'rejectedCount',
            'approvedCount',
            'publishedCount',
            'tags'
        ));
    }

    /**
     * Menu Pengajuan FAQ: Menampilkan daftar FAQ internal unit Data Entry + Milestone Status.
     */
    public function pengajuanFaq(Request $request)
    {
        if (auth()->check()) {
            auth()->user()->loadMissing(['role', 'direktorat']);
        }

        $ownDirId  = Auth::user()?->getEffectiveDirektoratId() ?? 1;
        $unitName  = Auth::user()?->getUnitName() ?? 'Direktorat Akademik';
        $isPusatDe = Auth::user()?->isPusat() ?? true;

        try {
            DaftarPustaka::ensurePublicPrivateEnum();
            FaqVersion::ensureIndonesianStatusEnum();
            FaqVersion::processDueScheduledPublications();

            $pengajuanStatuses = ['Draf', 'Ditolak', 'Menunggu Validasi Unit', 'Menunggu Validasi Admik'];
            $pengajuanCounts   = Faq::countLatestByStatus($pengajuanStatuses, null, $ownDirId);
            $totalDraft        = $pengajuanCounts['Draf'];
            $totalRejected     = $pengajuanCounts['Ditolak'];
            $totalSubmitted    = ($pengajuanCounts['Menunggu Validasi Unit'] ?? 0) + ($pengajuanCounts['Menunggu Validasi Admik'] ?? 0);

            $query = Faq::with([
                'dataEntry',
                'direktorat',
                'validasiLogs.actor.direktorat',
                'tags',
                'versions' => fn ($q) => $q->orderByDesc('version_number')
                    ->orderBy('updated_at', 'desc'),
                'versions.daftarPustaka',
                'versions.validator',
            ])
                ->where('tDirektorat_id', $ownDirId)
                ->whereLatestVersionIn($pengajuanStatuses);

            if ($request->filled('search')) {
                $query->searchKeyword((string) $request->search, false);
            }

            if ($request->filled('status') && $request->status !== 'all') {
                $rawSt = strtolower(trim((string) $request->status));
                if (in_array($rawSt, ['submitted', 'menunggu validasi'], true)) {
                    $query->whereLatestVersionIn(['Menunggu Validasi Unit', 'Menunggu Validasi Admik']);
                } elseif ($rawSt === 'menunggu validasi unit') {
                    $query->whereLatestVersionIn(['Menunggu Validasi Unit']);
                } elseif ($rawSt === 'menunggu validasi admik') {
                    $query->whereLatestVersionIn(['Menunggu Validasi Admik']);
                } else {
                    $stFilter = match ($rawSt) {
                        'draft'    => 'Draf',
                        'rejected' => 'Ditolak',
                        default    => $request->status,
                    };
                    $query->whereLatestVersionIn([$stFilter]);
                }
            }

            $sort = $request->get('sort', 'terbaru');
            if ($sort === 'terlama') {
                $query->oldest('updated_at');
            } else {
                $query->latest('updated_at');
            }

            $faqs = $query->paginate(6)->withQueryString();
            $interactionSummary = \App\Models\LogMahasiswa::getFaqInteractionSummary($faqs->getCollection()->pluck('id')->all());
            $faqs->getCollection()->transform(function ($f) use ($interactionSummary) {
                $latestVer = $f->latest_version;
                if ($latestVer && !empty($latestVer->pertanyaan_draf)) {
                    $f->pertanyaan = $latestVer->pertanyaan_draf;
                }
                if ($latestVer && is_array($latestVer->tags_draf) && !empty($latestVer->tags_draf)) {
                    $f->setRelation('tags', Tag::whereIn('id', $latestVer->tags_draf)->orderBy('nama')->get());
                }
                $st = $interactionSummary[$f->id] ?? ['views' => 0, 'likes' => 0, 'dislikes' => 0];
                $f->views_count    = $st['views'];
                $f->likes_count    = $st['likes'];
                $f->dislikes_count = $st['dislikes'];
                return $f;
            });
        } catch (Throwable $e) {
            $faqs           = new LengthAwarePaginator([], 0, 6);
            $totalDraft     = 0;
            $totalRejected  = 0;
            $totalSubmitted = 0;
            $sort           = 'terbaru';
        }

        return view('dataentry.pengajuan', compact(
            'faqs',
            'totalDraft',
            'totalRejected',
            'totalSubmitted',
            'sort',
            'unitName',
            'isPusatDe'
        ));
    }

    /**
     * Mengajukan satu FAQ (Draft / Ditolak) ke Validator Unit (jika Unit) atau Validator Admik (jika Pusat).
     */
    public function submitSingleFaq(Request $request, $id)
    {
        try {
            DB::beginTransaction();
            $faq = Faq::with(['versions', 'tags', 'direktorat'])->findOrFail($id);
            $this->assertDataEntryOwnership($faq);
            $latest = $faq->latest_version;
            $currentSt = strtolower((string) ($latest?->status ?? ''));

            if (!$latest || !in_array($currentSt, ['draf', 'draft', 'ditolak', 'rejected'], true)) {
                DB::rollBack();
                $msg = "FAQ {$id} sudah berstatus " . ($latest?->status ?? '-') . ' dan tidak dapat diajukan ulang dari menu ini.';
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return redirect()->back()->with('error', $msg);
            }

            $hasTags = ($faq->tags && $faq->tags->isNotEmpty()) || (!empty($latest->tags_draf) && is_array($latest->tags_draf));

            if (!$hasTags) {
                DB::rollBack();
                $msg = "Peringatan: FAQ {$id} belum memiliki Kata Kunci. Silakan lengkapi terlebih dahulu melalui tombol Ubah.";
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => $msg,
                    ], 422);
                }
                return redirect()->back()->with('error', $msg);
            }

            $targetStatus = $this->targetSubmitStatus($faq);
            if ($latest) {
                $wasRejected = in_array(strtolower((string) $latest->status), ['ditolak', 'rejected'], true);
                $latest->update([
                    'status'             => $targetStatus,
                    'rejected_by_stage'  => null,
                    'jawaban_sebelumnya' => $latest->jawaban_sebelumnya ?: ($wasRejected ? $latest->jawaban : null),
                    'updated_at'         => now(),
                ]);
                $faq->touch();

                FaqValidasiLog::record(
                    $faq->id,
                    $latest->id,
                    'pengajuan',
                    $wasRejected ? 'revisi' : 'ajukan',
                    Auth::id(),
                    $wasRejected
                        ? 'FAQ telah diperbaiki dan diajukan ulang oleh Data Entry.'
                        : 'FAQ diajukan oleh Data Entry.'
                );
                ActivityLog::record(
                    'faq',
                    $wasRejected ? 'revisi' : 'ajukan',
                    $wasRejected ? 'Mengajukan Ulang Revisi FAQ' : 'Mengajukan FAQ',
                    "{$latest->id} — {$faq->pertanyaan}",
                    'faq',
                    (string) $faq->id,
                    $targetStatus,
                    'validasi'
                );
            }

            DB::commit();

            $destLabel = $targetStatus === 'Menunggu Validasi Unit' ? 'Validator Unit' : 'Validator Admik';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => "FAQ {$id} berhasil diajukan ke {$destLabel}.",
                ]);
            }

            return redirect()->back()->with('success', "FAQ {$id} berhasil diajukan ke {$destLabel}!");
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            DB::rollBack();
            throw $e;
        } catch (Throwable $e) {
            DB::rollBack();
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mengajukan FAQ: ' . $e->getMessage(),
                ], 500);
            }
            return redirect()->back()->with('error', 'Gagal mengajukan FAQ: ' . $e->getMessage());
        }
    }

    /**
     * Mengajukan banyak FAQ sekaligus (checklist) ke Validator Unit / Validator Admik sesuai unit asal.
     */
    public function bulkSubmitFaq(Request $request)
    {
        $ids = array_filter((array) $request->input('faq_ids', []));
        if (empty($ids)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Pilih minimal 1 FAQ terlebih dahulu.'], 422);
            }
            return redirect()->back()->with('error', 'Pilih minimal 1 FAQ menggunakan checklist terlebih dahulu.');
        }

        try {
            DB::beginTransaction();
            $faqs = Faq::with(['versions', 'tags', 'direktorat'])->whereIn('id', $ids)->get();
            $count = 0;
            $incompleteIds = [];

            foreach ($faqs as $faq) {
                $this->assertDataEntryOwnership($faq);
                $latestVer = $faq->latest_version;
                $hasTags = ($faq->tags && $faq->tags->isNotEmpty()) || (!empty($latestVer?->tags_draf) && is_array($latestVer->tags_draf));
                if (!$hasTags) {
                    $incompleteIds[] = $faq->id;
                }
            }

            if (!empty($incompleteIds)) {
                DB::rollBack();
                $listStr = implode(', ', $incompleteIds);
                $msg = "Peringatan: FAQ ({$listStr}) belum memiliki Kata Kunci. Silakan lengkapi terlebih dahulu sebelum diajukan.";
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => $msg,
                    ], 422);
                }
                return redirect()->back()->with('error', $msg);
            }

            foreach ($faqs as $faq) {
                $latest = $faq->latest_version;
                if ($latest && in_array(strtolower((string) $latest->status), ['draf', 'draft', 'ditolak', 'rejected'], true)) {
                    $wasRejected  = in_array(strtolower((string) $latest->status), ['ditolak', 'rejected'], true);
                    $targetStatus = $this->targetSubmitStatus($faq);
                    $latest->update([
                        'status'             => $targetStatus,
                        'rejected_by_stage'  => null,
                        'jawaban_sebelumnya' => $latest->jawaban_sebelumnya ?: ($wasRejected ? $latest->jawaban : null),
                        'updated_at'         => now(),
                    ]);
                    $faq->touch();
                    FaqValidasiLog::record(
                        $faq->id,
                        $latest->id,
                        'pengajuan',
                        $wasRejected ? 'revisi' : 'ajukan',
                        Auth::id(),
                        $wasRejected
                            ? 'FAQ diperbaiki dan diajukan ulang secara massal oleh Data Entry.'
                            : 'FAQ diajukan secara massal oleh Data Entry.'
                    );
                    ActivityLog::record(
                        'faq',
                        $wasRejected ? 'revisi' : 'ajukan',
                        $wasRejected ? 'Mengajukan Ulang Revisi FAQ (Massal)' : 'Mengajukan FAQ (Massal)',
                        "{$latest->id} — {$faq->pertanyaan}",
                        'faq',
                        (string) $faq->id,
                        $targetStatus,
                        'validasi'
                    );
                    $count++;
                }
            }

            DB::commit();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'count'   => $count,
                    'message' => "{$count} FAQ berhasil diajukan ke Validator.",
                ]);
            }

            return redirect()->back()->with('success', "{$count} FAQ berhasil diajukan ke Validator!");
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            DB::rollBack();
            throw $e;
        } catch (Throwable $e) {
            DB::rollBack();
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mengajukan FAQ massal: ' . $e->getMessage(),
                ], 500);
            }
            return redirect()->back()->with('error', 'Gagal mengajukan FAQ massal: ' . $e->getMessage());
        }
    }

    /**
     * Menu 2 (Tampilan 1 - Input Satuan): Menampilkan form Buat FAQ khusus unitnya.
     */
    public function create(Request $request)
    {
        DaftarPustaka::ensurePublicPrivateEnum();
        FaqVersion::ensureIndonesianStatusEnum();
        FaqVersion::processDueScheduledPublications();

        $ownDirId      = Auth::user()?->getEffectiveDirektoratId() ?? 1;
        $newFaqId      = Faq::generateNextId();
        $tags          = Tag::orderBy('nama', 'asc')->get();
        $daftarPustaka = DaftarPustaka::orderBy('id', 'desc')->get();
        $allFaqs       = Faq::with(['versions', 'tags'])
            ->where('tDirektorat_id', $ownDirId)
            ->orderBy('id', 'asc')
            ->get();

        $selectedExistingFaq = null;
        if ($request->filled('faq_id')) {
            $selectedExistingFaq = $allFaqs->firstWhere('id', $request->query('faq_id'));
        }

        return view('dataentry.buatfaq', compact(
            'newFaqId',
            'tags',
            'daftarPustaka',
            'allFaqs',
            'selectedExistingFaq'
        ));
    }

    /**
     * Menu 2 (Tampilan 2 - Pratinjau Unggahan): Menampilkan tabel pratinjau hasil konversi file Excel/CSV/PDF.
     */
    public function pratinjau(Request $request)
    {
        $items = session('uploaded_faqs', []);
        $fileName = session('uploaded_filename', 'Belum ada file diunggah');

        // Jika pengguna mengakses langsung URL pratinjau saat sesi kosong, tampilkan contoh sesuai desain
        if (empty($items)) {
            $nextIdStr = Faq::generateNextId();
            $startNum = (int) preg_replace('/\D/', '', $nextIdStr) ?: 1;

            $items = [
                [
                    'row_key'        => sprintf('FAQ-%04d-V1', $startNum),
                    'id'             => sprintf('FAQ-%04d', $startNum),
                    'version_id'     => sprintf('FAQ-%04d-V1', $startNum),
                    'version'        => 'Versi 1',
                    'is_new_version' => false,
                    'pertanyaan'     => 'Bagaimana prosedur pengajuan cuti akademik?',
                    'jawaban'        => 'Pengajuan cuti dilakukan melalui layanan akademik sebelum batas kalender. Konsultasikan ke dosen pembimbing akademik (PA) terlebih dahulu.',
                    'tags'           => ['cuti akademik', 'pengajuan', 'mahasiswa S1', 'Akademik'],
                    'pustaka_judul'  => 'Pedoman Akademik 2026/2027',
                    'pustaka_bagian' => 'Bagian Cuti Akademik',
                    'status'         => 'ready',
                    'checked'        => true,
                ],
                [
                    'row_key'        => sprintf('FAQ-%04d-V1', $startNum + 1),
                    'id'             => sprintf('FAQ-%04d', $startNum + 1),
                    'version_id'     => sprintf('FAQ-%04d-V1', $startNum + 1),
                    'version'        => 'Versi 1',
                    'is_new_version' => false,
                    'pertanyaan'     => 'Apa syarat mengambil mata kuliah di luar program studi?',
                    'jawaban'        => 'Mahasiswa dapat mengambil mata kuliah lintas prodi dengan persetujuan dosen PA dan kuota tersedia.',
                    'tags'           => [],
                    'pustaka_judul'  => 'Pedoman Akademik 2026/2027',
                    'pustaka_bagian' => 'Bagian Lintas Prodi',
                    'status'         => 'incomplete',
                    'checked'        => false,
                ],
                [
                    'row_key'        => sprintf('FAQ-%04d-V1', $startNum + 2),
                    'id'             => sprintf('FAQ-%04d', $startNum + 2),
                    'version_id'     => sprintf('FAQ-%04d-V1', $startNum + 2),
                    'version'        => 'Versi 1',
                    'is_new_version' => false,
                    'pertanyaan'     => 'Bagaimana cara mengajukan beasiswa UBAYA?',
                    'jawaban'        => 'Pendaftaran beasiswa dibuka sesuai jadwal, pastikan melengkapi berkas seperti transkrip nilai dan surat rekomendasi.',
                    'tags'           => ['beasiswa', 'syarat', 'UBAYA'],
                    'pustaka_judul'  => 'Pedoman Akademik 2026/2027',
                    'pustaka_bagian' => 'Bagian Beasiswa',
                    'status'         => 'ready',
                    'checked'        => true,
                ],
                [
                    'row_key'        => sprintf('FAQ-%04d-V1', $startNum + 3),
                    'id'             => sprintf('FAQ-%04d', $startNum + 3),
                    'version_id'     => sprintf('FAQ-%04d-V1', $startNum + 3),
                    'version'        => 'Versi 1',
                    'is_new_version' => false,
                    'pertanyaan'     => 'Kapan jadwal semester genap 2026/2027 dimulai?',
                    'jawaban'        => 'Semester genap 2026/2027 dimulai sesuai kalender akademik yang ditetapkan. Pantau pengumuman resmi universitas.',
                    'tags'           => ['KRS', 'jadwal', 'semester genap'],
                    'pustaka_judul'  => '',
                    'pustaka_bagian' => 'Kalender Akademik',
                    'status'         => 'incomplete',
                    'checked'        => false,
                ],
                [
                    'row_key'        => sprintf('FAQ-%04d-V1', $startNum + 4),
                    'id'             => sprintf('FAQ-%04d', $startNum + 4),
                    'version_id'     => sprintf('FAQ-%04d-V1', $startNum + 4),
                    'version'        => 'Versi 1',
                    'is_new_version' => false,
                    'pertanyaan'     => 'Mata kuliah apa saja yang sudah bisa diambil?',
                    'jawaban'        => 'Daftar mata kuliah yang tersedia tercantum di buku panduan prodi masing-masing. Konsultasikan dengan dosen wali.',
                    'tags'           => ['lintas prodi', 'syarat', 'mata kuliah'],
                    'pustaka_judul'  => '',
                    'pustaka_bagian' => 'Bagian Kurikulum',
                    'status'         => 'incomplete',
                    'checked'        => false,
                ],
            ];
            $fileName = 'FAQ_Akademik_2026.xlsx';
            session([
                'uploaded_faqs'     => $items,
                'uploaded_filename' => $fileName,
            ]);
        }

        $tags = Tag::orderBy('nama', 'asc')->get();
        $daftarPustaka = DaftarPustaka::orderBy('id', 'desc')->get();

        return view('dataentry.preview', compact('items', 'fileName', 'tags', 'daftarPustaka'));
    }

    /**
     * Membaca file Excel (.xlsx), CSV (.csv), atau PDF (.pdf) yang diunggah pengguna
     * menggunakan FileImportParser dan menampilkan hasilnya di halaman Pratinjau.
     */
    public function uploadExcel(Request $request)
    {
        $request->validate([
            'file_faq' => 'required|file|max:10240',
        ], [
            'file_faq.required' => 'Silakan pilih file Excel / CSV / PDF terlebih dahulu.',
            'file_faq.max'      => 'Ukuran file maksimal 10MB.',
        ]);

        $file = $request->file('file_faq');
        $filename = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension());

        if (!in_array($extension, ['xlsx', 'xls', 'csv', 'txt', 'pdf'])) {
            return redirect()->back()->with('error', 'Format file tidak didukung. Gunakan file .XLSX, .CSV, atau .PDF.');
        }

        // Hitung nomor urut ID FAQ berikutnya dari database
        $nextIdStr = Faq::generateNextId();
        $startNum = (int) preg_replace('/\D/', '', $nextIdStr) ?: 1;

        // Baca isi file sebenarnya menggunakan FileImportParser
        $rawRows = FileImportParser::parseRows($file->getRealPath(), $extension);
        $faqs = FileImportParser::mapRowsToFaqPreview($rawRows, $startNum);

        if (empty($faqs)) {
            return redirect()->back()->with(
                'error',
                "File {$filename} tidak berisi baris pertanyaan & jawaban yang dapat dibaca. Pastikan mengikuti format kolom: Kolom A: Pertanyaan | Kolom B: Jawaban | Kolom C: Kata Kunci."
            );
        }

        session([
            'uploaded_filename' => $filename,
            'uploaded_faqs'     => $faqs,
        ]);

        return redirect()->route('dataentry.pratinjau')
            ->with('success', 'Berhasil membaca ' . count($faqs) . " baris FAQ dari file {$filename}!");
    }

    /**
     * Memperbarui satu baris item di dalam sesi Pratinjau Unggahan (via AJAX / Form).
     */
    public function updatePreviewItem(Request $request)
    {
        $rowId = $request->input('id');
        $pertanyaan = trim((string) $request->input('pertanyaan', ''));
        $jawaban = trim((string) $request->input('jawaban', ''));
        $tagsRaw = trim((string) $request->input('tags', ''));
        $pustakaJudul = trim((string) $request->input('pustaka_judul', ''));
        $pustakaBagian = trim((string) $request->input('pustaka_bagian', ''));

        $rawTagList = array_values(array_filter(
            array_map('trim', preg_split('/[,;\r\n|]+/', $tagsRaw)),
            fn($t) => $t !== ''
        ));
        $tags = FileImportParser::resolveMatchingSystemTags($rawTagList);

        $similarityService = new FaqSimilarityService();
        $analysis = $similarityService->analyzeQuestion($pertanyaan, null, 50.0, $jawaban);
        $hasExactDraftMatch = (bool) ($analysis['has_exact_draft_match'] ?? false);

        $isReady = ($pertanyaan !== '' && $jawaban !== '' && !empty($tags) && !$hasExactDraftMatch);
        $status = $isReady ? 'ready' : 'incomplete';

        $items = session('uploaded_faqs', []);
        $updatedItem = null;

        foreach ($items as &$item) {
            $itemKey = $item['row_key'] ?? $item['version_id'] ?? $item['id'];
            if ($itemKey === $rowId || $item['id'] === $rowId) {
                $item['pertanyaan']            = $pertanyaan;
                $item['jawaban']               = $jawaban;
                $item['tags']                  = $tags;
                $item['pustaka_judul']         = $pustakaJudul;
                $item['pustaka_bagian']        = $pustakaBagian !== '' ? $pustakaBagian : 'Dokumen Rujukan Resmi';
                $item['status']                = $status;
                $item['checked']               = $isReady && !($analysis['has_exact_match'] ?? false);
                $item['has_exact_match']       = (bool) ($analysis['has_exact_match'] ?? false);
                $item['exact_match']           = $analysis['exact_match'] ?? null;
                $item['has_exact_draft_match'] = $hasExactDraftMatch;
                $item['exact_draft_match']     = $analysis['exact_draft_match'] ?? null;
                $item['similar_candidates']    = $analysis['candidates'] ?? [];
                $item['max_similarity']        = $analysis['max_similarity'] ?? 0.0;
                $updatedItem = $item;
                break;
            }
        }
        unset($item);

        session(['uploaded_faqs' => $items]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'item'   => $updatedItem,
            ]);
        }

        return redirect()->route('dataentry.pratinjau')->with('success', "Baris {$rowId} berhasil diperbarui.");
    }

    /**
     * Menghapus satu baris dari sesi Pratinjau Unggahan.
     */
    public function deletePreviewItem(Request $request)
    {
        $rowId = $request->input('id');
        $items = session('uploaded_faqs', []);

        $items = array_values(array_filter($items, function ($item) use ($rowId) {
            $itemKey = $item['row_key'] ?? $item['version_id'] ?? $item['id'];
            return $itemKey !== $rowId && $item['id'] !== $rowId;
        }));
        session(['uploaded_faqs' => $items]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => 'success']);
        }

        return redirect()->route('dataentry.pratinjau')->with('success', "Baris {$rowId} dihapus dari pratinjau.");
    }

    /**
     * Menyimpan sebagai Draft atau Mengajukan Validasi ke Validator dari halaman Pratinjau Unggahan.
     * Data disimpan ke tfaqs, tfaqsversion, ttag, tdetail_faqs, dan tdaftarpustaka.
     */
    public function submitPratinjau(Request $request)
    {
        $action = $request->input('action', 'submit'); // 'draft' atau 'submit'
        $selectedIds = $request->input('selected_ids', []);
        $itemsJson = $request->input('items_json');

        // Jika frontend mengirimkan state terbaru dari tabel (termasuk hasil edit inline), sinkronkan terlebih dahulu
        if (!empty($itemsJson)) {
            $decoded = json_decode($itemsJson, true);
            if (is_array($decoded)) {
                $items = $decoded;
            }
        }

        if (empty($items)) {
            $items = session('uploaded_faqs', []);
        }

        if (empty($selectedIds)) {
            return redirect()->back()->with('error', 'Pilih minimal 1 FAQ menggunakan kotak centang terlebih dahulu.');
        }

        $isSubmitting = ($action === 'submit');
        $status       = $isSubmitting ? $this->targetSubmitStatus() : 'Draf';
        $userId       = Auth::id() ?? User::where('tRoles_id', 2)->value('id') ?? 1;
        $ownDirId     = Auth::user()?->getEffectiveDirektoratId() ?? 1;
        $similarityService = new FaqSimilarityService();

        $missingTagsOrSource = [];
        $exactDraftConflicts = [];

        foreach ($items as $item) {
            $itemKey = $item['row_key'] ?? $item['version_id'] ?? $item['id'];
            if (in_array($itemKey, $selectedIds) || in_array($item['id'], $selectedIds)) {
                $pertanyaanText = trim((string) ($item['pertanyaan'] ?? ''));
                $jawabanText = trim((string) ($item['jawaban'] ?? ''));
                $itemTags = is_array($item['tags'] ?? null) ? array_filter($item['tags'], fn($t) => trim((string) $t) !== '') : [];

                $draftMatch = $similarityService->findExactDraftMatch($pertanyaanText, $jawabanText);
                if ($draftMatch !== null) {
                    $exactDraftConflicts[] = ($item['id'] ?? $itemKey) . " (sama persis dengan Draf {$draftMatch['id']} / {$draftMatch['version_id']})";
                }

                if ($isSubmitting && empty($itemTags)) {
                    $missingTagsOrSource[] = $item['id'] ?? $itemKey;
                }
            }
        }

        if (!empty($exactDraftConflicts)) {
            return redirect()->back()->with(
                'error',
                'Peringatan: Tidak dapat melanjutkan karena Pertanyaan dan Jawaban sama persis dengan FAQ berstatus Draf yang sudah ada: ' . implode(', ', $exactDraftConflicts) . '.'
            );
        }

        if ($isSubmitting && !empty($missingTagsOrSource)) {
            return redirect()->back()->with(
                'error',
                'Peringatan: FAQ (' . implode(', ', $missingTagsOrSource) . ') belum memiliki Kata Kunci. Silakan lengkapi melalui tombol Ubah sebelum mengajukan validasi.'
            );
        }

        try {
            DaftarPustaka::ensurePublicPrivateEnum();
            FaqVersion::ensureIndonesianStatusEnum();
            DB::beginTransaction();
            $savedCount = 0;
            $remainingItems = [];

            foreach ($items as $item) {
                $itemKey = $item['row_key'] ?? $item['version_id'] ?? $item['id'];
                if (in_array($itemKey, $selectedIds) || in_array($item['id'], $selectedIds)) {
                    $pertanyaanText = trim((string) ($item['pertanyaan'] ?? ''));

                    $candidateId = trim((string) ($item['id'] ?? ''));
                    if ($candidateId === '' || Faq::where('id', $candidateId)->exists()) {
                        $faqId = Faq::generateNextId();
                    } else {
                        $faqId = $candidateId;
                    }

                    $faq = Faq::create([
                        'id'             => $faqId,
                        'id_dataentry'   => $userId,
                        'tDirektorat_id' => $ownDirId,
                        'pertanyaan'     => $pertanyaanText,
                    ]);
                    $versionId = $faqId . '-V1';

                    $pustakaId = null;
                    $pustakaJudul = trim((string) ($item['pustaka_judul'] ?? ''));
                    if ($pustakaJudul !== '' && !in_array(strtolower($pustakaJudul), ['belum diisi', 'tidak ada (opsional)'], true)) {
                        $dp = DaftarPustaka::where('judul', $pustakaJudul)
                            ->orWhere('link', $pustakaJudul)
                            ->first();
                        if (!$dp) {
                            $dp = DaftarPustaka::firstOrCreate([
                                'link' => substr($pustakaJudul, 0, 45),
                            ], [
                                'judul' => substr($pustakaJudul, 0, 100),
                            ]);
                        }
                        $pustakaId = $dp->id;
                    }

                    FaqVersion::create([
                        'id'                 => $versionId,
                        'tDaftarPustakas_id' => $pustakaId,
                        'tFaqs_id'           => $faqId,
                        'id_validator'       => null,
                        'jawaban'            => $item['jawaban'] ?? '',
                        'status'             => $status,
                        'rejected_by_stage'  => null,
                        'catatan'            => null,
                    ]);

                    if ($isSubmitting) {
                        FaqValidasiLog::record(
                            $faqId,
                            $versionId,
                            'pengajuan',
                            'ajukan',
                            $userId,
                            'FAQ diunggah dari pratinjau berkas dan diajukan oleh Data Entry.'
                        );
                        ActivityLog::record(
                            'faq',
                            'ajukan',
                            'Mengunggah & Mengajukan FAQ',
                            "{$versionId} — {$pertanyaanText}",
                            'faq',
                            (string) $faqId,
                            $status,
                            'validasi',
                            (int) $userId
                        );
                    }

                    if (!empty($item['tags']) && is_array($item['tags'])) {
                        $tagIds = [];
                        $resolvedTags = FileImportParser::resolveMatchingSystemTags($item['tags']);
                        foreach ($resolvedTags as $tagName) {
                            $clean = substr(trim((string) $tagName), 0, 100);
                            if ($clean !== '') {
                                $existingTag = Tag::whereRaw('LOWER(nama) = ?', [mb_strtolower($clean, 'UTF-8')])->first();
                                $t = $existingTag ?: Tag::firstOrCreate(['nama' => $clean]);
                                $tagIds[] = $t->id;
                            }
                        }
                        if (!empty($tagIds)) {
                            $faq->tags()->syncWithoutDetaching(array_unique($tagIds));
                        }
                    }

                    $savedCount++;
                } else {
                    $remainingItems[] = $item;
                }
            }

            DB::commit();

            if (empty($remainingItems)) {
                session()->forget(['uploaded_faqs', 'uploaded_filename']);
            } else {
                session(['uploaded_faqs' => $remainingItems]);
            }

            $msg = $isSubmitting
                ? "{$savedCount} FAQ berhasil diajukan ke Validator untuk diperiksa!"
                : "{$savedCount} FAQ berhasil disimpan sebagai Draf di Pengajuan FAQ!";

            return redirect()->route($isSubmitting ? 'dataentry.daftarFAQ' : 'dataentry.pengajuan')->with('success', $msg);

        } catch (Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menyimpan FAQ dari pratinjau: ' . $e->getMessage());
        }
    }

    /**
     * Unduh Template Excel (.xlsx) asli untuk Unggah File FAQ (Kolom A: Pertanyaan, Kolom B: Jawaban, Kolom C: Kata Kunci).
     */
    public function downloadTemplateFaq()
    {
        $headers = ['Pertanyaan', 'Jawaban', 'Kata Kunci'];
        $rows = [
            [
                'Bagaimana prosedur pengajuan cuti akademik?',
                'Pengajuan cuti dilakukan melalui layanan akademik sebelum batas kalender akademik dan disetujui Dosen Wali.',
                'Fakultas Teknik, Akademik, Cuti Akademik',
            ],
            [
                'Bagaimana cara mengajukan beasiswa UBAYA?',
                'Pendaftaran beasiswa dibuka sesuai jadwal kemahasiswaan dengan melampirkan transkrip nilai dan surat rekomendasi.',
                'Umum, Beasiswa, Layanan Mahasiswa',
            ],
            [
                'Apa syarat mengambil mata kuliah lintas prodi?',
                'Mahasiswa dapat mengambil mata kuliah lintas prodi dengan persetujuan dosen PA dan kuota kelas tersedia.',
                'Akademik, KRS, Rencana Studi',
            ],
        ];

        $filePath = FileImportParser::generateXlsx($headers, $rows, 'Template FAQ');

        return response()->download(
            $filePath,
            'Template_Unggah_FAQ_KMS.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    /**
     * Menyimpan FAQ baru (FAQ-XXXX-V1) ATAU menambah versi jawaban baru untuk FAQ yang dipilih (FAQ-XXXX-V2, dst.).
     */
    public function store(Request $request)
    {
        $request->validate([
            'pertanyaan'        => 'required|string',
            'jawaban'           => 'required|string',
            'status'            => 'nullable|in:draft,submitted',
            'tags'              => 'nullable|string',
            'pustaka_id'        => 'nullable|integer|exists:tdaftarpustaka,id',
            'sumber_type'       => 'nullable|in:link,upload,public,private,Public,Private',
            'sumber_visibility' => 'nullable|in:public,private,Public,Private',
            'sumber_link'       => 'nullable|string|max:60',
            'mode_faq'          => 'nullable|in:new,existing',
            'existing_faq_id'   => 'nullable|string|exists:tfaqs,id',
        ], [
            'pertanyaan.required' => 'Pertanyaan FAQ wajib diisi.',
            'jawaban.required'    => 'Jawaban FAQ wajib diisi.',
            'sumber_link.max'     => 'Panjang URL / rujukan link maksimal 60 karakter.',
        ]);

        try {
            DaftarPustaka::ensurePublicPrivateEnum();
            FaqVersion::ensureIndonesianStatusEnum();
            DB::beginTransaction();

            $userId         = Auth::id() ?? User::where('tRoles_id', 2)->value('id') ?? 1;
            $ownDirId       = Auth::user()?->getEffectiveDirektoratId() ?? 1;
            $isExistingMode = ($request->input('mode_faq') === 'existing' && $request->filled('existing_faq_id'));

            $similarityService = new FaqSimilarityService();
            $excludeCheckId = $isExistingMode ? $request->existing_faq_id : null;
            $exactDraftMatch = $similarityService->findExactDraftMatch($request->pertanyaan, $request->jawaban, $excludeCheckId);
            if ($exactDraftMatch !== null) {
                DB::rollBack();
                return redirect()->back()
                    ->withInput()
                    ->with(
                        'error',
                        "Peringatan: Tidak dapat menambahkan FAQ karena Pertanyaan dan Jawaban sama persis dengan FAQ berstatus Draft yang sudah ada ({$exactDraftMatch['id']} / {$exactDraftMatch['version_id']})."
                    );
            }

            if ($isExistingMode) {
                $faq = Faq::with(['versions', 'direktorat'])->findOrFail($request->existing_faq_id);
                $this->assertDataEntryOwnership($faq);
                $faqId = $faq->id;
                $latestExisting = $faq->latest_version;
                $latestExistingSt = $latestExisting ? strtolower((string) $latestExisting->status) : 'draf';
                if (FaqVersion::isWaitingValidation($latestExistingSt)) {
                    DB::rollBack();
                    return redirect()->back()
                        ->withInput()
                        ->with('error', "FAQ {$faq->id} sedang ditinjau validator dan tidak dapat diubah.");
                }
                if (!in_array($latestExistingSt, ['diterima', 'terbit', 'approved', 'active'], true)) {
                    DB::rollBack();
                    return redirect()->back()
                        ->withInput()
                        ->with('error', "Peringatan: Versi jawaban baru hanya dapat ditambahkan pada FAQ yang sudah berstatus Diterima atau Terbit ({$faqId} saat ini berstatus " . ($latestExisting?->status ?? 'Draf') . ").");
                }
                $versionId = $faq->generateNextVersionId();
            } else {
                $faqId = Faq::generateNextId();
                $faq = Faq::create([
                    'id'             => $faqId,
                    'id_dataentry'   => $userId,
                    'tDirektorat_id' => $ownDirId,
                    'pertanyaan'     => $request->pertanyaan,
                ]);
                $versionId = $faqId . '-V1';
            }

            $pustakaId = null;

            if ($request->filled('pustaka_id')) {
                $pustakaId = (int) $request->pustaka_id;
            } elseif ($request->filled('sumber_link')) {
                $linkText = substr(trim($request->sumber_link), 0, 60);

                $pustaka = DaftarPustaka::firstOrCreate([
                    'link' => $linkText,
                ], [
                    'judul'  => $linkText,
                    'upload' => null,
                ]);
                $pustakaId = $pustaka->id;
            }

            $rawStatus    = strtolower((string) $request->input('status', 'draft'));
            $isSubmitted  = in_array($rawStatus, ['submitted', 'menunggu validasi', 'menunggu validasi unit', 'menunggu validasi admik'], true);
            $status       = $isSubmitted ? $this->targetSubmitStatus($faq) : 'Draf';

            $tagIds = [];
            if ($request->filled('tags')) {
                $rawTags = explode(',', $request->tags);
                $resolvedTags = FileImportParser::resolveMatchingSystemTags($rawTags);
                foreach ($resolvedTags as $tagText) {
                    $cleanTag = substr(trim($tagText), 0, 100);
                    if ($cleanTag !== '') {
                        $existingTag = Tag::where('nama', $cleanTag)->first();
                        $t = $existingTag ?: Tag::firstOrCreate(['nama' => $cleanTag]);
                        $tagIds[] = $t->id;
                    }
                }
            }

            if ($isSubmitted && empty($tagIds)) {
                DB::rollBack();
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Peringatan: Kata Kunci wajib dilengkapi sebelum mengajukan FAQ ke Validator.');
            }

            FaqVersion::updateOrCreate(
                ['id' => $versionId],
                [
                    'tDaftarPustakas_id' => $pustakaId,
                    'tFaqs_id'           => $faqId,
                    'id_validator'       => null,
                    'jawaban'            => $request->jawaban,
                    'jawaban_sebelumnya' => null,
                    'status'             => $status,
                    'rejected_by_stage'  => null,
                    'catatan'            => null,
                ]
            );

            if ($isSubmitted) {
                FaqValidasiLog::record(
                    $faqId,
                    $versionId,
                    'pengajuan',
                    'ajukan',
                    $userId,
                    'FAQ diajukan oleh Data Entry.'
                );
                ActivityLog::record(
                    'faq',
                    'ajukan',
                    'Mengajukan FAQ',
                    "{$versionId} — {$request->pertanyaan}",
                    'faq',
                    (string) $faqId,
                    $status,
                    'validasi',
                    (int) $userId
                );
            }

            if ($isExistingMode) {
                FaqVersion::where('tFaqs_id', $faqId)
                    ->where('id', '!=', $versionId)
                    ->whereIn('status', ['Draf', 'Ditolak'])
                    ->delete();
                FaqVersion::syncLatestFlag($faqId);
                $faq->touch();
            }

            if (!empty($tagIds)) {
                $faq->tags()->syncWithoutDetaching(array_unique($tagIds));
            }

            DB::commit();

            $destText   = $status === 'Menunggu Validasi Unit' ? 'Validator Unit' : 'Validator Admik';
            $statusText = $isSubmitted ? "diajukan ke {$destText} untuk validasi" : 'disimpan sebagai draf di Pengajuan FAQ';
            return redirect()->route($isSubmitted ? 'dataentry.daftarFAQ' : 'dataentry.pengajuan')
                ->with('success', FaqVersion::formatVersiLabel($versionId) . " ({$faqId}) berhasil {$statusText}!");

        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            DB::rollBack();
            throw $e;
        } catch (Throwable $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menyimpan FAQ: ' . $e->getMessage());
        }
    }

    /**
     * Menampilkan detail FAQ (JSON untuk modal lihat detail).
     */
    public function show($id, Request $request)
    {
        DaftarPustaka::ensurePublicPrivateEnum();
        FaqVersion::ensureIndonesianStatusEnum();
        FaqVersion::processDueScheduledPublications();

        $faq = Faq::with([
            'direktorat',
            'validasiLogs.actor.direktorat',
            'versions.daftarPustaka',
            'versions.validator',
            'tags',
            'dataEntry',
        ])->findOrFail($id);

        $ownDirId  = Auth::user()?->getEffectiveDirektoratId() ?? 1;
        $isOwnUnit = ((int) ($faq->tDirektorat_id ?: 1) === $ownDirId);
        $hasTerbit = $faq->versions->contains(fn ($v) => strtolower((string) $v->status) === 'terbit');

        if (!$isOwnUnit && !$hasTerbit) {
            abort(403, 'Akses ditolak: Anda hanya dapat melihat FAQ non-terbit milik unit Anda sendiri.');
        }

        if ($request->expectsJson() || $request->ajax()) {
            $visibleVersions = $isOwnUnit
                ? $faq->versions
                : $faq->versions->filter(fn ($v) => strtolower((string) $v->status) === 'terbit')->values();
            $displayLatest = $isOwnUnit ? $faq->latest_version : $visibleVersions->first();
            $latestTs = $displayLatest?->updated_at ?? $displayLatest?->created_at ?? $faq->created_at;
            $st = \App\Models\LogMahasiswa::getFaqInteractionSummary([$faq->id])[$faq->id] ?? ['views' => 0, 'likes' => 0, 'dislikes' => 0];
            $unitNama = $faq->unit_name;

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'id'                 => $faq->id,
                    'pertanyaan'         => $faq->pertanyaan,
                    'created_at'         => $latestTs ? $latestTs->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') . ' WIB' : '-',
                    'data_entry'         => $faq->dataEntry?->nama,
                    'unit_id'            => (int) ($faq->tDirektorat_id ?: 1),
                    'unit_nama'          => $unitNama,
                    'is_pusat_unit'      => $faq->isPusatUnit(),
                    'is_own_unit'        => $isOwnUnit,
                    'tags'               => $faq->tags->pluck('nama'),
                    'views_count'        => $st['views'],
                    'likes_count'        => $st['likes'],
                    'dislikes_count'     => $st['dislikes'],
                    'latest_version'     => $displayLatest,
                    'rejected_by_stage'  => $displayLatest?->rejected_by_stage,
                    'rejection_label'    => ($displayLatest && $displayLatest->status === 'Ditolak')
                        ? $displayLatest->getRejectionBadgeLabel($unitNama)
                        : null,
                    'milestone_logs'     => $isOwnUnit
                        ? $faq->validasiLogs->map(fn ($l) => $l->toTimelineArray($unitNama))->values()
                        : [],
                    'versions'           => $visibleVersions->map(function ($v) use ($unitNama) {
                        $ts = $v->updated_at ?? $v->created_at;
                        $dp = $v->daftarPustaka;
                        $isFile = $dp ? !empty($dp->upload) : false;
                        return [
                            'id'                 => $v->id,
                            'versi_label'        => FaqVersion::formatVersiLabel($v->id),
                            'status'             => $v->status,
                            'rejected_by_stage'  => $v->rejected_by_stage,
                            'rejection_label'    => $v->status === 'Ditolak' ? $v->getRejectionBadgeLabel($unitNama) : null,
                            'jawaban'            => $v->jawaban,
                            'jawaban_sebelumnya' => $v->jawaban_sebelumnya,
                            'catatan'            => $v->catatan,
                            'validator'          => $v->validator?->nama,
                            'daftar_pustaka'     => $dp ? [
                                'id'       => $dp->id,
                                'judul'    => $dp->judul_tampil,
                                'link'     => $dp->link,
                                'is_file'  => $isFile,
                                'view_url' => $isFile ? route('dataentry.pustaka.view', $dp->id) : null,
                            ] : null,
                            'created_at'         => $v->created_at ? $v->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') . ' WIB' : '-',
                            'updated_at'         => $ts ? $ts->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') . ' WIB' : '-',
                        ];
                    }),
                ],
            ]);
        }

        return redirect()->route('dataentry.daftarFAQ');
    }

    /**
     * Menampilkan form edit FAQ atau tambah versi baru khusus milik unitnya.
     */
    public function edit(Request $request, $id)
    {
        DaftarPustaka::ensurePublicPrivateEnum();
        FaqVersion::ensureIndonesianStatusEnum();
        FaqVersion::processDueScheduledPublications();

        $faq = Faq::with(['versions.daftarPustaka', 'tags', 'direktorat'])->findOrFail($id);
        $this->assertDataEntryOwnership($faq);
        $latest = $faq->latest_version;
        $st = $latest ? strtolower((string) $latest->status) : 'draf';

        if (FaqVersion::isWaitingValidation($st)) {
            return redirect()->route('dataentry.daftarFAQ')
                ->with('error', "FAQ {$faq->id} sedang ditinjau validator dan tidak dapat diubah.");
        }

        $ownDirId      = Auth::user()?->getEffectiveDirektoratId() ?? 1;
        $tags          = Tag::orderBy('nama', 'asc')->get();
        $daftarPustaka = DaftarPustaka::orderBy('id', 'desc')->get();
        $allFaqs       = Faq::with(['versions', 'tags'])
            ->where('tDirektorat_id', $ownDirId)
            ->orderBy('id', 'asc')
            ->get();
        $forceNewVersion = in_array($st, ['diterima', 'terbit', 'approved', 'active'], true);

        return view('dataentry.buatfaq', [
            'faq'             => $faq,
            'isEdit'          => true,
            'forceNewVersion' => $forceNewVersion,
            'newFaqId'        => $faq->id,
            'nextVersionId'   => $faq->generateNextVersionId(),
            'latestVersion'   => $latest,
            'tags'            => $tags,
            'daftarPustaka'   => $daftarPustaka,
            'allFaqs'         => $allFaqs,
        ]);
    }

    /**
     * Memperbarui FAQ di database atau membuat versi jawaban baru (khusus unitnya).
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'pertanyaan'        => 'required|string',
            'jawaban'           => 'required|string',
            'status'            => 'nullable|in:draft,draf,submitted,Menunggu Validasi,Menunggu Validasi Unit,Menunggu Validasi Admik',
            'version_action'    => 'nullable|in:update_draft,new_version',
            'tags'              => 'nullable|string',
            'pustaka_id'        => 'nullable|integer|exists:tdaftarpustaka,id',
            'sumber_type'       => 'nullable|in:link,upload,public,private,Public,Private',
            'sumber_visibility' => 'nullable|in:public,private,Public,Private',
            'sumber_link'       => 'nullable|string|max:60',
        ]);

        try {
            DaftarPustaka::ensurePublicPrivateEnum();
            FaqVersion::ensureIndonesianStatusEnum();
            DB::beginTransaction();

            $faq = Faq::with(['versions', 'direktorat'])->findOrFail($id);
            $this->assertDataEntryOwnership($faq);
            $latest = $faq->latest_version;
            $currentStatus = $latest ? strtolower((string) $latest->status) : 'draf';

            if (FaqVersion::isWaitingValidation($currentStatus)) {
                DB::rollBack();
                return redirect()->route('dataentry.daftarFAQ')
                    ->with('error', "FAQ {$faq->id} sedang ditinjau validator dan tidak dapat diubah.");
            }

            $similarityService = new FaqSimilarityService();
            $exactDraftMatch = $similarityService->findExactDraftMatch($request->pertanyaan, $request->jawaban, $faq->id);
            if ($exactDraftMatch !== null) {
                DB::rollBack();
                return redirect()->back()
                    ->withInput()
                    ->with(
                        'error',
                        "Peringatan: Tidak dapat memperbarui FAQ karena Pertanyaan dan Jawaban sama persis dengan FAQ berstatus Draf yang sudah ada ({$exactDraftMatch['id']} / {$exactDraftMatch['version_id']})."
                    );
            }

            $faq->update([
                'pertanyaan' => $request->pertanyaan,
                'updated_at' => now(),
            ]);

            $pustakaId = null;

            if ($request->filled('pustaka_id')) {
                $pustakaId = (int) $request->pustaka_id;
            } elseif ($request->filled('sumber_link')) {
                $linkText = substr(trim($request->sumber_link), 0, 60);

                $pustaka = DaftarPustaka::firstOrCreate([
                    'link' => $linkText,
                ], [
                    'judul'  => $linkText,
                    'upload' => null,
                ]);
                $pustakaId = $pustaka->id;
            }

            $rawTargetStatus = strtolower((string) $request->input('status', 'draft'));
            $isSubmitted     = in_array($rawTargetStatus, ['submitted', 'menunggu validasi', 'menunggu validasi unit', 'menunggu validasi admik'], true);
            $targetStatus    = $isSubmitted ? $this->targetSubmitStatus($faq) : 'Draf';

            $tagIds = [];
            if ($request->filled('tags')) {
                $rawTags = explode(',', $request->tags);
                $resolvedTags = FileImportParser::resolveMatchingSystemTags($rawTags);
                foreach ($resolvedTags as $tagText) {
                    $cleanTag = substr(trim($tagText), 0, 100);
                    if ($cleanTag !== '') {
                        $existingTag = Tag::where('nama', $cleanTag)->first();
                        $t = $existingTag ?: Tag::firstOrCreate(['nama' => $cleanTag]);
                        $tagIds[] = $t->id;
                    }
                }
            }

            if ($isSubmitted && empty($tagIds)) {
                DB::rollBack();
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Peringatan: Kata Kunci wajib dilengkapi sebelum mengajukan FAQ ke Validator.');
            }

            $savedVersionId = $faq->generateNextVersionId();
            $existingTarget = $faq->versions->firstWhere('id', $savedVersionId);
            $sourceVer      = $existingTarget ?? $latest;
            $sourceStatus   = $sourceVer ? strtolower((string) $sourceVer->status) : '';
            $wasRejected    = in_array($sourceStatus, ['ditolak', 'rejected'], true);
            $isRevisingSameVersion = in_array($sourceStatus, ['ditolak', 'rejected', 'draf', 'draft'], true);
            $preservedCatatan = ($isRevisingSameVersion && $sourceVer && $sourceVer->catatan && !str_starts_with(trim((string) $sourceVer->catatan), '[PUBLISH_SCHEDULE|'))
                ? $sourceVer->catatan
                : null;
            $prevRejectedAnswer = $isRevisingSameVersion
                ? ($sourceVer?->jawaban_sebelumnya ?: ($wasRejected ? $sourceVer?->jawaban : null))
                : null;
            $preservedRejectionStage = (!$isSubmitted && $wasRejected) ? $sourceVer?->rejected_by_stage : null;

            FaqVersion::updateOrCreate(
                ['id' => $savedVersionId],
                [
                    'tDaftarPustakas_id' => $pustakaId,
                    'tFaqs_id'           => $faq->id,
                    'id_validator'       => null,
                    'jawaban'            => $request->jawaban,
                    'jawaban_sebelumnya' => $prevRejectedAnswer,
                    'status'             => $targetStatus,
                    'rejected_by_stage'  => $preservedRejectionStage,
                    'catatan'            => $preservedCatatan,
                ]
            );

            if ($isSubmitted) {
                FaqValidasiLog::record(
                    $faq->id,
                    $savedVersionId,
                    'pengajuan',
                    $wasRejected ? 'revisi' : 'ajukan',
                    Auth::id(),
                    $wasRejected
                        ? 'FAQ telah diperbaiki dan diajukan ulang oleh Data Entry.'
                        : 'FAQ diajukan oleh Data Entry.'
                );
                ActivityLog::record(
                    'faq',
                    $wasRejected ? 'revisi' : 'ajukan',
                    $wasRejected ? 'Mengajukan Ulang Revisi FAQ' : 'Mengajukan FAQ',
                    "{$savedVersionId} — {$request->pertanyaan}",
                    'faq',
                    (string) $faq->id,
                    $targetStatus,
                    'validasi'
                );
            }

            FaqVersion::where('tFaqs_id', $faq->id)
                ->where('id', '!=', $savedVersionId)
                ->whereIn('status', ['Draf', 'Ditolak'])
                ->delete();
            FaqVersion::syncLatestFlag($faq->id);

            $faq->tags()->sync(array_unique($tagIds));

            DB::commit();

            $destText   = $targetStatus === 'Menunggu Validasi Unit' ? 'Validator Unit' : 'Validator Admik';
            $statusText = $isSubmitted ? "diajukan ke {$destText}" : 'disimpan sebagai draf di Pengajuan FAQ';
            return redirect()->route($isSubmitted ? 'dataentry.daftarFAQ' : 'dataentry.pengajuan')
                ->with('success', FaqVersion::formatVersiLabel($savedVersionId) . " ({$faq->id}) berhasil diperbarui dan {$statusText}!");

        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            DB::rollBack();
            throw $e;
        } catch (Throwable $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui FAQ: ' . $e->getMessage());
        }
    }

    /**
     * Menghapus FAQ dan versinya dari database (khusus unitnya & belum diterima/terbit/menunggu validasi).
     */
    public function destroy(Request $request, $id)
    {
        $redirectRoute = $request->input('redirect_to') === 'pengajuan'
            ? 'dataentry.pengajuan'
            : 'dataentry.daftarFAQ';

        try {
            DB::beginTransaction();

            $faq = Faq::with('latestVersion')->findOrFail($id);
            $this->assertDataEntryOwnership($faq);
            $latest = $faq->latest_version;
            $st = $latest ? strtolower((string) $latest->status) : 'draf';

            if (FaqVersion::isWaitingValidation($st)) {
                DB::rollBack();
                return redirect()->route($redirectRoute)
                    ->with('error', "FAQ {$id} sedang dalam proses validasi dan tidak dapat dihapus.");
            }

            if (in_array($st, ['diterima', 'terbit', 'approved', 'active'], true)) {
                DB::rollBack();
                return redirect()->route($redirectRoute)
                    ->with('error', "FAQ {$id} telah diterima/terbit dan tidak dapat dihapus oleh Data Entry.");
            }

            $deletedPertanyaan = (string) $faq->pertanyaan;
            $faq->tags()->detach();
            $faq->versions()->delete();
            $faq->delete();

            DB::commit();

            ActivityLog::record(
                'faq',
                'hapus',
                'Menghapus FAQ',
                "{$id} — {$deletedPertanyaan}",
                'faq',
                (string) $id,
                'Dihapus',
                'danger'
            );

            return redirect()->route($redirectRoute)
                ->with('success', "FAQ {$id} berhasil dihapus.");

        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            DB::rollBack();
            throw $e;
        } catch (Throwable $e) {
            DB::rollBack();
            return redirect()->route($redirectRoute)
                ->with('error', 'Gagal menghapus FAQ: ' . $e->getMessage());
        }
    }

    /**
     * Live Check duplikasi identik (100%) & kemiripan makna pertanyaan FAQ (offline via FaqSimilarityService).
     * Alur:
     * 1. Normalisasi data input (lowercase, hapus tanda baca & spasi berlebih)
     * 2. Cek duplikat identik 100% terhadap FAQ berstatus Active/Approved (Active Publish) atau Submitted (Menunggu Validasi)
     * 3. Cari kandidat FAQ yang mirip dari database
     * 4. Hitung similarity score
     */
    public function checkDuplicate(Request $request, FaqSimilarityService $similarityService)
    {
        $keyword = trim((string) $request->query('q', $request->input('pertanyaan', '')));
        $answer = trim((string) $request->query('a', $request->input('jawaban', '')));
        $excludeFaqId = $request->query('exclude_id');

        if (mb_strlen($keyword) < 3) {
            return response()->json([
                'normalized_input'      => '',
                'has_exact_match'       => false,
                'exact_match'           => null,
                'has_exact_draft_match' => false,
                'exact_draft_match'     => null,
                'candidates'            => [],
                'duplicates'            => [],
            ]);
        }

        $result = $similarityService->analyzeQuestion($keyword, $excludeFaqId, 30.0, $answer);

        return response()->json([
            'normalized_input'      => $result['normalized_input'],
            'has_exact_match'       => $result['has_exact_match'],
            'exact_match'           => $result['exact_match'],
            'has_exact_draft_match' => $result['has_exact_draft_match'] ?? false,
            'exact_draft_match'     => $result['exact_draft_match'] ?? null,
            'candidates'            => $result['candidates'],
            'max_similarity'        => $result['max_similarity'],
            'duplicates'            => $result['candidates'],
        ]);
    }

    /* =========================================================================
     * MENU 3: DAFTAR KATA KUNCI (TABEL ttag) & IMPORT FILE KATA KUNCI
     * ========================================================================= */

    public function kataKunciIndex()
    {
        $tags = Tag::withCount('faqs')->orderBy('id', 'asc')->get();
        $previewKeywords = session('uploaded_keywords', []);
        $previewKeywordsFile = session('uploaded_keywords_file', null);

        return view('dataentry.katakunci', compact('tags', 'previewKeywords', 'previewKeywordsFile'));
    }

    public function kataKunciStore(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
        ], [
            'nama.required' => 'Nama kata kunci wajib diisi.',
        ]);

        $parts = preg_split('/[,;]+/', $request->nama);
        $added = 0;

        foreach ($parts as $p) {
            $clean = substr(trim($p), 0, 100);
            if ($clean !== '') {
                Tag::firstOrCreate(['nama' => $clean]);
                $added++;
            }
        }

        return redirect()->route('dataentry.katakunci')
            ->with('success', "{$added} kata kunci berhasil disimpan ke database!");
    }

    public function kataKunciUpdate(Request $request, $id)
    {
        $request->validate([
            'nama' => 'required|string|max:100',
        ]);

        $tag = Tag::findOrFail($id);
        $tag->update(['nama' => trim($request->nama)]);

        return redirect()->route('dataentry.katakunci')
            ->with('success', "Kata kunci berhasil diperbarui menjadi '{$tag->nama}'.");
    }

    public function kataKunciDestroy($id)
    {
        $tag = Tag::findOrFail($id);
        $nama = $tag->nama;
        $tag->faqs()->detach();
        $tag->delete();

        return redirect()->route('dataentry.katakunci')
            ->with('success', "Kata kunci '{$nama}' berhasil dihapus.");
    }

    public function kataKunciUpload(Request $request)
    {
        $request->validate([
            'file_katakunci' => 'required|file|max:10240',
        ], [
            'file_katakunci.required' => 'Pilih file Excel / CSV / PDF kata kunci terlebih dahulu.',
        ]);

        $file = $request->file('file_katakunci');
        $filename = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension());

        $rows = FileImportParser::parseRows($file->getRealPath(), $extension);
        $keywords = FileImportParser::mapRowsToKeywords($rows);

        if (empty($keywords)) {
            return redirect()->route('dataentry.katakunci')
                ->with('error', "Tidak ditemukan kata kunci yang dapat dibaca dari file {$filename}.");
        }

        session([
            'uploaded_keywords'      => $keywords,
            'uploaded_keywords_file' => $filename,
        ]);

        return redirect()->route('dataentry.katakunci')
            ->with('success', 'Berhasil membaca ' . count($keywords) . " kata kunci dari {$filename}. Silakan tinjau pratinjau di bawah sebelum disimpan!");
    }

    public function kataKunciSaveImport(Request $request)
    {
        $selectedKeywords = $request->input('keywords', []);
        if (empty($selectedKeywords)) {
            $selectedKeywords = session('uploaded_keywords', []);
        }

        $saved = 0;
        foreach ($selectedKeywords as $kw) {
            $clean = substr(trim((string) $kw), 0, 100);
            if ($clean !== '') {
                Tag::firstOrCreate(['nama' => $clean]);
                $saved++;
            }
        }

        session()->forget(['uploaded_keywords', 'uploaded_keywords_file']);

        return redirect()->route('dataentry.katakunci')
            ->with('success', "{$saved} kata kunci dari file import berhasil disimpan ke tabel ttag!");
    }

    public function kataKunciCancelImport()
    {
        session()->forget(['uploaded_keywords', 'uploaded_keywords_file']);
        return redirect()->route('dataentry.katakunci')->with('success', 'Pratinjau import kata kunci dibatalkan.');
    }

    public function downloadTemplateKataKunci()
    {
        $headers = ['No', 'Kata Kunci'];
        $rows = [
            ['1', 'cuti akademik'],
            ['2', 'beasiswa'],
            ['3', 'KRS'],
            ['4', 'transkrip nilai'],
            ['5', 'wisuda'],
        ];

        $filePath = FileImportParser::generateXlsx($headers, $rows, 'Template Kata Kunci');

        return response()->download(
            $filePath,
            'Template_Import_Kata_Kunci.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    /* =========================================================================
     * MENU 4: SUMBER PUSTAKA (TABEL tdaftarpustaka) & IMPORT FILE PUSTAKA
     * ========================================================================= */

    public function sumberPustakaIndex()
    {
        DaftarPustaka::ensurePublicPrivateEnum();
        $pustakas = DaftarPustaka::withCount('faqVersions')->orderBy('id', 'asc')->get();
        $faqCounts = DB::table('tfaqsversion')
            ->whereNotNull('tDaftarPustakas_id')
            ->select('tDaftarPustakas_id', DB::raw('COUNT(DISTINCT tFaqs_id) as total_faq'))
            ->groupBy('tDaftarPustakas_id')
            ->pluck('total_faq', 'tDaftarPustakas_id');
        foreach ($pustakas as $p) {
            $p->used_faqs_count = (int) ($faqCounts[$p->id] ?? 0);
        }
        $previewSources = session('uploaded_sources', []);
        $previewSourcesFile = session('uploaded_sources_file', null);

        return view('dataentry.sumberpustaka', compact('pustakas', 'previewSources', 'previewSourcesFile'));
    }

    public function sumberPustakaStore(Request $request)
    {
        DaftarPustaka::ensurePublicPrivateEnum();

        $request->validate([
            'judul'       => 'required|string|max:100',
            'source_kind' => 'required|in:link,upload',
            'link'        => 'nullable|string|max:60',
            'file_upload' => 'nullable|file|max:10240',
        ], [
            'judul.required' => 'Judul Dokumen / Tautan wajib diisi.',
            'judul.max'      => 'Judul maksimal 100 karakter.',
            'link.max'       => 'Link / Tautan sumber pustaka maksimal 60 karakter.',
        ]);

        $judulText = substr(trim($request->judul), 0, 100);
        $sourceKind = $request->input('source_kind', 'link');

        if ($sourceKind === 'upload') {
            if (!$request->hasFile('file_upload')) {
                return redirect()->back()->with('error', 'Untuk jenis input Dokumen, Anda wajib mengunggah file dokumen.');
            }

            $file = $request->file('file_upload');
            $filename = substr($file->getClientOriginalName(), 0, 60);

            DaftarPustaka::create([
                'judul'  => $judulText,
                'link'   => $filename,
                'upload' => file_get_contents($file->getRealPath()),
            ]);

            return redirect()->route('dataentry.sumberpustaka')
                ->with('success', "Dokumen '{$judulText}' berhasil diunggah ke Sumber Pustaka!");
        }

        if (!$request->filled('link')) {
            return redirect()->back()->with('error', 'Untuk jenis input Tautan, kolom Link / Tautan wajib diisi.');
        }

        $linkText = substr((string) (DaftarPustaka::normalizeLink($request->link) ?? trim($request->link)), 0, 60);
        DaftarPustaka::create([
            'judul'  => $judulText,
            'link'   => $linkText,
            'upload' => null,
        ]);

        return redirect()->route('dataentry.sumberpustaka')
            ->with('success', "Tautan sumber pustaka '{$judulText}' berhasil ditambahkan!");
    }

    public function sumberPustakaUpdate(Request $request, $id)
    {
        DaftarPustaka::ensurePublicPrivateEnum();

        $pustaka = DaftarPustaka::findOrFail($id);

        $request->validate([
            'judul'       => 'required|string|max:100',
            'link'        => 'nullable|string|max:60',
            'file_upload' => 'nullable|file|max:10240',
        ], [
            'judul.required' => 'Judul Dokumen / Tautan wajib diisi.',
            'link.max'       => 'Link / Tautan sumber pustaka maksimal 60 karakter.',
        ]);

        $newJudul = substr(trim($request->judul), 0, 100);
        $isFileRecord = !empty($pustaka->upload);

        if ($request->hasFile('file_upload')) {
            $file = $request->file('file_upload');
            $filename = substr($file->getClientOriginalName(), 0, 60);

            $pustaka->update([
                'judul'  => $newJudul,
                'link'   => $filename,
                'upload' => file_get_contents($file->getRealPath()),
            ]);

            return redirect()->route('dataentry.sumberpustaka')
                ->with('success', "Berkas sumber pustaka '{$newJudul}' berhasil diperbarui!");
        }

        if ($isFileRecord) {
            $pustaka->update([
                'judul' => $newJudul,
            ]);

            return redirect()->route('dataentry.sumberpustaka')
                ->with('success', "Dokumen sumber pustaka '{$newJudul}' berhasil diperbarui!");
        }

        if (!$request->filled('link')) {
            return redirect()->back()->with('error', 'Link sumber pustaka tidak boleh kosong.');
        }

        $newLink = substr((string) (DaftarPustaka::normalizeLink($request->link) ?? trim($request->link)), 0, 60);
        $pustaka->update([
            'judul' => $newJudul,
            'link'  => $newLink,
        ]);

        return redirect()->route('dataentry.sumberpustaka')
            ->with('success', "Sumber pustaka '{$newJudul}' berhasil diperbarui!");
    }

    public function sumberPustakaUpload(Request $request)
    {
        $request->validate([
            'file_pustaka' => 'required|file|max:10240',
        ]);

        $file = $request->file('file_pustaka');
        $filename = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension());

        $rows = FileImportParser::parseRows($file->getRealPath(), $extension);
        $sources = FileImportParser::mapRowsToSumberPustaka($rows);

        if (empty($sources)) {
            return redirect()->route('dataentry.sumberpustaka')
                ->with('error', "Tidak ditemukan daftar tautan sumber pustaka yang dapat dibaca dari file {$filename}. Pastikan file mengikuti format 2 kolom: (1. Judul Tautan, 2. Tautan/Link).");
        }

        session([
            'uploaded_sources'      => $sources,
            'uploaded_sources_file' => $filename,
        ]);

        return redirect()->route('dataentry.sumberpustaka')
            ->with('success', 'Berhasil membaca ' . count($sources) . " baris tautan dari {$filename}. Silakan pantau kesesuaian pada pratinjau di bawah!");
    }

    public function sumberPustakaSaveImport(Request $request)
    {
        DaftarPustaka::ensurePublicPrivateEnum();

        $selectedIndexes = $request->input('selected_indexes', []);
        $sources = session('uploaded_sources', []);

        $saved = 0;
        foreach ($sources as $idx => $src) {
            if (empty($selectedIndexes) || in_array((string) $idx, $selectedIndexes, true)) {
                $judulName = substr(trim($src['judul'] ?? ''), 0, 100);
                $linkName  = substr(trim($src['link'] ?? ''), 0, 60);

                if ($judulName === '' && $linkName !== '') {
                    $judulName = $linkName;
                }

                if ($linkName !== '') {
                    DaftarPustaka::updateOrCreate([
                        'link' => $linkName,
                    ], [
                        'judul'  => $judulName,
                        'upload' => null,
                    ]);
                    $saved++;
                }
            }
        }

        session()->forget(['uploaded_sources', 'uploaded_sources_file']);

        return redirect()->route('dataentry.sumberpustaka')
            ->with('success', "{$saved} tautan sumber pustaka berhasil disimpan ke tabel tdaftarpustaka!");
    }

    public function sumberPustakaCancelImport()
    {
        session()->forget(['uploaded_sources', 'uploaded_sources_file']);
        return redirect()->route('dataentry.sumberpustaka')->with('success', 'Pratinjau import sumber pustaka dibatalkan.');
    }

    public function sumberPustakaDestroy($id)
    {
        $pustaka = DaftarPustaka::withCount('faqVersions')->findOrFail($id);
        $nama = $pustaka->judul_tampil;
        if ($pustaka->faq_versions_count > 0) {
            return redirect()->route('dataentry.sumberpustaka')
                ->with('error', "Sumber pustaka '{$nama}' sedang digunakan oleh {$pustaka->faq_versions_count} versi FAQ dan tidak dapat dihapus.");
        }

        $pustaka->delete();

        return redirect()->route('dataentry.sumberpustaka')
            ->with('success', "Sumber pustaka '{$nama}' berhasil dihapus.");
    }

    public function downloadTemplatePustaka()
    {
        $headers = ['Judul Tautan', 'Tautan'];
        $rows = [
            ['Pedoman Akademik UBAYA 2026/2027', 'https://akademik.kampus.ac.id/pedoman-2026'],
            ['SOP Layanan Administrasi BAAK', 'https://baak.kampus.ac.id/standar-operasional'],
            ['Panduan KRS dan Perwalian Mahasiswa', 'https://my.ubaya.ac.id/panduan-krs-2026'],
        ];

        $filePath = FileImportParser::generateXlsx($headers, $rows, 'Template Sumber Pustaka');

        return response()->download(
            $filePath,
            'Template_Import_Sumber_Pustaka.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    /**
     * Menampilkan/meninjau file dokumen sumber pustaka secara langsung (inline view) dari tabel tdaftarpustaka.
     */
    public function viewPustaka($id)
    {
        $pustaka = DaftarPustaka::findOrFail($id);

        if (!empty($pustaka->upload)) {
            $filename = $pustaka->link ?: ('dokumen-sumber-' . $pustaka->id . '.pdf');
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

            $mime = null;
            if (function_exists('finfo_open')) {
                $finfo = @finfo_open(FILEINFO_MIME_TYPE);
                if ($finfo) {
                    $detected = @finfo_buffer($finfo, $pustaka->upload);
                    @finfo_close($finfo);
                    if ($detected && $detected !== 'application/octet-stream') {
                        $mime = $detected;
                    }
                }
            }

            if (!$mime) {
                $mime = match ($ext) {
                    'pdf'         => 'application/pdf',
                    'png'         => 'image/png',
                    'jpg', 'jpeg' => 'image/jpeg',
                    'gif'         => 'image/gif',
                    'webp'        => 'image/webp',
                    'txt'         => 'text/plain; charset=UTF-8',
                    'doc'         => 'application/msword',
                    'docx'        => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    default       => 'application/octet-stream',
                };
            }

            $safeInlineMimes = [
                'application/pdf',
                'image/png',
                'image/jpeg',
                'image/gif',
                'image/webp',
                'text/plain',
                'text/plain; charset=UTF-8',
            ];
            $safeFilename = str_replace(['"', "\r", "\n"], '', basename($filename));
            $isSafeInline = in_array($mime, $safeInlineMimes, true);

            return response($pustaka->upload)
                ->header('Content-Type', $isSafeInline ? $mime : 'application/octet-stream')
                ->header('X-Content-Type-Options', 'nosniff')
                ->header('Content-Disposition', ($isSafeInline ? 'inline' : 'attachment') . '; filename="' . $safeFilename . '"');
        }

        if (!empty($pustaka->link) && (str_starts_with($pustaka->link, 'http://') || str_starts_with($pustaka->link, 'https://'))) {
            return redirect()->away($pustaka->link);
        }

        return redirect()->back()->with('error', 'File dokumen pustaka tidak ditemukan.');
    }

    /**
     * Mengunduh file dokumen sumber pustaka dari tabel tdaftarpustaka (upload blob).
     */
    public function downloadPustaka($id)
    {
        $pustaka = DaftarPustaka::findOrFail($id);

        if (!empty($pustaka->upload)) {
            $filename = $pustaka->link ?: 'dokumen-sumber-' . $pustaka->id . '.pdf';

            return response($pustaka->upload)
                ->header('Content-Type', 'application/octet-stream')
                ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
        }

        if (!empty($pustaka->link)) {
            if (str_starts_with($pustaka->link, 'http://') || str_starts_with($pustaka->link, 'https://')) {
                return redirect()->away($pustaka->link);
            }
            return redirect()->back()->with('success', "Sumber Rujukan: {$pustaka->link}");
        }

        return redirect()->back()->with('error', 'Dokumen pustaka tidak ditemukan.');
    }
}
