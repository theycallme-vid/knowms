<?php

namespace App\Http\Controllers\validator;

use App\Http\Controllers\Concerns\HandlesFaqCatalogAndImport;
use App\Http\Controllers\Controller;
use App\Http\Controllers\PortalController;
use App\Models\ActivityLog;
use App\Models\DaftarPustaka;
use App\Models\Direktorat;
use App\Models\Faq;
use App\Models\FaqValidasiLog;
use App\Models\FaqVersion;
use App\Models\LogMahasiswa;
use App\Models\Tag;
use App\Models\User;
use App\Services\FaqSimilarityService;
use App\Services\FileImportParser;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class ValidatorFaqController extends Controller
{
    use HandlesFaqCatalogAndImport;

    protected function catalogRoutePrefix(?Request $request = null): string
    {
        return $this->routePrefix($request);
    }

    protected function catalogViewPrefix(): string
    {
        return 'validator';
    }

    private function isUnitContext(?Request $request = null): bool
    {
        if ($request && $request->routeIs('validator.unit.*')) {
            return true;
        }
        $user = Auth::user();
        return $user ? $user->isValidatorUnit() : false;
    }

    private function routePrefix(?Request $request = null): string
    {
        if ($request?->routeIs('superadmin.*') || Auth::user()?->isAdmin()) {
            return 'superadmin.';
        }
        return $this->isUnitContext($request) ? 'validator.unit.' : 'validator.';
    }

    private function assertUnitOwnership(Faq $faq, ?Request $request = null): void
    {
        if (!$this->isUnitContext($request)) {
            return;
        }
        $ownDirId = Auth::user()?->getEffectiveDirektoratId() ?? 1;
        if ((int) ($faq->tDirektorat_id ?: 1) !== $ownDirId) {
            abort(403, 'Akses ditolak: Anda hanya berwenang mengelola FAQ milik unit Anda sendiri.');
        }
    }

    /**
     * Petakan nama unit/fakultas ke kode 2 digit NRP pada PortalController::FAKULTAS_MAP.
     */
    private function resolveFacultyCodeForUnit(string $unitName): ?string
    {
        $normalize = static fn (string $s): string => (string) preg_replace(
            '/\s+/',
            ' ',
            str_replace('&', ' dan ', mb_strtolower(trim($s), 'UTF-8'))
        );

        $target = $normalize($unitName);
        if ($target === '') {
            return null;
        }

        foreach (PortalController::FAKULTAS_MAP as $code => $label) {
            if ($normalize($label) === $target) {
                return (string) $code;
            }
        }

        return null;
    }

    /**
     * Dashboard Validator dinamis:
     * - Validator Unit (/validator-unit/dashboard)
     * - Validator Pusat / ADMIK (/validator/dashboard)
     */
    public function dashboard(Request $request)
    {
        if ($this->isUnitContext($request)) {
            return $this->unitDashboard($request);
        }

        return $this->admikDashboard($request);
    }

    /**
     * Dashboard Validator Unit (/validator-unit/dashboard).
     */
    private function unitDashboard(Request $request)
    {

        if (auth()->check()) {
            auth()->user()->loadMissing(['role', 'direktorat']);
        }

        $ownDirId = Auth::user()?->getEffectiveDirektoratId() ?? 1;
        $unitName = Auth::user()?->getUnitName() ?? 'Unit Kerja';
        $nowJkt   = Carbon::now('Asia/Jakarta');

        $totalFaq             = 0;
        $totalFaqNonDraft     = 0;
        $terbitCount          = 0;
        $faqTerbitThisMonth   = 0;
        $disetujuiCount       = 0;
        $menungguUnitCount    = 0;
        $menungguAdmikCount   = 0;
        $ditolakCount         = 0;
        $draftCount           = 0;
        $overdueUnitCount     = 0;
        $staleFaqCount        = 0;
        $oldestStaleDays      = 0;
        $pendingQueueItems    = collect();
        $zeroResultKeywords   = collect();
        $zeroResultTotal      = 0;
        $facultyCode          = $this->resolveFacultyCodeForUnit($unitName);
        $isFacultyUnit        = ($facultyCode !== null);
        $zeroResultScopeLabel = $isFacultyUnit ? ('Mahasiswa ' . $unitName) : 'Mahasiswa Lintas Kampus';
        $totalViewsCount      = 0;
        $totalLikesCount      = 0;
        $totalDislikesCount   = 0;
        $helpfulRate          = null;
        $weeklyViewsCount     = 0;
        $faqInteractionRows   = [];
        $unitDataEntryCount   = 0;
        $unitValidatorCount   = 0;
        $recentUnitLogs       = collect();

        try {
            FaqVersion::ensureIndonesianStatusEnum();
            FaqVersion::processDueScheduledPublications();

            $pusatDirId       = Direktorat::pusatId();
            $monthStartStr    = $nowJkt->copy()->startOfMonth()->toDateTimeString();
            $overdueCutoffStr = $nowJkt->copy()->subDays(3)->toDateTimeString();
            $staleCutoffStr   = $nowJkt->copy()->subDays(180)->toDateTimeString();
            $oldestTerbitTs   = null;

            // 1) Agregasi status FAQ khusus unit ini (versi Draf yang memiliki versi Terbit tetap dihitung Terbit)
            $aggFaqRows = DB::table('tfaqs as f')
                ->leftJoin('tfaqsversion as fv', function ($j) {
                    $j->on('fv.tFaqs_id', '=', 'f.id')->where('fv.is_latest', 1);
                })
                ->whereRaw('COALESCE(f.tDirektorat_id, ?) = ?', [$pusatDirId, $ownDirId])
                ->selectRaw("CASE WHEN LOWER(COALESCE(fv.status, 'draf')) = 'draf' AND EXISTS (SELECT 1 FROM tfaqsversion fv_pub WHERE fv_pub.tFaqs_id = f.id AND LOWER(fv_pub.status) = 'terbit') THEN 'terbit' ELSE LOWER(COALESCE(fv.status, 'draf')) END as status_norm")
                ->selectRaw("CASE WHEN LOWER(COALESCE(fv.status, '')) = 'menunggu validasi unit' AND COALESCE(fv.updated_at, fv.created_at) <= ? THEN 1 ELSE 0 END as is_overdue_unit", [$overdueCutoffStr])
                ->selectRaw("CASE WHEN (LOWER(COALESCE(fv.status, '')) = 'terbit' OR (LOWER(COALESCE(fv.status, 'draf')) = 'draf' AND EXISTS (SELECT 1 FROM tfaqsversion fv_pub2 WHERE fv_pub2.tFaqs_id = f.id AND LOWER(fv_pub2.status) = 'terbit'))) AND COALESCE(fv.updated_at, fv.created_at, f.updated_at) <= ? THEN 1 ELSE 0 END as is_stale", [$staleCutoffStr])
                ->selectRaw("CASE WHEN (LOWER(COALESCE(fv.status, '')) = 'terbit' OR (LOWER(COALESCE(fv.status, 'draf')) = 'draf' AND EXISTS (SELECT 1 FROM tfaqsversion fv_pub3 WHERE fv_pub3.tFaqs_id = f.id AND LOWER(fv_pub3.status) = 'terbit'))) AND COALESCE(fv.updated_at, fv.created_at, f.created_at) >= ? THEN 1 ELSE 0 END as is_terbit_month", [$monthStartStr])
                ->selectRaw('COUNT(*) as total')
                ->selectRaw("MIN(CASE WHEN (LOWER(COALESCE(fv.status, '')) = 'terbit' OR (LOWER(COALESCE(fv.status, 'draf')) = 'draf' AND EXISTS (SELECT 1 FROM tfaqsversion fv_pub4 WHERE fv_pub4.tFaqs_id = f.id AND LOWER(fv_pub4.status) = 'terbit'))) THEN COALESCE(fv.updated_at, fv.created_at, f.updated_at) END) as oldest_terbit_ts")
                ->groupBy('status_norm', 'is_overdue_unit', 'is_stale', 'is_terbit_month')
                ->get();

            foreach ($aggFaqRows as $row) {
                $cnt = (int) $row->total;
                $totalFaq += $cnt;
                if ((int) $row->is_terbit_month === 1) {
                    $faqTerbitThisMonth += $cnt;
                }

                $st = (string) $row->status_norm;
                if ($st === 'terbit') {
                    $terbitCount += $cnt;
                    if ((int) $row->is_stale === 1) {
                        $staleFaqCount += $cnt;
                        if (!empty($row->oldest_terbit_ts)) {
                            $tsCandidate = Carbon::parse($row->oldest_terbit_ts)->timezone('Asia/Jakarta');
                            if ($oldestTerbitTs === null || $tsCandidate->lt($oldestTerbitTs)) {
                                $oldestTerbitTs = $tsCandidate;
                            }
                        }
                    }
                } elseif ($st === 'diterima') {
                    $disetujuiCount += $cnt;
                } elseif ($st === 'menunggu validasi unit') {
                    $menungguUnitCount += $cnt;
                    if ((int) $row->is_overdue_unit === 1) {
                        $overdueUnitCount += $cnt;
                    }
                } elseif (FaqVersion::isWaitingValidation($st)) {
                    $menungguAdmikCount += $cnt;
                } elseif ($st === 'ditolak') {
                    $ditolakCount += $cnt;
                } else {
                    $draftCount += $cnt;
                }
            }

            $totalFaqNonDraft = max(0, $totalFaq - $draftCount);
            $oldestStaleDays  = $oldestTerbitTs ? (int) $oldestTerbitTs->diffInDays($nowJkt) : 0;

            // 2) Top 5 antrean validasi unit (diurutkan paling lama menunggu agar SLA terjaga)
            $pendingQueueItems = Faq::with([
                'dataEntry',
                'versions' => fn ($q) => $q->orderByDesc('version_number')->orderBy('updated_at', 'desc'),
            ])
                ->where('tDirektorat_id', $ownDirId)
                ->whereLatestVersionIn(['Menunggu Validasi Unit'])
                ->orderByRaw('(SELECT COALESCE(fv_s.updated_at, fv_s.created_at) FROM tfaqsversion as fv_s WHERE fv_s.tFaqs_id = tfaqs.id AND fv_s.is_latest = 1 LIMIT 1) ASC')
                ->limit(5)
                ->get()
                ->map(function ($faq) use ($nowJkt) {
                    $latestVer  = $faq->latest_version ?? $faq->versions->first();
                    $pertanyaan = ($latestVer && !empty($latestVer->pertanyaan_draf))
                        ? (string) $latestVer->pertanyaan_draf
                        : (string) $faq->pertanyaan;
                    $refTs  = $latestVer?->updated_at ?? $latestVer?->created_at ?? $faq->updated_at ?? $faq->created_at ?? $nowJkt;
                    $refJkt = Carbon::parse($refTs)->timezone('Asia/Jakarta');

                    return (object) [
                        'id'              => $faq->id,
                        'versi'           => FaqVersion::formatVersiLabel($latestVer?->id),
                        'pertanyaan'      => $pertanyaan,
                        'data_entry_nama' => $faq->dataEntry?->nama ?? 'Data Entry',
                        'updated_label'   => $refJkt->translatedFormat('d M Y, H.i') . ' WIB',
                        'age_days'        => (int) $refJkt->diffInDays($nowJkt),
                        'is_overdue'      => $refJkt->lte($nowJkt->copy()->subDays(3)),
                    ];
                });

            // 3) Celah pengetahuan mahasiswa (pencarian tanpa hasil 30 hari terakhir)
            if (Schema::hasTable('tlogmahasiswa')) {
                $logWindowStart   = $nowJkt->copy()->subDays(29)->startOfDay();
                $ignoredLogTokens = ['buka-faq', 'buka-faq-guest', 'feedback-membantu', 'feedback-belum'];

                $fetchZeroRows = static function (?string $facCode) use ($logWindowStart) {
                    $q = DB::table('tlogmahasiswa')
                        ->leftJoin('tsession', 'tlogmahasiswa.tSession_id', '=', 'tsession.id')
                        ->whereNull('tlogmahasiswa.tFaqs_id')
                        ->where('tlogmahasiswa.hasil', 0)
                        ->where('tlogmahasiswa.waktu_pencarian', '>=', $logWindowStart);

                    if ($facCode !== null) {
                        $q->whereRaw("SUBSTR(TRIM(COALESCE(tsession.kode_fakultas, '')), 1, 2) = ?", [$facCode]);
                    }

                    return $q
                        ->selectRaw("LOWER(TRIM(SUBSTR(COALESCE(tlogmahasiswa.keyword, ''), 1, 120))) as kw_lower")
                        ->selectRaw("MIN(TRIM(SUBSTR(COALESCE(tlogmahasiswa.keyword, ''), 1, 120))) as kw_sample")
                        ->selectRaw('tsession.kode_fakultas as kode_fakultas')
                        ->selectRaw('COUNT(*) as cnt')
                        ->selectRaw('MAX(tlogmahasiswa.waktu_pencarian) as last_at')
                        ->groupBy('kw_lower', 'tsession.kode_fakultas')
                        ->get();
                };

                $buildZeroKeywords = static function ($rows) use ($ignoredLogTokens, $nowJkt): array {
                    $grouped = [];
                    $totalCnt = 0;

                    foreach ($rows as $zr) {
                        $cleanKw = trim((string) preg_replace('/\s+/', ' ', (string) ($zr->kw_sample ?? '')));
                        $kwLower = mb_strtolower($cleanKw);
                        if (mb_strlen($cleanKw) < 2 || in_array($kwLower, $ignoredLogTokens, true)) {
                            continue;
                        }

                        $kodeFak  = trim((string) ($zr->kode_fakultas ?? ''));
                        $segLabel = ($kodeFak === '' || strtoupper($kodeFak) === 'GUEST')
                            ? 'Tamu / Umum'
                            : PortalController::resolveNamaFakultas($kodeFak);

                        $tsVal = $zr->last_at ? Carbon::parse($zr->last_at)->timezone('Asia/Jakarta') : $nowJkt;
                        $cnt   = (int) $zr->cnt;
                        $totalCnt += $cnt;

                        if (!isset($grouped[$kwLower])) {
                            $grouped[$kwLower] = [
                                'keyword'  => $cleanKw,
                                'count'    => 0,
                                'last_at'  => $tsVal,
                                'segments' => [],
                            ];
                        }

                        $grouped[$kwLower]['count'] += $cnt;
                        if ($tsVal->gt($grouped[$kwLower]['last_at'])) {
                            $grouped[$kwLower]['last_at'] = $tsVal;
                        }
                        $grouped[$kwLower]['segments'][$segLabel] = ($grouped[$kwLower]['segments'][$segLabel] ?? 0) + $cnt;
                    }

                    $top = collect($grouped)
                        ->sort(function ($a, $b) {
                            if ($b['count'] !== $a['count']) {
                                return $b['count'] <=> $a['count'];
                            }
                            return $b['last_at']->timestamp <=> $a['last_at']->timestamp;
                        })
                        ->take(5)
                        ->map(function ($item) {
                            arsort($item['segments']);
                            $topSeg = (string) (array_key_first($item['segments']) ?? 'Mahasiswa');
                            return (object) [
                                'keyword'     => $item['keyword'],
                                'count'       => $item['count'],
                                'top_segment' => $topSeg,
                                'last_label'  => $item['last_at']->translatedFormat('d M, H.i') . ' WIB',
                            ];
                        })
                        ->values();

                    return [$top, $totalCnt];
                };

                if ($isFacultyUnit) {
                    [$zeroResultKeywords, $zeroResultTotal] = $buildZeroKeywords($fetchZeroRows($facultyCode));
                    $zeroResultScopeLabel = 'Mahasiswa ' . $unitName;
                } else {
                    [$zeroResultKeywords, $zeroResultTotal] = $buildZeroKeywords($fetchZeroRows(null));
                    $zeroResultScopeLabel = 'Mahasiswa Lintas Kampus';
                }
            }

            // 4) Kepuasan & performa FAQ Terbit milik unit
            $publishedFaqs = DB::table('tfaqs as f')
                ->whereRaw('COALESCE(f.tDirektorat_id, ?) = ?', [$pusatDirId, $ownDirId])
                ->whereExists(function ($sub) {
                    $sub->select(DB::raw(1))
                        ->from('tfaqsversion as fv')
                        ->whereColumn('fv.tFaqs_id', 'f.id')
                        ->whereRaw("LOWER(COALESCE(fv.status, '')) = 'terbit'");
                })
                ->select('f.id', 'f.pertanyaan')
                ->orderBy('f.id')
                ->get();

            $publishedIds       = $publishedFaqs->pluck('id')->map(fn ($id) => (string) $id)->all();
            $interactionSummary = !empty($publishedIds)
                ? LogMahasiswa::getFaqInteractionSummary($publishedIds)
                : [];

            foreach ($publishedFaqs as $pf) {
                $fid = (string) $pf->id;
                $st  = $interactionSummary[$fid] ?? ['views' => 0, 'likes' => 0, 'dislikes' => 0];
                $totalViewsCount    += $st['views'];
                $totalLikesCount    += $st['likes'];
                $totalDislikesCount += $st['dislikes'];
                $faqInteractionRows[] = [
                    'id'         => $fid,
                    'pertanyaan' => (string) $pf->pertanyaan,
                    'views'      => (int) $st['views'],
                    'likes'      => (int) $st['likes'],
                    'dislikes'   => (int) $st['dislikes'],
                    'edit_url'   => route('validator.unit.faq.edit', $fid),
                ];
            }

            $feedbackTotal = $totalLikesCount + $totalDislikesCount;
            $helpfulRate   = $feedbackTotal > 0
                ? (int) round(($totalLikesCount / $feedbackTotal) * 100)
                : null;

            if (!empty($publishedIds) && Schema::hasTable('tlogmahasiswa')) {
                $weeklyStart = $nowJkt->copy()->subDays(6)->startOfDay();
                $weeklyViewsCount = (int) DB::table('tlogmahasiswa')
                    ->whereIn('tFaqs_id', $publishedIds)
                    ->where('waktu_pencarian', '>=', $weeklyStart)
                    ->whereRaw("LOWER(COALESCE(jenis_interaksi, '')) NOT IN ('like', 'dislike')")
                    ->whereRaw("NOT (COALESCE(jenis_interaksi, '') = '' AND COALESCE(hasil, 0) = 0)")
                    ->count();
            }

            // 5) Ringkasan tim aktif unit ini
            $unitRoleCounts = User::where('is_active', true)
                ->where('tDirektorat_id', $ownDirId)
                ->selectRaw('tRoles_id, COUNT(*) as total')
                ->groupBy('tRoles_id')
                ->pluck('total', 'tRoles_id');
            $unitDataEntryCount = (int) ($unitRoleCounts[2] ?? 0);
            $unitValidatorCount = (int) ($unitRoleCounts[3] ?? 0);

            // 6) Aktivitas & progres terbaru unit (1 status terakhir per FAQ; catatan hanya untuk penolakan)
            if (Schema::hasTable('tfaq_validasi_log')) {
                $recentUnitLogs = FaqValidasiLog::with(['faq', 'actor.direktorat', 'actor.role'])
                    ->whereHas('faq', fn ($q) => $q->where('tDirektorat_id', $ownDirId))
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->limit(30)
                    ->get()
                    ->unique('tFaqs_id')
                    ->take(5)
                    ->values()
                    ->map(function (FaqValidasiLog $log) use ($unitName) {
                        $arr = $log->toTimelineArray($unitName);
                        $arr['faq_id'] = (string) $log->tFaqs_id;
                        $arr['faq_pertanyaan'] = (string) ($log->faq?->pertanyaan ?? '');
                        if (($log->aksi ?? '') !== 'tolak') {
                            $arr['catatan'] = null;
                        }
                        return $arr;
                    });
            }
        } catch (Throwable $e) {
            Log::warning('Gagal memuat statistik dashboard Validator Unit: ' . $e->getMessage());
        }

        return view('validator-unit.dashboard', compact(
            'nowJkt',
            'ownDirId',
            'unitName',
            'totalFaq',
            'totalFaqNonDraft',
            'terbitCount',
            'faqTerbitThisMonth',
            'disetujuiCount',
            'menungguUnitCount',
            'menungguAdmikCount',
            'ditolakCount',
            'draftCount',
            'overdueUnitCount',
            'staleFaqCount',
            'oldestStaleDays',
            'pendingQueueItems',
            'zeroResultKeywords',
            'zeroResultTotal',
            'zeroResultScopeLabel',
            'isFacultyUnit',
            'totalViewsCount',
            'totalLikesCount',
            'totalDislikesCount',
            'helpfulRate',
            'weeklyViewsCount',
            'faqInteractionRows',
            'unitDataEntryCount',
            'unitValidatorCount',
            'recentUnitLogs'
        ));
    }

    /**
     * Dashboard Validator Pusat / ADMIK (/validator/dashboard):
     * Meja redaksi, validasi tahap 2, jadwal publikasi, celah pencarian, dan pantauan unit.
     */
    private function admikDashboard(Request $request)
    {
        if (auth()->check()) {
            auth()->user()->loadMissing(['role', 'direktorat']);
        }

        $unitName = Auth::user()?->getUnitName() ?? 'Direktorat Akademik';
        $nowJkt   = Carbon::now('Asia/Jakarta');

        $totalFaq              = 0;
        $totalFaqNonDraft      = 0;
        $terbitCount           = 0;
        $faqTerbitThisMonth    = 0;
        $disetujuiCount        = 0;
        $scheduledPublishCount = 0;
        $readyToPublishCount   = 0;
        $menungguAdmikCount    = 0;
        $overdueAdmikCount     = 0;
        $menungguUnitCount     = 0;
        $overdueUnitCount      = 0;
        $ditolakCount          = 0;
        $draftCount            = 0;
        $staleFaqCount         = 0;
        $oldestStaleDays       = 0;
        $admikQueueItems       = collect();
        $readyPublishItems     = collect();
        $gapUnitOptions        = ['all' => 'Semua Fakultas & Tamu'];
        foreach (PortalController::FAKULTAS_MAP as $fCode => $fName) {
            $gapUnitOptions[(string) $fCode] = $fName;
        }
        $gapUnitOptions['GUEST'] = 'Tamu / Pengunjung Umum';
        $reqGapUnit            = trim((string) $request->query('gap_unit', 'all'));
        $selectedGapUnit       = array_key_exists($reqGapUnit, $gapUnitOptions) ? $reqGapUnit : 'all';
        $zeroResultBySegment   = [];
        $zeroResultKeywords    = collect();
        $zeroResultTotal       = 0;
        $zeroResultCardTotal   = 0;
        $totalViewsCount       = 0;
        $totalLikesCount       = 0;
        $totalDislikesCount    = 0;
        $helpfulRate           = null;
        $weeklyViewsCount      = 0;
        $faqInteractionRows    = [];
        $unitFilterOptions     = [];
        $attentionUnits        = collect();
        $activeUnitsCount      = 0;
        $activeStaffCount      = 0;
        $recentGlobalLogs      = collect();

        try {
            FaqVersion::ensureIndonesianStatusEnum();
            FaqVersion::processDueScheduledPublications();

            $pusatDirId       = Direktorat::pusatId();
            $allDirs          = Direktorat::orderByDesc('is_pusat')->orderBy('nama')->get();
            $dirNamesById     = $allDirs->pluck('nama', 'id');
            $monthStartStr    = $nowJkt->copy()->startOfMonth()->toDateTimeString();
            $overdueCutoffStr = $nowJkt->copy()->subDays(3)->toDateTimeString();
            $staleCutoffStr   = $nowJkt->copy()->subDays(180)->toDateTimeString();
            $oldestTerbitTs   = null;
            $unitQueueStats   = [];

            // 1) Agregasi status FAQ lintas unit + overdue SLA + jadwal terbit
            $aggFaqRows = DB::table('tfaqs as f')
                ->leftJoin('tfaqsversion as fv', function ($j) {
                    $j->on('fv.tFaqs_id', '=', 'f.id')->where('fv.is_latest', 1);
                })
                ->selectRaw('COALESCE(f.tDirektorat_id, ?) as dir_id', [$pusatDirId])
                ->selectRaw("CASE WHEN LOWER(COALESCE(fv.status, 'draf')) = 'draf' AND EXISTS (SELECT 1 FROM tfaqsversion fv_pub WHERE fv_pub.tFaqs_id = f.id AND LOWER(fv_pub.status) = 'terbit') THEN 'terbit' ELSE LOWER(COALESCE(fv.status, 'draf')) END as status_norm")
                ->selectRaw("CASE WHEN LOWER(COALESCE(fv.status, '')) IN ('menunggu validasi admik', 'menunggu validasi', 'submitted', 'pending') AND COALESCE(fv.updated_at, fv.created_at) <= ? THEN 1 ELSE 0 END as is_overdue_admik", [$overdueCutoffStr])
                ->selectRaw("CASE WHEN LOWER(COALESCE(fv.status, '')) = 'menunggu validasi unit' AND COALESCE(fv.updated_at, fv.created_at) <= ? THEN 1 ELSE 0 END as is_overdue_unit", [$overdueCutoffStr])
                ->selectRaw("CASE WHEN LOWER(COALESCE(fv.status, '')) = 'diterima' AND TRIM(COALESCE(fv.catatan, '')) LIKE '[PUBLISH_SCHEDULE|scheduled|%' THEN 1 ELSE 0 END as is_scheduled_diterima")
                ->selectRaw("CASE WHEN (LOWER(COALESCE(fv.status, '')) = 'terbit' OR (LOWER(COALESCE(fv.status, 'draf')) = 'draf' AND EXISTS (SELECT 1 FROM tfaqsversion fv_pub2 WHERE fv_pub2.tFaqs_id = f.id AND LOWER(fv_pub2.status) = 'terbit'))) AND COALESCE(fv.updated_at, fv.created_at, f.updated_at) <= ? THEN 1 ELSE 0 END as is_stale", [$staleCutoffStr])
                ->selectRaw("CASE WHEN (LOWER(COALESCE(fv.status, '')) = 'terbit' OR (LOWER(COALESCE(fv.status, 'draf')) = 'draf' AND EXISTS (SELECT 1 FROM tfaqsversion fv_pub3 WHERE fv_pub3.tFaqs_id = f.id AND LOWER(fv_pub3.status) = 'terbit'))) AND COALESCE(fv.updated_at, fv.created_at, f.created_at) >= ? THEN 1 ELSE 0 END as is_terbit_month", [$monthStartStr])
                ->selectRaw('COUNT(*) as total')
                ->selectRaw("MIN(CASE WHEN (LOWER(COALESCE(fv.status, '')) = 'terbit' OR (LOWER(COALESCE(fv.status, 'draf')) = 'draf' AND EXISTS (SELECT 1 FROM tfaqsversion fv_pub4 WHERE fv_pub4.tFaqs_id = f.id AND LOWER(fv_pub4.status) = 'terbit'))) THEN COALESCE(fv.updated_at, fv.created_at, f.updated_at) END) as oldest_terbit_ts")
                ->groupBy('dir_id', 'status_norm', 'is_overdue_admik', 'is_overdue_unit', 'is_scheduled_diterima', 'is_stale', 'is_terbit_month')
                ->get();

            foreach ($aggFaqRows as $row) {
                $cnt   = (int) $row->total;
                $dirId = (int) ($row->dir_id ?: $pusatDirId);
                $totalFaq += $cnt;
                if ((int) $row->is_terbit_month === 1) {
                    $faqTerbitThisMonth += $cnt;
                }

                if (!isset($unitQueueStats[$dirId])) {
                    $unitQueueStats[$dirId] = ['waiting_unit' => 0, 'overdue_unit' => 0];
                }

                $st = (string) $row->status_norm;
                if ($st === 'terbit') {
                    $terbitCount += $cnt;
                    if ((int) $row->is_stale === 1) {
                        $staleFaqCount += $cnt;
                        if (!empty($row->oldest_terbit_ts)) {
                            $tsCandidate = Carbon::parse($row->oldest_terbit_ts)->timezone('Asia/Jakarta');
                            if ($oldestTerbitTs === null || $tsCandidate->lt($oldestTerbitTs)) {
                                $oldestTerbitTs = $tsCandidate;
                            }
                        }
                    }
                } elseif ($st === 'diterima') {
                    $disetujuiCount += $cnt;
                    if ((int) $row->is_scheduled_diterima === 1) {
                        $scheduledPublishCount += $cnt;
                    }
                } elseif ($st === 'menunggu validasi unit') {
                    $menungguUnitCount += $cnt;
                    $unitQueueStats[$dirId]['waiting_unit'] += $cnt;
                    if ((int) $row->is_overdue_unit === 1) {
                        $overdueUnitCount += $cnt;
                        $unitQueueStats[$dirId]['overdue_unit'] += $cnt;
                    }
                } elseif (FaqVersion::isWaitingValidation($st)) {
                    $menungguAdmikCount += $cnt;
                    if ((int) $row->is_overdue_admik === 1) {
                        $overdueAdmikCount += $cnt;
                    }
                } elseif ($st === 'ditolak') {
                    $ditolakCount += $cnt;
                } else {
                    $draftCount += $cnt;
                }
            }

            $totalFaqNonDraft    = max(0, $totalFaq - $draftCount);
            $readyToPublishCount = max(0, $disetujuiCount - $scheduledPublishCount);
            $oldestStaleDays     = $oldestTerbitTs ? (int) $oldestTerbitTs->diffInDays($nowJkt) : 0;

            // 2) Tab 1: Top 5 Antrean Validasi ADMIK (diurutkan paling lama menunggu)
            $admikQueueItems = Faq::with([
                'dataEntry',
                'direktorat',
                'versions' => fn ($q) => $q->orderByDesc('version_number')->orderBy('updated_at', 'desc'),
            ])
                ->whereLatestVersionIn(['Menunggu Validasi Admik', 'Menunggu Validasi'])
                ->orderByRaw('(SELECT COALESCE(fv_s.updated_at, fv_s.created_at) FROM tfaqsversion as fv_s WHERE fv_s.tFaqs_id = tfaqs.id AND fv_s.is_latest = 1 LIMIT 1) ASC')
                ->limit(5)
                ->get()
                ->map(function ($faq) use ($nowJkt) {
                    $latestVer  = $faq->latest_version ?? $faq->versions->first();
                    $pertanyaan = ($latestVer && !empty($latestVer->pertanyaan_draf))
                        ? (string) $latestVer->pertanyaan_draf
                        : (string) $faq->pertanyaan;
                    $refTs  = $latestVer?->updated_at ?? $latestVer?->created_at ?? $faq->updated_at ?? $faq->created_at ?? $nowJkt;
                    $refJkt = Carbon::parse($refTs)->timezone('Asia/Jakarta');

                    return (object) [
                        'id'              => $faq->id,
                        'versi'           => FaqVersion::formatVersiLabel($latestVer?->id),
                        'pertanyaan'      => $pertanyaan,
                        'unit_id'         => (int) ($faq->tDirektorat_id ?: 1),
                        'unit_nama'       => $faq->unit_name,
                        'unit_is_pusat'   => $faq->isPusatUnit(),
                        'data_entry_nama' => $faq->dataEntry?->nama ?? 'Data Entry',
                        'updated_label'   => $refJkt->translatedFormat('d M Y, H.i') . ' WIB',
                        'age_days'        => (int) $refJkt->diffInDays($nowJkt),
                        'is_overdue'      => $refJkt->lte($nowJkt->copy()->subDays(3)),
                    ];
                });

            // 3) Tab 2: Siap Terbit & Jadwal Tayang (status Diterima)
            $readyPublishItems = Faq::with([
                'direktorat',
                'versions' => fn ($q) => $q->orderByDesc('version_number')->orderBy('updated_at', 'desc'),
            ])
                ->whereLatestVersionIn(['Diterima'])
                ->orderByRaw('(SELECT COALESCE(fv_s.updated_at, fv_s.created_at) FROM tfaqsversion as fv_s WHERE fv_s.tFaqs_id = tfaqs.id AND fv_s.is_latest = 1 LIMIT 1) ASC')
                ->limit(12)
                ->get()
                ->map(function ($faq) use ($nowJkt) {
                    $latestVer  = $faq->latest_version ?? $faq->versions->first();
                    $pertanyaan = ($latestVer && !empty($latestVer->pertanyaan_draf))
                        ? (string) $latestVer->pertanyaan_draf
                        : (string) $faq->pertanyaan;
                    $sched       = $latestVer?->getPublishScheduleInfo();
                    $isScheduled = !empty($sched['is_scheduled']);
                    $refTs       = $latestVer?->updated_at ?? $latestVer?->created_at ?? $faq->updated_at ?? $nowJkt;

                    return (object) [
                        'id'             => $faq->id,
                        'versi'          => FaqVersion::formatVersiLabel($latestVer?->id),
                        'pertanyaan'     => $pertanyaan,
                        'unit_nama'      => $faq->unit_name,
                        'unit_is_pusat'  => $faq->isPusatUnit(),
                        'is_scheduled'   => $isScheduled,
                        'schedule_label' => $sched['label'] ?? null,
                        'scheduled_at'   => $sched['scheduled_at'] ?? null,
                        'updated_label'  => Carbon::parse($refTs)->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') . ' WIB',
                    ];
                })
                ->sort(function ($a, $b) {
                    if ($a->is_scheduled !== $b->is_scheduled) {
                        return (int) $a->is_scheduled <=> (int) $b->is_scheduled;
                    }
                    if ($a->is_scheduled && $b->is_scheduled) {
                        return strcmp((string) ($a->scheduled_at ?? ''), (string) ($b->scheduled_at ?? ''));
                    }
                    return 0;
                })
                ->take(6)
                ->values();

            // 4) Tab 3: Celah Pencarian Mahasiswa 30 Hari + Filter Fakultas/Tamu
            if (Schema::hasTable('tlogmahasiswa')) {
                $logWindowStart   = $nowJkt->copy()->subDays(29)->startOfDay();
                $ignoredLogTokens = ['buka-faq', 'buka-faq-guest', 'feedback-membantu', 'feedback-belum'];

                $zeroAggRows = DB::table('tlogmahasiswa')
                    ->leftJoin('tsession', 'tlogmahasiswa.tSession_id', '=', 'tsession.id')
                    ->whereNull('tlogmahasiswa.tFaqs_id')
                    ->where('tlogmahasiswa.hasil', 0)
                    ->where('tlogmahasiswa.waktu_pencarian', '>=', $logWindowStart)
                    ->selectRaw("LOWER(TRIM(SUBSTR(COALESCE(tlogmahasiswa.keyword, ''), 1, 120))) as kw_lower")
                    ->selectRaw("MIN(TRIM(SUBSTR(COALESCE(tlogmahasiswa.keyword, ''), 1, 120))) as kw_sample")
                    ->selectRaw('tsession.kode_fakultas as kode_fakultas')
                    ->selectRaw('COUNT(*) as cnt')
                    ->selectRaw('MAX(tlogmahasiswa.waktu_pencarian) as last_at')
                    ->groupBy('kw_lower', 'tsession.kode_fakultas')
                    ->get();

                $segmentBuckets = ['all' => ['total' => 0, 'keywords' => []]];
                foreach ($zeroAggRows as $zr) {
                    $cleanKw = trim((string) preg_replace('/\s+/', ' ', (string) ($zr->kw_sample ?? '')));
                    $kwLower = mb_strtolower($cleanKw);
                    if (mb_strlen($cleanKw) < 2 || in_array($kwLower, $ignoredLogTokens, true)) {
                        continue;
                    }

                    $kodeFak    = trim((string) ($zr->kode_fakultas ?? ''));
                    $isGuestSeg = ($kodeFak === '' || strtoupper($kodeFak) === 'GUEST');
                    $segKey     = $isGuestSeg ? 'GUEST' : substr($kodeFak, 0, 2);
                    $segLabel   = $isGuestSeg ? 'Tamu / Umum' : PortalController::resolveNamaFakultas($kodeFak);

                    if (!isset($gapUnitOptions[$segKey])) {
                        $gapUnitOptions[$segKey] = $segLabel;
                    }

                    $tsVal = $zr->last_at ? Carbon::parse($zr->last_at)->timezone('Asia/Jakarta') : $nowJkt;
                    $cnt   = (int) $zr->cnt;

                    foreach (['all', $segKey] as $bucketKey) {
                        if (!isset($segmentBuckets[$bucketKey])) {
                            $segmentBuckets[$bucketKey] = ['total' => 0, 'keywords' => []];
                        }
                        $segmentBuckets[$bucketKey]['total'] += $cnt;
                        if (!isset($segmentBuckets[$bucketKey]['keywords'][$kwLower])) {
                            $segmentBuckets[$bucketKey]['keywords'][$kwLower] = [
                                'keyword'  => $cleanKw,
                                'count'    => 0,
                                'last_at'  => $tsVal,
                                'segments' => [],
                            ];
                        }
                        $segmentBuckets[$bucketKey]['keywords'][$kwLower]['count'] += $cnt;
                        if ($tsVal->gt($segmentBuckets[$bucketKey]['keywords'][$kwLower]['last_at'])) {
                            $segmentBuckets[$bucketKey]['keywords'][$kwLower]['last_at'] = $tsVal;
                        }
                        $segmentBuckets[$bucketKey]['keywords'][$kwLower]['segments'][$segLabel] =
                            ($segmentBuckets[$bucketKey]['keywords'][$kwLower]['segments'][$segLabel] ?? 0) + $cnt;
                    }
                }

                foreach ($gapUnitOptions as $gKey => $gLabel) {
                    $bucket = $segmentBuckets[$gKey] ?? ['total' => 0, 'keywords' => []];
                    $items  = collect($bucket['keywords'])
                        ->sort(function ($a, $b) {
                            if ($b['count'] !== $a['count']) {
                                return $b['count'] <=> $a['count'];
                            }
                            return $b['last_at']->timestamp <=> $a['last_at']->timestamp;
                        })
                        ->take(5)
                        ->map(function ($item) {
                            arsort($item['segments']);
                            $topSeg = (string) (array_key_first($item['segments']) ?? 'Mahasiswa');
                            return [
                                'keyword'     => $item['keyword'],
                                'count'       => $item['count'],
                                'top_segment' => $topSeg,
                                'last_label'  => $item['last_at']->translatedFormat('d M, H.i') . ' WIB',
                                'create_url'  => route('validator.buatfaq', ['pertanyaan' => $item['keyword']]),
                                'search_url'  => route('validator.daftarFAQ', ['search' => $item['keyword']]),
                            ];
                        })
                        ->values()
                        ->all();

                    $zeroResultBySegment[$gKey] = [
                        'total' => (int) $bucket['total'],
                        'label' => $gLabel,
                        'items' => $items,
                    ];
                }

                $selectedGapUnit     = array_key_exists($reqGapUnit, $gapUnitOptions) ? $reqGapUnit : 'all';
                $activeGapSlice      = $zeroResultBySegment[$selectedGapUnit] ?? ['total' => 0, 'items' => []];
                $zeroResultKeywords  = collect($activeGapSlice['items'])->map(fn ($it) => (object) $it)->values();
                $zeroResultTotal     = (int) ($segmentBuckets['all']['total'] ?? 0);
                $zeroResultCardTotal = (int) $activeGapSlice['total'];
            }

            // 5) Evaluasi & Umpan Balik FAQ Terbit Lintas Unit
            $publishedFaqs = DB::table('tfaqs as f')
                ->whereExists(function ($sub) {
                    $sub->select(DB::raw(1))
                        ->from('tfaqsversion as fv')
                        ->whereColumn('fv.tFaqs_id', 'f.id')
                        ->whereRaw("LOWER(COALESCE(fv.status, '')) = 'terbit'");
                })
                ->select('f.id', 'f.pertanyaan', 'f.tDirektorat_id')
                ->orderBy('f.id')
                ->get();

            $publishedIds       = $publishedFaqs->pluck('id')->map(fn ($id) => (string) $id)->all();
            $interactionSummary = !empty($publishedIds)
                ? LogMahasiswa::getFaqInteractionSummary($publishedIds)
                : [];

            foreach ($publishedFaqs as $pf) {
                $fid  = (string) $pf->id;
                $did  = (int) ($pf->tDirektorat_id ?: $pusatDirId);
                $st   = $interactionSummary[$fid] ?? ['views' => 0, 'likes' => 0, 'dislikes' => 0];
                $totalViewsCount    += $st['views'];
                $totalLikesCount    += $st['likes'];
                $totalDislikesCount += $st['dislikes'];
                $faqInteractionRows[] = [
                    'id'         => $fid,
                    'pertanyaan' => (string) $pf->pertanyaan,
                    'unit_id'    => $did,
                    'unit_nama'  => (string) ($dirNamesById[$did] ?? 'Direktorat Akademik'),
                    'views'      => (int) $st['views'],
                    'likes'      => (int) $st['likes'],
                    'dislikes'   => (int) $st['dislikes'],
                    'edit_url'   => route('validator.faq.edit', $fid),
                    'list_url'   => route('validator.daftarFAQ', ['search' => $fid]),
                ];
            }

            $feedbackTotal = $totalLikesCount + $totalDislikesCount;
            $helpfulRate   = $feedbackTotal > 0
                ? (int) round(($totalLikesCount / $feedbackTotal) * 100)
                : null;

            if (!empty($publishedIds) && Schema::hasTable('tlogmahasiswa')) {
                $weeklyStart = $nowJkt->copy()->subDays(6)->startOfDay();
                $weeklyViewsCount = (int) DB::table('tlogmahasiswa')
                    ->whereIn('tFaqs_id', $publishedIds)
                    ->where('waktu_pencarian', '>=', $weeklyStart)
                    ->whereRaw("LOWER(COALESCE(jenis_interaksi, '')) NOT IN ('like', 'dislike')")
                    ->whereRaw("NOT (COALESCE(jenis_interaksi, '') = '' AND COALESCE(hasil, 0) = 0)")
                    ->count();
            }

            $activeDirs = $allDirs->filter(fn ($d) => (bool) ($d->is_active ?? true))->values();
            $activeUnitsCount  = $activeDirs->count();
            $unitFilterOptions = $activeDirs
                ->map(fn ($d) => ['id' => (int) $d->id, 'nama' => (string) $d->nama])
                ->all();

            // 6) Unit Perlu Perhatian (antrean tahap 1 macet atau staf unit belum lengkap)
            $userCountsByDirRole = User::where('is_active', true)
                ->selectRaw('COALESCE(tDirektorat_id, ?) as dir_id, tRoles_id, COUNT(*) as total', [$pusatDirId])
                ->groupBy('dir_id', 'tRoles_id')
                ->get();

            $dirRoleMap = [];
            foreach ($userCountsByDirRole as $ur) {
                $dId  = (int) $ur->dir_id;
                $rId  = (int) $ur->tRoles_id;
                $uCnt = (int) $ur->total;
                $activeStaffCount += $uCnt;
                $dirRoleMap[$dId][$rId] = ($dirRoleMap[$dId][$rId] ?? 0) + $uCnt;
            }

            $attentionList = [];
            foreach ($activeDirs as $dir) {
                if ((bool) $dir->is_pusat) {
                    continue;
                }
                $dId     = (int) $dir->id;
                $qStat   = $unitQueueStats[$dId] ?? ['waiting_unit' => 0, 'overdue_unit' => 0];
                $overCnt = (int) $qStat['overdue_unit'];
                $waitCnt = (int) $qStat['waiting_unit'];
                $valCnt  = (int) ($dirRoleMap[$dId][3] ?? 0);
                $deCnt   = (int) ($dirRoleMap[$dId][2] ?? 0);

                if ($overCnt > 0) {
                    $attentionList[] = (object) [
                        'id'           => $dId,
                        'nama'         => (string) $dir->nama,
                        'priority'     => 1,
                        'overdue_unit' => $overCnt,
                        'waiting_unit' => $waitCnt,
                        'reason'       => $overCnt . ' antre > 3h',
                        'tone'         => 'danger',
                        'href'         => route('validator.daftarFAQ', ['unit_id' => $dId, 'status' => 'Menunggu Validasi Unit']),
                    ];
                } elseif ($waitCnt > 0) {
                    $attentionList[] = (object) [
                        'id'           => $dId,
                        'nama'         => (string) $dir->nama,
                        'priority'     => 2,
                        'overdue_unit' => 0,
                        'waiting_unit' => $waitCnt,
                        'reason'       => $waitCnt . ' antre di Unit',
                        'tone'         => 'warning',
                        'href'         => route('validator.daftarFAQ', ['unit_id' => $dId, 'status' => 'Menunggu Validasi Unit']),
                    ];
                } elseif ($valCnt === 0) {
                    $attentionList[] = (object) [
                        'id'           => $dId,
                        'nama'         => (string) $dir->nama,
                        'priority'     => 3,
                        'overdue_unit' => 0,
                        'waiting_unit' => 0,
                        'reason'       => 'Belum ada Validator',
                        'tone'         => 'neutral',
                        'href'         => route('validator.pengguna-akses'),
                    ];
                } elseif ($deCnt === 0) {
                    $attentionList[] = (object) [
                        'id'           => $dId,
                        'nama'         => (string) $dir->nama,
                        'priority'     => 4,
                        'overdue_unit' => 0,
                        'waiting_unit' => 0,
                        'reason'       => 'Belum ada Data Entry',
                        'tone'         => 'neutral',
                        'href'         => route('validator.pengguna-akses'),
                    ];
                }
            }

            $attentionUnits = collect($attentionList)
                ->sort(function ($a, $b) {
                    if ($a->priority !== $b->priority) {
                        return $a->priority <=> $b->priority;
                    }
                    if ($a->overdue_unit !== $b->overdue_unit) {
                        return $b->overdue_unit <=> $a->overdue_unit;
                    }
                    if ($a->waiting_unit !== $b->waiting_unit) {
                        return $b->waiting_unit <=> $a->waiting_unit;
                    }
                    return strcmp($a->nama, $b->nama);
                })
                ->take(5)
                ->values();

            // 7) Status Terakhir Lintas Unit (1 status terakhir per FAQ; catatan hanya untuk penolakan)
            if (Schema::hasTable('tfaq_validasi_log')) {
                $recentGlobalLogs = FaqValidasiLog::with(['faq.direktorat', 'actor.direktorat', 'actor.role'])
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->limit(30)
                    ->get()
                    ->unique('tFaqs_id')
                    ->take(5)
                    ->values()
                    ->map(function (FaqValidasiLog $log) {
                        $faqUnit = $log->faq?->unit_name ?? 'Direktorat Akademik';
                        $arr     = $log->toTimelineArray($faqUnit);
                        $arr['faq_id']         = (string) $log->tFaqs_id;
                        $arr['faq_pertanyaan'] = (string) ($log->faq?->pertanyaan ?? '');
                        $arr['unit_nama']      = $faqUnit;
                        if (($log->aksi ?? '') !== 'tolak') {
                            $arr['catatan'] = null;
                        }
                        return $arr;
                    });
            }
        } catch (Throwable $e) {
            Log::warning('Gagal memuat statistik dashboard Validator Admik: ' . $e->getMessage());
        }

        return view('validator.dashboard', compact(
            'nowJkt',
            'unitName',
            'totalFaq',
            'totalFaqNonDraft',
            'terbitCount',
            'faqTerbitThisMonth',
            'disetujuiCount',
            'scheduledPublishCount',
            'readyToPublishCount',
            'menungguAdmikCount',
            'overdueAdmikCount',
            'menungguUnitCount',
            'overdueUnitCount',
            'ditolakCount',
            'draftCount',
            'staleFaqCount',
            'oldestStaleDays',
            'admikQueueItems',
            'readyPublishItems',
            'gapUnitOptions',
            'selectedGapUnit',
            'zeroResultBySegment',
            'zeroResultKeywords',
            'zeroResultTotal',
            'zeroResultCardTotal',
            'totalViewsCount',
            'totalLikesCount',
            'totalDislikesCount',
            'helpfulRate',
            'weeklyViewsCount',
            'faqInteractionRows',
            'unitFilterOptions',
            'attentionUnits',
            'activeUnitsCount',
            'activeStaffCount',
            'recentGlobalLogs'
        ));
    }

    /**
     * Daftar FAQ (/validator/daftar-faq, /validator-unit/daftar-faq, & /superadmin/daftar-faq).
     */
    public function index(Request $request)
    {
        if (auth()->check()) {
            auth()->user()->loadMissing(['role', 'direktorat']);
        }

        $isUnitValidator = !$request->routeIs('superadmin.*') && $this->isUnitContext($request);
        $ownDirId        = Auth::user()?->getEffectiveDirektoratId() ?? 1;
        $unitName        = Auth::user()?->getUnitName() ?? 'Direktorat Akademik';
        $scope           = $isUnitValidator && $request->input('scope') === 'publik' ? 'publik' : 'unit';

        $kataKunciOptions = collect();
        $direktorats      = collect();
        $selectedUnitId   = ($request->filled('unit_id') && $request->unit_id !== 'all' && $request->unit_id !== 'Semua')
            ? (int) $request->unit_id
            : null;

        try {
            \App\Models\DaftarPustaka::ensurePublicPrivateEnum();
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
                'versions' => function ($q) use ($isUnitValidator, $scope) {
                    if ($isUnitValidator && $scope === 'publik') {
                        $q->where('status', 'Terbit');
                    } else {
                        $q->where('status', '!=', 'Draf');
                    }
                    $q->orderByDesc('version_number')
                        ->orderBy('updated_at', 'desc');
                },
                'versions.daftarPustaka' => fn ($q) => $q->summary(),
                'versions.validator',
            ]);

            if ($isUnitValidator) {
                if ($scope === 'publik') {
                    $query->whereHas('versions', fn ($q) => $q->where('status', 'Terbit'));
                    if ($selectedUnitId) {
                        $query->where('tDirektorat_id', $selectedUnitId);
                    }
                } else {
                    $query->where('tDirektorat_id', $ownDirId)
                        ->whereHas('versions', fn ($q) => $q->whereIn('status', $nonDraftStatuses));
                }
            } else {
                $query->whereHas('versions', fn ($q) => $q->whereIn('status', $nonDraftStatuses));
                if ($selectedUnitId) {
                    $query->where('tDirektorat_id', $selectedUnitId);
                }
            }

            if ($request->filled('search')) {
                $query->searchKeyword((string) $request->search, true);
            }

            if ($selectedKataKunci !== 'Semua') {
                $query->whereHas('tags', fn ($q) => $q->where('nama', $selectedKataKunci));
            }

            if ((!$isUnitValidator || $scope === 'unit') && $request->filled('status') && $request->status !== 'Semua') {
                $rawStFilter = strtolower(trim((string) $request->status));
                if (in_array($rawStFilter, ['submitted', 'menunggu validasi'], true)) {
                    $query->whereLatestVersionIn(['Menunggu Validasi Unit', 'Menunggu Validasi Admik']);
                } elseif ($rawStFilter === 'menunggu validasi unit') {
                    $query->whereLatestVersionIn(['Menunggu Validasi Unit']);
                } elseif ($rawStFilter === 'menunggu validasi admik') {
                    $query->whereLatestVersionIn(['Menunggu Validasi Admik']);
                } elseif ($rawStFilter === 'usang') {
                    $staleCutoff = now()->subDays(180);
                    $query->whereHas('versions', function ($vq) use ($staleCutoff) {
                        $vq->where('is_latest', 1)
                           ->where('status', 'Terbit')
                           ->whereRaw('COALESCE(updated_at, created_at) <= ?', [$staleCutoff->toDateTimeString()]);
                    });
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

            $sort = (string) $request->get('sort', 'terbaru');
            $interactionSorts = ['views_desc', 'views_asc', 'likes_desc', 'likes_asc', 'dislikes_desc', 'dislikes_asc'];
            if (in_array($sort, $interactionSorts, true) && Schema::hasTable('tlogmahasiswa')) {
                $query->select('tfaqs.*')
                    ->leftJoinSub(
                        LogMahasiswa::interactionStatsSubquery(),
                        'faq_stats',
                        fn ($join) => $join->on('faq_stats.tFaqs_id', '=', 'tfaqs.id')
                    );

                match ($sort) {
                    'views_desc'    => $query->orderByRaw('COALESCE(faq_stats.views_total, 0) DESC')->orderByDesc('tfaqs.updated_at')->orderByDesc('tfaqs.id'),
                    'views_asc'     => $query->orderByRaw('COALESCE(faq_stats.views_total, 0) ASC')->orderByDesc('tfaqs.updated_at')->orderByDesc('tfaqs.id'),
                    'likes_desc'    => $query->orderByRaw('COALESCE(faq_stats.likes_total, 0) DESC')->orderByRaw('COALESCE(faq_stats.views_total, 0) DESC')->orderByDesc('tfaqs.updated_at'),
                    'likes_asc'     => $query->orderByRaw('COALESCE(faq_stats.likes_total, 0) ASC')->orderByRaw('COALESCE(faq_stats.views_total, 0) ASC')->orderByDesc('tfaqs.updated_at'),
                    'dislikes_desc' => $query->orderByRaw('COALESCE(faq_stats.dislikes_total, 0) DESC')->orderByRaw('COALESCE(faq_stats.views_total, 0) DESC')->orderByDesc('tfaqs.updated_at'),
                    'dislikes_asc'  => $query->orderByRaw('COALESCE(faq_stats.dislikes_total, 0) ASC')->orderByRaw('COALESCE(faq_stats.views_total, 0) ASC')->orderByDesc('tfaqs.updated_at'),
                };
            } else {
                match ($sort) {
                    'terlama'   => $query->oldest('tfaqs.updated_at')->orderBy('tfaqs.id'),
                    'az'        => $query->orderBy('tfaqs.pertanyaan')->orderBy('tfaqs.id'),
                    'za'        => $query->orderByDesc('tfaqs.pertanyaan')->orderByDesc('tfaqs.id'),
                    'kode_asc'  => $query->orderBy('tfaqs.id'),
                    'kode_desc' => $query->orderByDesc('tfaqs.id'),
                    default     => $query->latest('tfaqs.updated_at')->orderByDesc('tfaqs.id'),
                };
            }

            $faqs = $query->paginate(6)->withQueryString();
            $interactionSummary = \App\Models\LogMahasiswa::getFaqInteractionSummary($faqs->getCollection()->pluck('id')->all());
            $hydrateDraftMeta = !$isUnitValidator || $scope === 'unit';
            $faqs->getCollection()->transform(function ($f) use ($interactionSummary, $hydrateDraftMeta) {
                $latestVer = $f->latest_version;
                if ($hydrateDraftMeta && $latestVer && !empty($latestVer->pertanyaan_draf)) {
                    $f->pertanyaan = $latestVer->pertanyaan_draf;
                }
                if ($hydrateDraftMeta && $latestVer && is_array($latestVer->tags_draf) && !empty($latestVer->tags_draf)) {
                    $f->setRelation('tags', Tag::whereIn('id', $latestVer->tags_draf)->orderBy('nama')->get());
                }
                $st = $interactionSummary[$f->id] ?? ['views' => 0, 'likes' => 0, 'dislikes' => 0];
                $f->views_count    = $st['views'];
                $f->likes_count    = $st['likes'];
                $f->dislikes_count = $st['dislikes'];
                return $f;
            });

            $statDirFilter     = $isUnitValidator ? $ownDirId : $selectedUnitId;
            $statusCounts      = Faq::countLatestByStatus($nonDraftStatuses, $selectedKataKunci, $statDirFilter);
            $totalAktif        = $statusCounts['Terbit'];
            $totalApproved     = $statusCounts['Diterima'];
            $totalWaitingUnit  = $statusCounts['Menunggu Validasi Unit'] ?? 0;
            $totalWaitingAdmik = $statusCounts['Menunggu Validasi Admik'] ?? 0;
            $totalSubmitted    = $totalWaitingUnit + $totalWaitingAdmik;
            $totalRejected     = $statusCounts['Ditolak'];
            $totalFaq          = $totalAktif + $totalApproved + $totalSubmitted + $totalRejected;
        } catch (Throwable $e) {
            Log::warning('Gagal memuat Daftar FAQ dari DB: ' . $e->getMessage());
            $faqs              = new LengthAwarePaginator([], 0, 6);
            $totalFaq          = 0;
            $totalAktif        = 0;
            $totalApproved     = 0;
            $totalWaitingUnit  = 0;
            $totalWaitingAdmik = 0;
            $totalSubmitted    = 0;
            $totalRejected     = 0;
        }

        $viewName = $request->routeIs('superadmin.*')
            ? 'superadmin.daftarFAQ'
            : ($isUnitValidator ? 'validator-unit.daftarFAQ' : 'validator.daftarFAQ');

        return view($viewName, compact(
            'faqs',
            'kataKunciOptions',
            'direktorats',
            'selectedUnitId',
            'scope',
            'ownDirId',
            'unitName',
            'isUnitValidator',
            'totalFaq',
            'totalAktif',
            'totalApproved',
            'totalWaitingUnit',
            'totalWaitingAdmik',
            'totalSubmitted',
            'totalRejected',
        ));
    }

    /**
     * Halaman Validasi FAQ:
     * - Validator Unit (/validator-unit/validasi-faq): Antrean Tahap 1 ('Menunggu Validasi Unit' milik unitnya)
     * - Validator Admik (/validator/validasi-faq): Antrean Tahap 2 ('Menunggu Validasi Admik' & 'Diterima' semua unit)
     */
    public function validasiFaq(Request $request)
    {
        if (auth()->check()) {
            auth()->user()->loadMissing(['role', 'direktorat']);
        }

        $isUnitValidator = $this->isUnitContext($request);
        $ownDirId        = Auth::user()?->getEffectiveDirektoratId() ?? 1;
        $unitName        = Auth::user()?->getUnitName() ?? 'Direktorat Akademik';
        $direktorats     = collect();
        $selectedUnitId  = (!$isUnitValidator && $request->filled('unit_id') && $request->unit_id !== 'all')
            ? (int) $request->unit_id
            : null;

        try {
            \App\Models\DaftarPustaka::ensurePublicPrivateEnum();
            FaqVersion::ensureIndonesianStatusEnum();
            FaqVersion::processDueScheduledPublications();

            $direktorats = Direktorat::orderByDesc('is_pusat')->orderBy('nama', 'asc')->get();

            if ($isUnitValidator) {
                $queueCounts        = Faq::countLatestByStatus(['Menunggu Validasi Unit'], null, $ownDirId);
                $totalWaiting       = $queueCounts['Menunggu Validasi Unit'] ?? 0;
                $totalApprovedQueue = 0;
            } else {
                $queueCounts        = Faq::countLatestByStatus(['Menunggu Validasi Admik', 'Diterima'], null, $selectedUnitId);
                $totalWaiting       = $queueCounts['Menunggu Validasi Admik'] ?? 0;
                $totalApprovedQueue = $queueCounts['Diterima'] ?? 0;
            }

            $targetStatuses = $isUnitValidator
                ? ['Menunggu Validasi Unit']
                : ['Menunggu Validasi Admik', 'Diterima'];

            $query = Faq::with([
                'dataEntry',
                'direktorat',
                'tags',
                'validasiLogs.actor.direktorat',
                'versions' => fn ($q) => $q->orderByDesc('version_number')
                    ->orderBy('updated_at', 'desc'),
                'versions.daftarPustaka' => fn ($q) => $q->summary(),
            ])->whereLatestVersionIn($targetStatuses);

            if ($isUnitValidator) {
                $query->where('tDirektorat_id', $ownDirId);
            } elseif ($selectedUnitId) {
                $query->where('tDirektorat_id', $selectedUnitId);
            }

            if ($request->filled('search')) {
                $query->searchKeyword((string) $request->search, false);
            }

            if ($request->filled('data_entry') && $request->data_entry !== 'all') {
                $query->whereHas('dataEntry', fn ($q) => $q->where('nama', $request->data_entry));
            }

            $sort = $request->get('sort', 'terbaru');
            if ($sort === 'terlama') {
                $query->oldest('updated_at');
            } else {
                $query->latest('updated_at');
            }

            $paginatedFaqs = $query->paginate(6)->withQueryString();

            // Preload kandidat kemiripan lintas seluruh unit 1x saja per halaman (mencegah N+1 query)
            $similarityService   = new FaqSimilarityService();
            $preloadedCandidates = $paginatedFaqs->isEmpty() ? collect() : $similarityService->getCandidateFaqs();

            $paginatedFaqs->getCollection()->transform(function ($faq) use ($similarityService, $preloadedCandidates) {
                $targetVersion = $faq->latest_version ?? $faq->versions->first();
                $versionNumber = max(1, $faq->versions->count());
                $deName        = $faq->dataEntry?->nama ?? 'Data Entry';
                $words         = explode(' ', trim($deName));
                $initials      = count($words) >= 2
                    ? strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1))
                    : strtoupper(substr($deName, 0, 2));

                $effectivePertanyaan = ($targetVersion && !empty($targetVersion->pertanyaan_draf))
                    ? (string) $targetVersion->pertanyaan_draf
                    : (string) $faq->pertanyaan;
                $tagsArray    = $targetVersion ? $targetVersion->getEffectiveTagNames($faq) : $faq->tags->pluck('nama')->values()->all();
                $tagNames     = implode(' · ', $tagsArray);
                $createdAt    = ($targetVersion?->updated_at ?? $targetVersion?->created_at ?? $faq->updated_at ?? $faq->created_at ?? now())->timezone('Asia/Jakarta');
                $status       = ($targetVersion?->status === 'Diterima') ? 'Diterima' : 'Menunggu Validasi';
                $scheduleInfo = $targetVersion?->getPublishScheduleInfo();
                $dp           = $targetVersion?->daftarPustaka;
                $isFileSource = $dp ? !empty($dp->upload) : false;

                $rawCatatan    = trim((string) ($targetVersion?->catatan ?? ''));
                $catatanRevisi = ($rawCatatan !== '' && !str_starts_with($rawCatatan, '[PUBLISH_SCHEDULE|'))
                    ? $rawCatatan
                    : null;

                $faqUnitNama  = $faq->unit_name;
                $faqIsPusat   = $faq->isPusatUnit();

                // Ringkasan persetujuan Tahap 1 (Validator Unit) jika ada di log
                $unitApproveLog = $faq->validasiLogs
                    ->where('tFaqsVersion_id', $targetVersion?->id)
                    ->where('tahap', 'unit')
                    ->whereIn('aksi', ['setujui', 'ajukan'])
                    ->last();

                $unitApprovalInfo = null;
                if ($unitApproveLog) {
                    $uActor = $unitApproveLog->actor?->nama ?? 'Validator Unit';
                    $uTime  = $unitApproveLog->created_at
                        ? $unitApproveLog->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') . ' WIB'
                        : '';
                    $unitApprovalInfo = $unitApproveLog->aksi === 'ajukan'
                        ? "Disusun langsung oleh Validator Unit ({$uActor})" . ($uTime ? " · {$uTime}" : '')
                        : "Disetujui Validator Unit: {$uActor}" . ($uTime ? " · {$uTime}" : '');
                }

                // Analisis daftar FAQ lain yang mirip lintas semua unit untuk membantu Validator Unit & Validator Admik
                $simAnalysis = $similarityService->analyzeQuestion(
                    $effectivePertanyaan,
                    (string) $faq->id,
                    35.0,
                    null,
                    $preloadedCandidates
                );
                $similarFaqs = array_map(fn ($cand) => [
                    'id'           => $cand['id'],
                    'version_id'   => $cand['version_id'],
                    'pertanyaan'   => $cand['pertanyaan'],
                    'jawaban'      => \Illuminate\Support\Str::limit(strip_tags((string) ($cand['jawaban'] ?? '')), 220),
                    'unit_nama'    => $cand['unit_nama'] ?? 'Direktorat Akademik',
                    'status_label' => $cand['status_label'] ?? 'Draf',
                    'similarity'   => $cand['similarity'],
                    'level'        => $cand['level'],
                ], $simAnalysis['candidates'] ?? []);

                $milestoneLogs = $faq->validasiLogs
                    ->map(fn ($log) => $log->toTimelineArray($faqUnitNama))
                    ->values()
                    ->all();

                $previousVersions = $faq->versions
                    ->filter(fn ($v) => $v->id !== $targetVersion?->id && in_array($v->status, ['Diterima', 'Terbit'], true))
                    ->sort(function ($a, $b) {
                        $numA = preg_match('/-V(\d+)$/i', (string) $a->id, $mA) ? (int) $mA[1] : 0;
                        $numB = preg_match('/-V(\d+)$/i', (string) $b->id, $mB) ? (int) $mB[1] : 0;
                        return $numB <=> $numA;
                    })
                    ->values()
                    ->map(function ($v) {
                        $vDp = $v->daftarPustaka;
                        $vTs = $v->updated_at ?? $v->created_at;
                        return [
                            'id'          => $v->id,
                            'versi_label' => FaqVersion::formatVersiLabel($v->id),
                            'status'      => $v->status,
                            'jawaban'     => $v->jawaban,
                            'sumber'      => $vDp?->judul_tampil ?? ($vDp?->link ?? 'Tidak ada'),
                            'updated_at'  => $vTs ? Carbon::parse($vTs)->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') . ' WIB' : '-',
                        ];
                    })
                    ->all();

                return (object) [
                    'id'                  => $faq->id,
                    'kode'                => $faq->id,
                    'versi'               => FaqVersion::formatVersiLabel($targetVersion?->id) ?: ('Versi ' . $versionNumber),
                    'pertanyaan'          => $effectivePertanyaan,
                    'kategori'            => $tagNames ?: 'Belum ada kata kunci',
                    'tags_list'           => $tagsArray,
                    'jawaban'             => $targetVersion?->jawaban ?? '-',
                    'jawaban_sebelumnya'  => $targetVersion?->jawaban_sebelumnya,
                    'catatan_revisi'      => $catatanRevisi,
                    'previous_versions'   => $previousVersions,
                    'sumber'              => $dp ? ($dp->judul_tampil ?: ($dp->link ?? '')) : '',
                    'sumber_id'           => $dp?->id,
                    'sumber_is_file'      => $isFileSource,
                    'sumber_type'         => 'Publik',
                    'sumber_link'         => $dp?->link ?? '',
                    'sumber_view_url'     => ($dp && $isFileSource) ? route('pustaka.lihat', $dp->id) : '',
                    'data_entry_nama'     => $deName,
                    'data_entry_initials' => $initials,
                    'data_entry_role'     => 'Data Entry',
                    'unit_id'             => (int) ($faq->tDirektorat_id ?: 1),
                    'unit_nama'           => $faqUnitNama,
                    'unit_is_pusat'       => $faqIsPusat,
                    'unit_approval_info'  => $unitApprovalInfo,
                    'similar_faqs'        => $similarFaqs,
                    'milestone_logs'      => $milestoneLogs,
                    'created_at'          => $createdAt,
                    'tanggal_indo'        => Carbon::parse($createdAt)->timezone('Asia/Jakarta')->translatedFormat('d M Y'),
                    'default_checked'     => false,
                    'status'              => $status,
                    'raw_status'          => $targetVersion?->status ?? 'Menunggu Validasi Admik',
                    'is_approved'         => $status === 'Diterima',
                    'is_scheduled'        => !empty($scheduleInfo['is_scheduled']),
                    'schedule_mode'       => $scheduleInfo['mode'] ?? 'now',
                    'schedule_date'       => $scheduleInfo['date'] ?? '',
                    'schedule_time'       => $scheduleInfo['time'] ?? '',
                    'schedule_label'      => $scheduleInfo['label'] ?? null,
                ];
            });

            $deQuery = User::where('tRoles_id', 2)->orderBy('nama');
            if ($isUnitValidator) {
                $deQuery->where('tDirektorat_id', $ownDirId);
            } elseif ($selectedUnitId) {
                $deQuery->where('tDirektorat_id', $selectedUnitId);
            }
            $dataEntryUsers = $deQuery->pluck('nama');
        } catch (Throwable $e) {
            Log::error('Gagal memuat antrean validasi FAQ dari database: ' . $e->getMessage());
            $paginatedFaqs      = new LengthAwarePaginator([], 0, 6);
            $totalWaiting       = 0;
            $totalApprovedQueue = 0;
            $dataEntryUsers     = collect();
        }

        $viewName = $isUnitValidator ? 'validator-unit.validasiFAQ' : 'validator.validasiFAQ';

        return view($viewName, [
            'queueItems'         => $paginatedFaqs,
            'totalWaiting'       => $totalWaiting,
            'totalApprovedQueue' => $totalApprovedQueue ?? 0,
            'dataEntryUsers'     => $dataEntryUsers,
            'direktorats'        => $direktorats,
            'selectedUnitId'     => $selectedUnitId,
            'isUnitValidator'    => $isUnitValidator,
            'unitName'           => $unitName,
        ]);
    }

    /**
     * Terima satu pengajuan FAQ:
     * - Validator Unit: Menunggu Validasi Unit -> Menunggu Validasi Admik (+ log tahap=unit, aksi=setujui)
     * - Validator Admik: Menunggu Validasi Admik -> Diterima (+ log tahap=admik, aksi=setujui)
     */
    public function approve(Request $request, $id)
    {
        try {
            FaqVersion::ensureIndonesianStatusEnum();
            $isUnitVal   = $this->isUnitContext($request);
            $validatorId = Auth::id();
            if (!$validatorId) {
                abort(401, 'Sesi berakhir. Silakan login kembali.');
            }

            $faq = Faq::with(['versions', 'direktorat'])->findOrFail($id);
            $this->assertUnitOwnership($faq, $request);

            $latest = $faq->latest_version;
            if ($isUnitVal) {
                if ($latest && $latest->status === 'Menunggu Validasi Unit') {
                    $latest->update([
                        'status'            => 'Menunggu Validasi Admik',
                        'rejected_by_stage' => null,
                        'id_validator'      => $validatorId,
                        'updated_at'        => now(),
                    ]);
                    $faq->touch();
                    FaqValidasiLog::record(
                        $faq->id,
                        $latest->id,
                        'unit',
                        'setujui',
                        $validatorId,
                        'Disetujui di tahap Unit (' . $faq->unit_name . ') dan diteruskan ke Validator Admik.'
                    );
                    ActivityLog::record(
                        'faq',
                        'setujui',
                        'Menyetujui FAQ (Tahap Unit)',
                        "{$latest->id} — {$faq->pertanyaan} ({$faq->unit_name})",
                        'faq',
                        (string) $faq->id,
                        'Diteruskan ke ADMIK',
                        'validasi',
                        (int) $validatorId
                    );
                }

                return redirect()->back()
                    ->with('success', "FAQ {$id} berhasil disetujui pada tahap Unit dan diteruskan ke Validator Admik.");
            }

            if ($latest && in_array($latest->status, ['Menunggu Validasi Admik', 'Menunggu Validasi'], true)) {
                $latest->update([
                    'status'             => 'Diterima',
                    'rejected_by_stage'  => null,
                    'id_validator'       => $validatorId,
                    'jawaban_sebelumnya' => null,
                    'catatan'            => null,
                    'updated_at'         => now(),
                ]);
                $faq->touch();
                FaqValidasiLog::record(
                    $faq->id,
                    $latest->id,
                    'admik',
                    'setujui',
                    $validatorId,
                    'Disetujui oleh Validator Admik (Siap Terbit).'
                );
                ActivityLog::record(
                    'faq',
                    'setujui',
                    'Menyetujui FAQ (ADMIK)',
                    "{$latest->id} — {$faq->pertanyaan}",
                    'faq',
                    (string) $faq->id,
                    'Diterima',
                    'selesai',
                    (int) $validatorId
                );
            }

            return redirect()->back()
                ->with('success', "FAQ {$id} berhasil diterima.");
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;
        } catch (Throwable $e) {
            return redirect()->back()
                ->with('error', 'Gagal menerima FAQ: ' . $e->getMessage());
        }
    }

    /**
     * Tolak satu pengajuan FAQ beserta catatan revisi & penanda sumber penolakan (rejected_by_stage = 'unit' | 'admik').
     */
    public function reject(Request $request, $id)
    {
        $catatan   = trim((string) $request->input('catatan', ''));
        $isUnitVal = $this->isUnitContext($request);

        try {
            FaqVersion::ensureIndonesianStatusEnum();
            $validatorId = Auth::id();
            if (!$validatorId) {
                abort(401, 'Sesi berakhir. Silakan login kembali.');
            }

            $faq = Faq::with(['versions', 'direktorat'])->findOrFail($id);
            $this->assertUnitOwnership($faq, $request);

            $latest = $faq->latest_version;
            if ($isUnitVal) {
                $finalNote = $catatan !== '' ? $catatan : 'Perlu revisi sesuai catatan Validator Unit.';
                if ($latest && $latest->status === 'Menunggu Validasi Unit') {
                    $latest->update([
                        'status'             => 'Ditolak',
                        'rejected_by_stage'  => 'unit',
                        'id_validator'       => $validatorId,
                        'jawaban_sebelumnya' => $latest->jawaban,
                        'catatan'            => $finalNote,
                        'updated_at'         => now(),
                    ]);
                    $faq->touch();
                    FaqValidasiLog::record($faq->id, $latest->id, 'unit', 'tolak', $validatorId, $finalNote);
                    ActivityLog::record(
                        'faq',
                        'tolak',
                        'Menolak / Meminta Revisi FAQ (Unit)',
                        "{$latest->id} — {$faq->pertanyaan} · Catatan: {$finalNote}",
                        'faq',
                        (string) $faq->id,
                        'Ditolak',
                        'revisi',
                        (int) $validatorId
                    );
                }

                return redirect()->back()
                    ->with('success', "FAQ {$id} ditolak oleh Validator Unit dan dikembalikan ke Data Entry Unit beserta catatan.");
            }

            $finalNote = $catatan !== '' ? $catatan : 'Perlu revisi oleh Data Entry sesuai catatan Validator Admik.';
            if ($latest && in_array($latest->status, ['Menunggu Validasi Admik', 'Menunggu Validasi', 'Diterima'], true)) {
                $latest->update([
                    'status'             => 'Ditolak',
                    'rejected_by_stage'  => 'admik',
                    'id_validator'       => $validatorId,
                    'jawaban_sebelumnya' => $latest->jawaban,
                    'catatan'            => $finalNote,
                    'updated_at'         => now(),
                ]);
                $faq->touch();
                FaqValidasiLog::record($faq->id, $latest->id, 'admik', 'tolak', $validatorId, $finalNote);
                ActivityLog::record(
                    'faq',
                    'tolak',
                    'Menolak / Meminta Revisi FAQ (ADMIK)',
                    "{$latest->id} — {$faq->pertanyaan} · Catatan: {$finalNote}",
                    'faq',
                    (string) $faq->id,
                    'Ditolak',
                    'revisi',
                    (int) $validatorId
                );
            }

            return redirect()->back()
                ->with('success', "FAQ {$id} telah ditolak oleh Validator Admik dan dikembalikan ke Data Entry.");
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;
        } catch (Throwable $e) {
            return redirect()->back()
                ->with('error', 'Gagal menolak FAQ: ' . $e->getMessage());
        }
    }

    /**
     * Terima banyak FAQ sekaligus dari pilihan checklist.
     */
    public function bulkApprove(Request $request)
    {
        $faqIds    = $request->input('faq_ids', []);
        $isUnitVal = $this->isUnitContext($request);
        $backRoute = $this->routePrefix($request) . 'validasiFAQ';

        if (empty($faqIds) || !is_array($faqIds)) {
            return redirect()->route($backRoute)
                ->with('error', 'Pilih setidaknya satu FAQ terlebih dahulu untuk disetujui.');
        }

        try {
            FaqVersion::ensureIndonesianStatusEnum();
            $validatorId = Auth::id();
            if (!$validatorId) {
                abort(401, 'Sesi berakhir. Silakan login kembali.');
            }

            $faqs = Faq::with(['versions', 'direktorat'])->whereIn('id', $faqIds)->get();
            $approvedCodes = [];

            foreach ($faqs as $faq) {
                if ($isUnitVal) {
                    $this->assertUnitOwnership($faq, $request);
                    $latest = $faq->latest_version;
                    if ($latest && $latest->status === 'Menunggu Validasi Unit') {
                        $latest->update([
                            'status'            => 'Menunggu Validasi Admik',
                            'rejected_by_stage' => null,
                            'id_validator'      => $validatorId,
                            'updated_at'        => now(),
                        ]);
                        $faq->touch();
                        FaqValidasiLog::record(
                            $faq->id,
                            $latest->id,
                            'unit',
                            'setujui',
                            $validatorId,
                            'Disetujui massal oleh Validator Unit (' . $faq->unit_name . ') dan diteruskan ke Validator Admik.'
                        );
                        ActivityLog::record(
                            'faq',
                            'setujui',
                            'Menyetujui Massal FAQ (Unit)',
                            "{$latest->id} — {$faq->pertanyaan} ({$faq->unit_name})",
                            'faq',
                            (string) $faq->id,
                            'Diteruskan ke ADMIK',
                            'validasi',
                            (int) $validatorId
                        );
                        $approvedCodes[] = $faq->id;
                    }
                } else {
                    $latest = $faq->latest_version;
                    if ($latest && in_array($latest->status, ['Menunggu Validasi Admik', 'Menunggu Validasi'], true)) {
                        $latest->update([
                            'status'             => 'Diterima',
                            'rejected_by_stage'  => null,
                            'id_validator'       => $validatorId,
                            'jawaban_sebelumnya' => null,
                            'catatan'            => null,
                            'updated_at'         => now(),
                        ]);
                        $faq->touch();
                        FaqValidasiLog::record(
                            $faq->id,
                            $latest->id,
                            'admik',
                            'setujui',
                            $validatorId,
                            'Disetujui massal oleh Validator Admik (Siap Terbit).'
                        );
                        ActivityLog::record(
                            'faq',
                            'setujui',
                            'Menyetujui Massal FAQ (ADMIK)',
                            "{$latest->id} — {$faq->pertanyaan}",
                            'faq',
                            (string) $faq->id,
                            'Diterima',
                            'selesai',
                            (int) $validatorId
                        );
                        $approvedCodes[] = $faq->id;
                    }
                }
            }

            $count    = count($approvedCodes);
            $listKode = implode(', ', $approvedCodes ?: $faqIds);

            $msg = $isUnitVal
                ? "{$count} FAQ ({$listKode}) berhasil disetujui pada tahap Unit dan diteruskan ke Validator Admik."
                : "{$count} FAQ ({$listKode}) berhasil diterima. Silakan terbitkan melalui tombol Lihat atau Terbitkan.";

            return redirect()->route($backRoute)->with('success', $msg);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;
        } catch (Throwable $e) {
            return redirect()->route($backRoute)
                ->with('error', 'Gagal menerima FAQ secara massal: ' . $e->getMessage());
        }
    }

    /**
     * Terbitkan FAQ yang telah berstatus Diterima (Khusus Validator Admik).
     */
    public function publish(Request $request)
    {
        if ($this->isUnitContext($request)) {
            abort(403, 'Akses ditolak: Penerbitan FAQ hanya dapat dilakukan oleh Validator Direktorat Akademik (Pusat).');
        }

        $request->validate([
            'faq_ids'      => 'required|array|min:1',
            'faq_ids.*'    => 'required|string',
            'publish_mode' => 'required|in:scheduled,now',
            'publish_date' => 'nullable|required_if:publish_mode,scheduled|date',
            'publish_time' => 'nullable|required_if:publish_mode,scheduled',
        ], [
            'faq_ids.required'         => 'Pilih setidaknya satu FAQ berstatus Diterima untuk diterbitkan.',
            'publish_date.required_if' => 'Tanggal publikasi wajib diisi untuk jadwal publikasi.',
            'publish_time.required_if' => 'Jam publikasi wajib diisi untuk jadwal publikasi.',
        ]);

        $faqIds      = array_values(array_unique((array) $request->input('faq_ids', [])));
        $publishMode = $request->input('publish_mode', 'now');
        $publishDate = $request->input('publish_date');
        $publishTime = $request->input('publish_time');

        try {
            FaqVersion::ensureIndonesianStatusEnum();
            $validatorId = Auth::id();
            if (!$validatorId) {
                abort(401, 'Sesi berakhir. Silakan login kembali.');
            }

            $faqs = Faq::with('versions')->whereIn('id', $faqIds)->get();
            $versions = collect();
            foreach ($faqs as $faq) {
                $latest = $faq->latest_version;
                if ($latest && $latest->status === 'Diterima') {
                    $versions->push($latest);
                }
            }

            if ($versions->isEmpty()) {
                return redirect()->route('validator.validasiFAQ')
                    ->with('error', 'Hanya FAQ yang sudah berstatus Diterima yang dapat diterbitkan.');
            }

            $listKode = implode(', ', $versions->pluck('tFaqs_id')->unique()->toArray());
            $count    = $versions->pluck('tFaqs_id')->unique()->count();

            if ($publishMode === 'scheduled' && $publishDate && $publishTime) {
                $targetDt = Carbon::parse($publishDate . ' ' . $publishTime);
                if (now()->gte($targetDt)) {
                    $publishMode = 'now';
                }
            }

            if ($publishMode === 'scheduled') {
                $scheduleNote = FaqVersion::encodePublishSchedule($publishDate, $publishTime);
                $dtFormatted  = Carbon::parse($publishDate . ' ' . $publishTime);

                foreach ($versions as $ver) {
                    $ver->update([
                        'status'       => 'Diterima',
                        'catatan'      => $scheduleNote,
                        'id_validator' => $validatorId,
                        'updated_at'   => now(),
                    ]);
                    Faq::where('id', $ver->tFaqs_id)->update(['updated_at' => now()]);
                    FaqValidasiLog::record(
                        (string) $ver->tFaqs_id,
                        (string) $ver->id,
                        'publikasi',
                        'jadwalkan',
                        $validatorId,
                        'Dijadwalkan terbit pada ' . $dtFormatted->translatedFormat('d M Y') . ' pukul ' . $dtFormatted->format('H.i') . ' WIB.'
                    );
                    $faqPert = $faqs->firstWhere('id', $ver->tFaqs_id)?->pertanyaan ?? 'FAQ';
                    ActivityLog::record(
                        'faq',
                        'jadwalkan',
                        'Menjadwalkan Publikasi FAQ',
                        "{$ver->id} — {$faqPert} · Terjadwal " . $dtFormatted->translatedFormat('d M Y, H.i') . ' WIB',
                        'faq',
                        (string) $ver->tFaqs_id,
                        'Terjadwal',
                        'validasi',
                        (int) $validatorId
                    );
                }

                return redirect()->route('validator.validasiFAQ')
                    ->with('success', "{$count} FAQ ({$listKode}) telah dijadwalkan terbit pada " . $dtFormatted->translatedFormat('d M Y') . " pukul " . $dtFormatted->format('H.i') . " WIB.");
            }

            foreach ($versions as $ver) {
                $ver->update([
                    'status'       => 'Terbit',
                    'catatan'      => null,
                    'id_validator' => $validatorId,
                    'updated_at'   => now(),
                ]);
                Faq::where('id', $ver->tFaqs_id)->update(['updated_at' => now()]);
                FaqValidasiLog::record(
                    (string) $ver->tFaqs_id,
                    (string) $ver->id,
                    'publikasi',
                    'terbit',
                    $validatorId,
                    'Diterbitkan ke Portal Mahasiswa.'
                );
                $faqPert = $faqs->firstWhere('id', $ver->tFaqs_id)?->pertanyaan ?? 'FAQ';
                ActivityLog::record(
                    'faq',
                    'terbit',
                    'Menerbitkan FAQ',
                    "{$ver->id} — {$faqPert}",
                    'faq',
                    (string) $ver->tFaqs_id,
                    'Terbit',
                    'terbit',
                    (int) $validatorId
                );
            }

            return redirect()->route('validator.validasiFAQ')
                ->with('success', "{$count} FAQ ({$listKode}) berhasil diterbitkan sekarang!");
        } catch (Throwable $e) {
            return redirect()->route('validator.validasiFAQ')
                ->with('error', 'Gagal memproses publikasi FAQ: ' . $e->getMessage());
        }
    }

    /**
     * Menampilkan detail lengkap, riwayat versi & milestone log FAQ (JSON untuk modal).
     */
    public function show($id, Request $request)
    {
        \App\Models\DaftarPustaka::ensurePublicPrivateEnum();
        FaqVersion::ensureIndonesianStatusEnum();
        FaqVersion::processDueScheduledPublications();

        $faq = Faq::with([
            'direktorat',
            'validasiLogs.actor.direktorat',
            'validasiLogs.actor.role',
            'versions' => fn ($q) => $q->where('status', '!=', 'Draf')
                ->orderByDesc('version_number')
                ->orderBy('updated_at', 'desc'),
            'versions.daftarPustaka' => fn ($q) => $q->summary(),
            'versions.validator',
            'tags',
            'dataEntry',
        ])->findOrFail($id);

        $isUnitCtx = !$request->routeIs('superadmin.*') && $this->isUnitContext($request);
        $ownDirId  = Auth::user()?->getEffectiveDirektoratId() ?? 1;
        $isOwnUnit = !$isUnitCtx || ((int) ($faq->tDirektorat_id ?: 1) === $ownDirId);

        if ($isUnitCtx) {
            $hasTerbit = $faq->versions->contains(fn ($v) => strtolower((string) $v->status) === 'terbit');
            if (!$isOwnUnit && !$hasTerbit) {
                abort(403, 'Akses ditolak: Anda hanya dapat melihat FAQ non-terbit milik unit Anda sendiri.');
            }
        }

        $visibleVersions = $isOwnUnit
            ? $faq->versions
            : $faq->versions->filter(fn ($v) => strtolower((string) $v->status) === 'terbit')->values();
        $displayLatest     = $visibleVersions->first();
        $latestTs          = $displayLatest?->updated_at ?? $displayLatest?->created_at ?? $faq->created_at;
        $st                = \App\Models\LogMahasiswa::getFaqInteractionSummary([$faq->id])[$faq->id] ?? ['views' => 0, 'likes' => 0, 'dislikes' => 0];
        $unitNama          = $faq->unit_name;
        $displayPertanyaan = ($isOwnUnit && $displayLatest && !empty($displayLatest->pertanyaan_draf))
            ? $displayLatest->pertanyaan_draf
            : $faq->pertanyaan;
        $displayTags       = ($isOwnUnit && $displayLatest)
            ? collect($displayLatest->getEffectiveTagNames($faq))
            : $faq->tags->pluck('nama');

        return response()->json([
            'status' => 'success',
            'data'   => [
                'id'                 => $faq->id,
                'pertanyaan'         => $displayPertanyaan,
                'created_at'         => $latestTs ? $latestTs->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') . ' WIB' : '-',
                'data_entry'         => $faq->dataEntry?->nama,
                'unit_id'            => (int) ($faq->tDirektorat_id ?: 1),
                'unit_nama'          => $unitNama,
                'is_pusat_unit'      => $faq->isPusatUnit(),
                'is_own_unit'        => $isOwnUnit,
                'tags'               => $displayTags,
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
                            'view_url' => $isFile ? route('pustaka.lihat', $dp->id) : null,
                        ] : null,
                        'created_at'         => $v->created_at ? $v->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') . ' WIB' : '-',
                        'updated_at'         => $ts ? $ts->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') . ' WIB' : '-',
                    ];
                }),
            ],
        ]);
    }

    /**
     * Ubah status FAQ dari Daftar FAQ Validator Admik maupun Override Manager ADMIK (Super Admin).
     */
    public function updateStatus(Request $request, $id)
    {
        if ($this->isUnitContext($request)) {
            abort(403, 'Akses ditolak.');
        }

        $request->validate([
            'status'  => 'required|in:Terbit,Diterima,Ditolak',
            'catatan' => 'required_if:status,Ditolak|nullable|string|max:2000',
        ], [
            'catatan.required_if' => 'Catatan revisi wajib diisi saat menarik atau menolak FAQ.',
        ]);

        try {
            FaqVersion::ensureIndonesianStatusEnum();
            DB::beginTransaction();

            $faq = Faq::with(['versions', 'tags'])->findOrFail($id);
            $latest = $faq->latest_version;
            $validatorId = Auth::id();
            if (!$validatorId) {
                DB::rollBack();
                abort(401, 'Sesi berakhir. Silakan login kembali.');
            }
            $isAdminOverride = Auth::user()?->isAdmin() ?? false;
            $prevStatus = (string) ($latest?->status ?? 'Draf');
            $prevNorm = strtolower($prevStatus);
            $cleanNote = trim((string) $request->input('catatan', ''));

            if (!$latest) {
                DB::rollBack();
                return redirect()->back()->with('error', "FAQ {$id} belum memiliki versi untuk diperbarui statusnya.");
            }

            if (!$isAdminOverride) {
                $allowed = match ($request->status) {
                    'Diterima' => in_array($prevNorm, ['menunggu validasi admik', 'menunggu validasi', 'diterima', 'terbit'], true),
                    'Terbit'   => in_array($prevNorm, ['diterima', 'terbit'], true),
                    'Ditolak'  => in_array($prevNorm, ['menunggu validasi admik', 'menunggu validasi', 'diterima', 'terbit'], true),
                    default    => false,
                };
                if (!$allowed) {
                    DB::rollBack();
                    return redirect()->back()
                        ->with('error', "Transisi status {$prevStatus} → {$request->status} tidak valid pada alur Validator Admik.");
                }
            }

            if (in_array($request->status, ['Diterima', 'Terbit'], true)) {
                $hasTags = $faq->tags->isNotEmpty() || (!empty($latest->tags_draf) && is_array($latest->tags_draf));
                if (!$hasTags) {
                    DB::rollBack();
                    return redirect()->back()
                        ->with('error', "Peringatan: FAQ {$id} belum memiliki Kata Kunci dan tidak dapat disetujui atau diterbitkan.");
                }
            }

            $updateData = [
                'status'             => $request->status,
                'rejected_by_stage'  => $request->status === 'Ditolak' ? 'admik' : null,
                'id_validator'       => $validatorId,
                'jawaban_sebelumnya' => $request->status === 'Ditolak' ? $latest->jawaban : null,
                'updated_at'         => now(),
            ];
            if ($cleanNote !== '' && $request->status === 'Ditolak') {
                $updateData['catatan'] = $cleanNote;
            } elseif (in_array($request->status, ['Diterima', 'Terbit'], true)) {
                $updateData['catatan'] = null;
            }
            $latest->update($updateData);

            // Jika FAQ ditarik/ditolak dari Daftar FAQ, turunkan juga versi lama yang masih Terbit agar hilang dari portal publik.
            if (in_array($request->status, ['Diterima', 'Ditolak'], true)) {
                FaqVersion::where('tFaqs_id', $faq->id)
                    ->where('id', '!=', $latest->id)
                    ->where('status', 'Terbit')
                    ->update([
                        'status'     => 'Diterima',
                        'updated_at' => now(),
                    ]);
            }

            $faq->touch();

            $logTahap = $request->status === 'Terbit' ? 'publikasi' : 'admik';
            $logAksi  = match ($request->status) {
                'Terbit'   => 'terbit',
                'Diterima' => 'setujui',
                default    => 'tolak',
            };

            $logNote = $cleanNote !== '' ? $cleanNote : null;
            if ($isAdminOverride) {
                if ($request->status === 'Terbit' && $prevStatus === 'Terbit') {
                    $logNote = $logNote ?: 'Ditinjau ulang & dikonfirmasi masih berlaku oleh Manager ADMIK (Super Admin).';
                } elseif ($request->status === 'Terbit') {
                    $logNote = $logNote ?: "Diterbitkan langsung melalui hak override Manager ADMIK (dari status {$prevStatus}).";
                } elseif ($request->status === 'Diterima') {
                    $logNote = $logNote ?: "Diubah ke status Diterima melalui hak override Manager ADMIK (dari status {$prevStatus}).";
                }
            }

            FaqValidasiLog::record($faq->id, $latest->id, $logTahap, $logAksi, $validatorId, $logNote);

            $actTone = match ($request->status) {
                'Terbit'   => 'terbit',
                'Diterima' => 'selesai',
                default    => 'revisi',
            };
            if ($isAdminOverride) {
                ActivityLog::record(
                    'faq',
                    'override',
                    'Override Status FAQ (Manager ADMIK)',
                    "{$latest->id} — {$faq->pertanyaan} ({$prevStatus} → {$request->status})" . ($logNote ? " · {$logNote}" : ''),
                    'faq',
                    (string) $faq->id,
                    "Override · {$request->status}",
                    $actTone,
                    (int) $validatorId
                );
            } else {
                $actTitle = match ($request->status) {
                    'Terbit'   => 'Menerbitkan FAQ',
                    'Diterima' => 'Menyetujui FAQ (ADMIK)',
                    default    => 'Menolak / Meminta Revisi FAQ',
                };
                ActivityLog::record(
                    'faq',
                    $logAksi,
                    $actTitle,
                    "{$latest->id} — {$faq->pertanyaan} ({$prevStatus} → {$request->status})" . ($logNote ? " · {$logNote}" : ''),
                    'faq',
                    (string) $faq->id,
                    $request->status,
                    $actTone,
                    (int) $validatorId
                );
            }

            DB::commit();

            $successMsg = ($isAdminOverride && $request->status === 'Terbit' && $prevStatus === 'Terbit')
                ? "FAQ {$id} telah ditinjau ulang dan ditandai mutakhir (Terbit)."
                : "Status FAQ {$id} berhasil diperbarui menjadi {$request->status}.";

            return redirect()->back()->with('success', $successMsg);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            DB::rollBack();
            throw $e;
        } catch (Throwable $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Gagal memperbarui status FAQ: ' . $e->getMessage());
        }
    }

    /**
     * Hapus FAQ beserta versinya.
     */
    public function destroy(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $faq = Faq::findOrFail($id);
            $this->assertUnitOwnership($faq, $request);

            if ($this->isUnitContext($request)) {
                $faq->loadMissing('versions');
                $latestSt = strtolower((string) ($faq->latest_version?->status ?? ''));
                $hasPublished = $faq->versions->contains(fn ($v) => strtolower((string) $v->status) === 'terbit');
                if ($hasPublished || in_array($latestSt, ['terbit', 'diterima', 'menunggu validasi admik'], true)) {
                    DB::rollBack();
                    return redirect()->back()
                        ->with('error', "FAQ {$id} tidak dapat dihapus oleh Validator Unit karena sudah diteruskan ke ADMIK atau berstatus Terbit.");
                }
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

            return redirect()->back()
                ->with('success', "FAQ {$id} beserta riwayat versinya berhasil dihapus.");
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            DB::rollBack();
            throw $e;
        } catch (Throwable $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Gagal menghapus FAQ: ' . $e->getMessage());
        }
    }

    /* =========================================================================
     * BUAT FAQ, UBAH FAQ & PRATINJAU UNGGAHAN FILE UNTUK VALIDATOR
     * (Langsung masuk ke Validasi FAQ berstatus 'Diterima' & siap diterbitkan)
     * ========================================================================= */

    public function create(Request $request)
    {
        DaftarPustaka::ensurePublicPrivateEnum();
        FaqVersion::ensureIndonesianStatusEnum();
        FaqVersion::processDueScheduledPublications();

        $isUnitVal     = $this->isUnitContext($request);
        $ownDirId      = Auth::user()?->getEffectiveDirektoratId() ?? 1;
        $newFaqId      = Faq::generateNextId();
        $tags          = Tag::orderBy('nama', 'asc')->get();
        $daftarPustaka = DaftarPustaka::summary()->orderBy('id', 'desc')->get();

        $allFaqsQuery = Faq::with(['versions', 'tags'])->orderBy('id', 'asc');
        if ($isUnitVal) {
            $allFaqsQuery->where('tDirektorat_id', $ownDirId);
        }
        $allFaqs = $allFaqsQuery->get();

        $selectedExistingFaq = null;
        if ($request->filled('faq_id')) {
            $selectedExistingFaq = $allFaqs->firstWhere('id', $request->query('faq_id'));
        }
        $prefillPertanyaan = trim((string) $request->query('pertanyaan', ''));

        return view('validator.buatfaq', compact(
            'newFaqId',
            'tags',
            'daftarPustaka',
            'allFaqs',
            'selectedExistingFaq',
            'prefillPertanyaan'
        ));
    }

    public function edit(Request $request, $id)
    {
        DaftarPustaka::ensurePublicPrivateEnum();
        FaqVersion::ensureIndonesianStatusEnum();
        FaqVersion::processDueScheduledPublications();

        $isUnitVal = $this->isUnitContext($request);
        $faq = Faq::with([
            'versions.daftarPustaka' => fn ($q) => $q->summary(),
            'tags',
            'direktorat',
        ])->findOrFail($id);
        $this->assertUnitOwnership($faq, $request);

        $latest = $faq->latest_version;
        $st = $latest ? strtolower((string) $latest->status) : 'draf';

        if ($isUnitVal && in_array($st, ['menunggu validasi admik', 'diterima'], true)) {
            return redirect()->route('validator.unit.daftarFAQ')
                ->with('error', "FAQ {$faq->id} sedang ditinjau oleh Validator Admik dan terkunci sementara.");
        }

        // Opsi B: tampilkan draf pertanyaan & kata kunci pada form edit tanpa mengubah data tfaqs live.
        if ($latest && !empty($latest->pertanyaan_draf)) {
            $faq->pertanyaan = $latest->pertanyaan_draf;
        }
        if ($latest && is_array($latest->tags_draf) && !empty($latest->tags_draf)) {
            $faq->setRelation('tags', Tag::whereIn('id', $latest->tags_draf)->orderBy('nama')->get());
        }

        $tags = Tag::orderBy('nama', 'asc')->get();
        $daftarPustaka = DaftarPustaka::summary()->orderBy('id', 'desc')->get();
        $allFaqsQuery = Faq::with(['versions', 'tags'])->orderBy('id', 'asc');
        if ($isUnitVal) {
            $allFaqsQuery->where('tDirektorat_id', Auth::user()?->getEffectiveDirektoratId() ?? 1);
        }
        $allFaqs = $allFaqsQuery->get();
        $isInPlaceEdit   = $isUnitVal && $latest && in_array($st, ['ditolak', 'rejected', 'menunggu validasi unit', 'draf', 'draft'], true);
        $forceNewVersion = !$isInPlaceEdit && in_array($st, ['diterima', 'terbit', 'approved', 'active'], true);

        return view('validator.buatfaq', [
            'faq'             => $faq,
            'isEdit'          => true,
            'forceNewVersion' => $forceNewVersion,
            'newFaqId'        => $faq->id,
            'nextVersionId'   => $isInPlaceEdit ? $latest->id : $faq->generateNextVersionId(),
            'latestVersion'   => $latest,
            'tags'            => $tags,
            'daftarPustaka'   => $daftarPustaka,
            'allFaqs'         => $allFaqs,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'pertanyaan'      => 'required|string',
            'jawaban'         => 'required|string',
            'tags'            => 'nullable|string',
            'pustaka_id'      => 'nullable|integer|exists:tdaftarpustaka,id',
            'sumber_link'     => 'nullable|string|max:500',
            'mode_faq'        => 'nullable|in:new,existing',
            'existing_faq_id' => 'nullable|string|exists:tfaqs,id',
        ], [
            'pertanyaan.required' => 'Pertanyaan FAQ wajib diisi.',
            'jawaban.required'    => 'Jawaban FAQ wajib diisi.',
            'sumber_link.max'     => 'Panjang URL / rujukan tautan maksimal 500 karakter.',
        ]);

        try {
            DaftarPustaka::ensurePublicPrivateEnum();
            FaqVersion::ensureIndonesianStatusEnum();
            Tag::ensureUnitOwnershipColumn();
            DB::beginTransaction();

            $isUnitVal   = $this->isUnitContext($request);
            $validatorId = Auth::id();
            if (!$validatorId) {
                DB::rollBack();
                abort(401, 'Sesi berakhir. Silakan login kembali.');
            }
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
                        "Peringatan: Tidak dapat menambahkan FAQ karena Pertanyaan dan Jawaban sama persis dengan FAQ yang sudah ada ({$exactDraftMatch['id']} / {$exactDraftMatch['version_id']})."
                    );
            }

            $tagIds = [];
            if ($request->filled('tags')) {
                $rawTags = explode(',', $request->tags);
                $resolvedTags = FileImportParser::resolveMatchingSystemTags($rawTags);
                foreach ($resolvedTags as $tagText) {
                    $t = $this->findOrCreateSystemTag((string) $tagText, $ownDirId);
                    if ($t !== null) {
                        $tagIds[] = $t->id;
                    }
                }
            }
            $uniqueTagIds = array_values(array_unique(array_map('intval', $tagIds)));

            if (empty($uniqueTagIds)) {
                DB::rollBack();
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Peringatan: Kata Kunci wajib dilengkapi sebelum menyimpan FAQ.');
            }

            if ($isExistingMode) {
                $faq = Faq::with('versions')->findOrFail($request->existing_faq_id);
                $this->assertUnitOwnership($faq, $request);
                $faqId = $faq->id;
                $latestExisting = $faq->latest_version;
                $latestExistingSt = $latestExisting ? strtolower((string) $latestExisting->status) : 'draf';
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
                    'id_dataentry'   => $validatorId,
                    'tDirektorat_id' => $ownDirId,
                    'pertanyaan'     => $request->pertanyaan,
                ]);
                $versionId = $faqId . '-V1';
            }

            $pustakaId = null;
            if ($request->filled('pustaka_id')) {
                $pustakaId = (int) $request->pustaka_id;
            } elseif ($request->filled('sumber_link')) {
                $pustakaId = $this->resolveOrCreateLinkPustaka((string) $request->sumber_link, $ownDirId, true)->id;
            }

            $targetStatus = $isUnitVal ? 'Menunggu Validasi Admik' : 'Diterima';
            $holdDraftMetadata = $isExistingMode && $faq->hasApprovedOrTerbitVersion();
            $cleanPertanyaan   = trim((string) $request->pertanyaan);

            FaqVersion::updateOrCreate(
                ['id' => $versionId],
                [
                    'tDaftarPustakas_id' => $pustakaId,
                    'tFaqs_id'           => $faqId,
                    'id_validator'       => $validatorId,
                    'pertanyaan_draf'    => ($holdDraftMetadata && $cleanPertanyaan !== trim((string) $faq->pertanyaan)) ? $cleanPertanyaan : null,
                    'jawaban'            => $request->jawaban,
                    'jawaban_sebelumnya' => null,
                    'tags_draf'          => ($holdDraftMetadata && !empty($uniqueTagIds)) ? $uniqueTagIds : null,
                    'status'             => $targetStatus,
                    'rejected_by_stage'  => null,
                    'catatan'            => null,
                ]
            );

            FaqValidasiLog::record(
                $faqId,
                $versionId,
                $isUnitVal ? 'unit' : 'admik',
                'ajukan',
                $validatorId,
                $isUnitVal
                    ? 'Disusun langsung oleh Validator Unit dan diteruskan ke Validator Admik.'
                    : 'Disusun langsung oleh Validator Admik (Siap Terbit).'
            );

            if ($isExistingMode) {
                FaqVersion::where('tFaqs_id', $faqId)
                    ->where('id', '!=', $versionId)
                    ->whereIn('status', ['Draf', 'Ditolak'])
                    ->delete();
                FaqVersion::syncLatestFlag($faqId);
                $faq->touch();
            }

            if (!$holdDraftMetadata) {
                $faq->tags()->syncWithoutDetaching($uniqueTagIds);
            }

            DB::commit();

            ActivityLog::record(
                'faq',
                'ajukan',
                $isUnitVal ? 'Membuat & Meneruskan FAQ Unit' : 'Membuat FAQ (Siap Terbit)',
                "{$versionId} — {$request->pertanyaan}",
                'faq',
                (string) $faqId,
                $targetStatus,
                $isUnitVal ? 'validasi' : 'selesai',
                (int) $validatorId
            );

            if ($isUnitVal) {
                return redirect()->route('validator.unit.daftarFAQ')
                    ->with('success', "FAQ {$faqId} ({$versionId}) berhasil disimpan dan langsung diteruskan ke Validator Admik!");
            }

            return redirect()->route('validator.validasiFAQ')
                ->with('success', "FAQ {$faqId} ({$versionId}) berhasil disimpan ke Validasi FAQ (status Diterima) dan siap diterbitkan!");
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

    public function update(Request $request, $id)
    {
        $request->validate([
            'pertanyaan'     => 'required|string',
            'jawaban'        => 'required|string',
            'version_action' => 'nullable|in:update_draft,new_version',
            'tags'           => 'nullable|string',
            'pustaka_id'     => 'nullable|integer|exists:tdaftarpustaka,id',
            'sumber_link'    => 'nullable|string|max:500',
        ], [
            'sumber_link.max' => 'Panjang URL / rujukan tautan maksimal 500 karakter.',
        ]);

        try {
            DaftarPustaka::ensurePublicPrivateEnum();
            FaqVersion::ensureIndonesianStatusEnum();
            Tag::ensureUnitOwnershipColumn();
            DB::beginTransaction();

            $isUnitVal   = $this->isUnitContext($request);
            $faq         = Faq::with('versions')->findOrFail($id);
            $this->assertUnitOwnership($faq, $request);
            $validatorId = Auth::id();
            if (!$validatorId) {
                DB::rollBack();
                abort(401, 'Sesi berakhir. Silakan login kembali.');
            }
            $ownDirId = Auth::user()?->getEffectiveDirektoratId() ?? 1;

            $latest = $faq->latest_version;
            $currentSt = $latest ? strtolower((string) $latest->status) : 'draf';
            if ($isUnitVal && in_array($currentSt, ['menunggu validasi admik', 'diterima'], true)) {
                DB::rollBack();
                return redirect()->route('validator.unit.daftarFAQ')
                    ->with('error', "FAQ {$faq->id} sedang ditinjau oleh Validator Admik dan terkunci sementara.");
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

            $tagIds = [];
            if ($request->filled('tags')) {
                $rawTags = explode(',', $request->tags);
                $resolvedTags = FileImportParser::resolveMatchingSystemTags($rawTags);
                foreach ($resolvedTags as $tagText) {
                    $t = $this->findOrCreateSystemTag((string) $tagText, $ownDirId);
                    if ($t !== null) {
                        $tagIds[] = $t->id;
                    }
                }
            }
            $uniqueTagIds = array_values(array_unique(array_map('intval', $tagIds)));

            if (empty($uniqueTagIds)) {
                DB::rollBack();
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Peringatan: Kata Kunci wajib dilengkapi sebelum menyimpan perubahan FAQ.');
            }

            $holdDraftMetadata = $faq->hasApprovedOrTerbitVersion();
            $cleanPertanyaan   = trim((string) $request->pertanyaan);

            if ($holdDraftMetadata) {
                $faq->touch();
            } else {
                $faq->update([
                    'pertanyaan' => $cleanPertanyaan,
                    'updated_at' => now(),
                ]);
            }

            $pustakaId = null;
            if ($request->filled('pustaka_id')) {
                $pustakaId = (int) $request->pustaka_id;
            } elseif ($request->filled('sumber_link')) {
                $pustakaId = $this->resolveOrCreateLinkPustaka((string) $request->sumber_link, $ownDirId, true)->id;
            }

            $targetStatus  = $isUnitVal ? 'Menunggu Validasi Admik' : 'Diterima';
            $isInPlaceEdit = $isUnitVal && $latest && in_array($currentSt, ['ditolak', 'rejected', 'menunggu validasi unit', 'draf', 'draft'], true);

            if ($isInPlaceEdit) {
                $savedVersionId = $latest->id;
                $latest->update([
                    'tDaftarPustakas_id' => $pustakaId,
                    'id_validator'       => $validatorId,
                    'pertanyaan_draf'    => ($holdDraftMetadata && $cleanPertanyaan !== trim((string) $faq->pertanyaan)) ? $cleanPertanyaan : null,
                    'jawaban'            => $request->jawaban,
                    'jawaban_sebelumnya' => null,
                    'tags_draf'          => ($holdDraftMetadata && !empty($uniqueTagIds)) ? $uniqueTagIds : null,
                    'status'             => $targetStatus,
                    'rejected_by_stage'  => null,
                    'catatan'            => null,
                    'updated_at'         => now(),
                ]);
            } else {
                $savedVersionId = $faq->generateNextVersionId();
                FaqVersion::updateOrCreate(
                    ['id' => $savedVersionId],
                    [
                        'tDaftarPustakas_id' => $pustakaId,
                        'tFaqs_id'           => $faq->id,
                        'id_validator'       => $validatorId,
                        'pertanyaan_draf'    => ($holdDraftMetadata && $cleanPertanyaan !== trim((string) $faq->pertanyaan)) ? $cleanPertanyaan : null,
                        'jawaban'            => $request->jawaban,
                        'jawaban_sebelumnya' => null,
                        'tags_draf'          => ($holdDraftMetadata && !empty($uniqueTagIds)) ? $uniqueTagIds : null,
                        'status'             => $targetStatus,
                        'rejected_by_stage'  => null,
                        'catatan'            => null,
                    ]
                );
            }

            $logAksi = 'ajukan';
            $logNote = $isUnitVal
                ? 'Diperbarui oleh Validator Unit dan diteruskan ke Validator Admik.'
                : 'Diperbarui langsung oleh Validator Admik (Siap Terbit).';
            if ($isInPlaceEdit) {
                if (in_array($currentSt, ['ditolak', 'rejected'], true)) {
                    $logAksi = 'revisi';
                    $logNote = 'Direvisi oleh Validator Unit dan diajukan ulang ke Validator Admik.';
                } elseif ($currentSt === 'menunggu validasi unit') {
                    $logAksi = 'setujui';
                    $logNote = 'Disunting & disetujui di tahap Unit (' . $faq->unit_name . ') dan diteruskan ke Validator Admik.';
                }
            }

            FaqValidasiLog::record(
                $faq->id,
                $savedVersionId,
                $isUnitVal ? 'unit' : 'admik',
                $logAksi,
                $validatorId,
                $logNote
            );

            FaqVersion::where('tFaqs_id', $faq->id)
                ->where('id', '!=', $savedVersionId)
                ->whereIn('status', ['Draf', 'Ditolak'])
                ->delete();
            FaqVersion::syncLatestFlag($faq->id);

            if (!$holdDraftMetadata) {
                $faq->tags()->sync($uniqueTagIds);
            }

            DB::commit();

            ActivityLog::record(
                'faq',
                'ajukan',
                $isUnitVal ? 'Memperbarui & Meneruskan FAQ Unit' : 'Memperbarui FAQ (Siap Terbit)',
                "{$savedVersionId} — {$request->pertanyaan}",
                'faq',
                (string) $faq->id,
                $targetStatus,
                $isUnitVal ? 'validasi' : 'selesai',
                (int) $validatorId
            );

            if ($isUnitVal) {
                return redirect()->route('validator.unit.daftarFAQ')
                    ->with('success', "FAQ {$faq->id} ({$savedVersionId}) berhasil diperbarui dan diteruskan ke Validator Admik!");
            }

            return redirect()->route('validator.validasiFAQ')
                ->with('success', "FAQ {$faq->id} ({$savedVersionId}) berhasil disimpan dengan status Diterima dan siap diterbitkan!");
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

    public function checkDuplicate(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $a = $request->has('a') ? trim((string) $request->query('a', '')) : null;
        $excludeId = $request->query('exclude_id');
        $threshold = (float) $request->query('threshold', 50.0);

        $service = new FaqSimilarityService();
        $result = $service->analyzeQuestion($q, $excludeId, $threshold, $a);

        return response()->json([
            'status'                => 'success',
            'has_exact_match'       => $result['has_exact_match'],
            'exact_match'           => $result['exact_match'],
            'has_exact_draft_match' => $result['has_exact_draft_match'],
            'exact_draft_match'     => $result['exact_draft_match'],
            'max_similarity'        => $result['max_similarity'],
            'candidates'            => $result['candidates'],
            'duplicates'            => $result['candidates'],
        ]);
    }

    /**
     * Menyimpan hasil pratinjau unggahan file dari Validator:
     * - Validator Admik -> langsung 'Diterima'
     * - Validator Unit -> langsung 'Menunggu Validasi Admik' (tDirektorat_id unitnya)
     */
    public function submitPratinjau(Request $request)
    {
        $selectedIds = $request->input('selected_ids', []);
        $itemsJson = $request->input('items_json');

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

        $isUnitVal   = $this->isUnitContext($request);
        $ownDirId    = Auth::user()?->getEffectiveDirektoratId() ?? 1;
        $validatorId = Auth::id();
        if (!$validatorId) {
            abort(401, 'Sesi berakhir. Silakan login kembali.');
        }
        $similarityService = new FaqSimilarityService();

        $missingTags = [];
        $exactDraftConflicts = [];

        foreach ($items as $item) {
            $itemKey = $item['row_key'] ?? $item['version_id'] ?? $item['id'];
            if (in_array($itemKey, $selectedIds) || in_array($item['id'], $selectedIds)) {
                $pertanyaanText = trim((string) ($item['pertanyaan'] ?? ''));
                $jawabanText = trim((string) ($item['jawaban'] ?? ''));
                $itemTags = is_array($item['tags'] ?? null) ? array_filter($item['tags'], fn($t) => trim((string) $t) !== '') : [];

                $draftMatch = $similarityService->findExactDraftMatch($pertanyaanText, $jawabanText);
                if ($draftMatch !== null) {
                    $exactDraftConflicts[] = ($item['id'] ?? $itemKey) . " (sama persis dengan {$draftMatch['id']} / {$draftMatch['version_id']})";
                }

                if (empty($itemTags)) {
                    $missingTags[] = $item['id'] ?? $itemKey;
                }
            }
        }

        if (!empty($exactDraftConflicts)) {
            return redirect()->back()->with(
                'error',
                'Peringatan: Tidak dapat melanjutkan karena Pertanyaan dan Jawaban sama persis dengan FAQ yang sudah ada: ' . implode(', ', $exactDraftConflicts) . '.'
            );
        }

        if (!empty($missingTags)) {
            return redirect()->back()->with(
                'error',
                'Peringatan: FAQ (' . implode(', ', $missingTags) . ') belum memiliki Kata Kunci. Silakan lengkapi melalui tombol Ubah terlebih dahulu.'
            );
        }

        try {
            DaftarPustaka::ensurePublicPrivateEnum();
            FaqVersion::ensureIndonesianStatusEnum();
            Tag::ensureUnitOwnershipColumn();
            DB::beginTransaction();
            $savedCount = 0;
            $remainingItems = [];
            $targetStatus = $isUnitVal ? 'Menunggu Validasi Admik' : 'Diterima';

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
                        'id_dataentry'   => $validatorId,
                        'tDirektorat_id' => $ownDirId,
                        'pertanyaan'     => $pertanyaanText,
                    ]);
                    $versionId = $faqId . '-V1';

                    $pustakaId = null;
                    $pustakaJudul = trim((string) ($item['pustaka_judul'] ?? ''));
                    if ($pustakaJudul !== '' && !in_array(strtolower($pustakaJudul), ['belum diisi', 'tidak ada (opsional)'], true)) {
                        $pustakaId = $this->resolveOrCreateLinkPustaka($pustakaJudul, $ownDirId, false)->id;
                    }

                    FaqVersion::create([
                        'id'                 => $versionId,
                        'tDaftarPustakas_id' => $pustakaId,
                        'tFaqs_id'           => $faqId,
                        'id_validator'       => $validatorId,
                        'jawaban'            => $item['jawaban'] ?? '',
                        'status'             => $targetStatus,
                        'rejected_by_stage'  => null,
                        'catatan'            => null,
                    ]);

                    FaqValidasiLog::record(
                        $faqId,
                        $versionId,
                        $isUnitVal ? 'unit' : 'admik',
                        'ajukan',
                        $validatorId,
                        $isUnitVal
                            ? 'Diunggah oleh Validator Unit dan diteruskan ke Validator Admik.'
                            : 'Diunggah langsung oleh Validator Admik (Siap Terbit).'
                    );
                    ActivityLog::record(
                        'faq',
                        'ajukan',
                        $isUnitVal ? 'Mengunggah FAQ Unit' : 'Mengunggah FAQ (Siap Terbit)',
                        "{$versionId} — {$pertanyaanText}",
                        'faq',
                        (string) $faqId,
                        $targetStatus,
                        $isUnitVal ? 'validasi' : 'selesai',
                        (int) $validatorId
                    );

                    if (!empty($item['tags']) && is_array($item['tags'])) {
                        $tagIds = [];
                        $resolvedTags = FileImportParser::resolveMatchingSystemTags($item['tags']);
                        foreach ($resolvedTags as $tagName) {
                            $t = $this->findOrCreateSystemTag((string) $tagName, $ownDirId);
                            if ($t !== null) {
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

            if ($isUnitVal) {
                return redirect()->route('validator.unit.daftarFAQ')
                    ->with('success', "{$savedCount} FAQ dari unggahan berkas berhasil disimpan dan diteruskan ke Validator Admik!");
            }

            return redirect()->route('validator.validasiFAQ')
                ->with('success', "{$savedCount} FAQ dari unggahan berkas berhasil masuk ke Validasi FAQ (status Diterima) dan siap diterbitkan!");
        } catch (Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menyimpan FAQ dari pratinjau: ' . $e->getMessage());
        }
    }
}
