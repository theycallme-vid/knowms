<?php

namespace App\Http\Controllers\superadmin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PortalController;
use App\Models\ActivityLog;
use App\Models\Direktorat;
use App\Models\Faq;
use App\Models\FaqVersion;
use App\Models\LogMahasiswa;
use App\Models\Role;
use App\Models\Session;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class PenggunaAksesController extends Controller
{
    /**
     * Menampilkan Dashboard Super Admin dengan query agregasi SQL terindeks & zona waktu Jakarta (GMT+7).
     */
    public function dashboard(Request $request)
    {
        FaqVersion::ensureIndonesianStatusEnum();
        FaqVersion::processDueScheduledPublications();

        $nowJkt = Carbon::now('Asia/Jakarta');

        try {
            $allDirs = Direktorat::orderByDesc('is_pusat')->orderBy('nama')->get();
            $pusatDirId = (int) ($allDirs->firstWhere('is_pusat', true)?->id ?? 1);
            $dirNamesById = $allDirs->pluck('nama', 'id');
            $activeUnitsCount = $allDirs->filter(fn ($d) => (bool) ($d->is_active ?? true))->count();

            $unitStatsMap = [];
            foreach ($allDirs as $dir) {
                $unitStatsMap[(int) $dir->id] = [
                    'id'            => (int) $dir->id,
                    'nama'          => $dir->nama,
                    'is_pusat'      => (bool) $dir->is_pusat,
                    'is_active'     => (bool) ($dir->is_active ?? true),
                    'category'      => Direktorat::isFakultasName($dir->nama) ? 'fakultas' : 'unit',
                    'waiting_unit'  => 0,
                    'waiting_admik' => 0,
                    'waiting_total' => 0,
                    'overdue'       => 0,
                    'terbit'        => 0,
                    'ditolak'       => 0,
                ];
            }

            $totalFaq = 0;
            $faqThisMonth = 0;
            $faqTerbitThisMonth = 0;
            $terbitCount = 0;
            $disetujuiCount = 0;
            $menungguCount = 0;
            $ditolakCount = 0;
            $draftCount = 0;
            $overdueWaitingCount = 0;
            $unitWaitingCount = 0;
            $unitOverdueCount = 0;
            $admikWaitingCount = 0;
            $admikOverdueCount = 0;
            $staleFaqCount = 0;
            $freshFaqCount = 0;
            $oldestTerbitTs = null;

            $monthStartStr    = $nowJkt->copy()->startOfMonth()->toDateTimeString();
            $overdueCutoffStr = $nowJkt->copy()->subDays(3)->toDateTimeString();
            $staleCutoffStr   = $nowJkt->copy()->subDays(180)->toDateTimeString();

            // 1 query SQL agregasi terindeks (memakai idx_tfaqsversion_latest_status & PK tfaqs)
            // Jika versi terbaru masih Draf namun versi lama masih aktif Terbit, tetap dihitung sebagai Terbit.
            $aggFaqRows = DB::table('tfaqs as f')
                ->leftJoin('tfaqsversion as fv', function ($j) {
                    $j->on('fv.tFaqs_id', '=', 'f.id')->where('fv.is_latest', 1);
                })
                ->selectRaw('COALESCE(f.tDirektorat_id, ?) as dir_id', [$pusatDirId])
                ->selectRaw("CASE WHEN LOWER(COALESCE(fv.status, 'draf')) = 'draf' AND EXISTS (SELECT 1 FROM tfaqsversion fv_pub WHERE fv_pub.tFaqs_id = f.id AND LOWER(fv_pub.status) = 'terbit') THEN 'terbit' ELSE LOWER(COALESCE(fv.status, 'draf')) END as status_norm")
                ->selectRaw("CASE WHEN LOWER(COALESCE(fv.status, '')) IN ('menunggu validasi unit', 'menunggu validasi admik', 'menunggu validasi', 'submitted', 'pending') AND COALESCE(fv.updated_at, fv.created_at) <= ? THEN 1 ELSE 0 END as is_overdue", [$overdueCutoffStr])
                ->selectRaw("CASE WHEN (LOWER(COALESCE(fv.status, '')) = 'terbit' OR (LOWER(COALESCE(fv.status, 'draf')) = 'draf' AND EXISTS (SELECT 1 FROM tfaqsversion fv_pub2 WHERE fv_pub2.tFaqs_id = f.id AND LOWER(fv_pub2.status) = 'terbit'))) AND COALESCE(fv.updated_at, fv.created_at, f.updated_at) <= ? THEN 1 ELSE 0 END as is_stale", [$staleCutoffStr])
                ->selectRaw("CASE WHEN (LOWER(COALESCE(fv.status, '')) = 'terbit' OR (LOWER(COALESCE(fv.status, 'draf')) = 'draf' AND EXISTS (SELECT 1 FROM tfaqsversion fv_pub3 WHERE fv_pub3.tFaqs_id = f.id AND LOWER(fv_pub3.status) = 'terbit'))) AND COALESCE(fv.updated_at, fv.created_at, f.created_at) >= ? THEN 1 ELSE 0 END as is_terbit_month", [$monthStartStr])
                ->selectRaw("CASE WHEN f.created_at >= ? THEN 1 ELSE 0 END as is_created_month", [$monthStartStr])
                ->selectRaw('COUNT(*) as total')
                ->selectRaw("MIN(CASE WHEN LOWER(COALESCE(fv.status, '')) = 'terbit' THEN COALESCE(fv.updated_at, fv.created_at, f.updated_at) END) as oldest_terbit_ts")
                ->groupBy('dir_id', 'status_norm', 'is_overdue', 'is_stale', 'is_terbit_month', 'is_created_month')
                ->get();

            foreach ($aggFaqRows as $row) {
                $cnt = (int) $row->total;
                $totalFaq += $cnt;
                if ((int) $row->is_created_month === 1) {
                    $faqThisMonth += $cnt;
                }
                if ((int) $row->is_terbit_month === 1) {
                    $faqTerbitThisMonth += $cnt;
                }

                $dirId = (int) ($row->dir_id ?: $pusatDirId);
                if (!isset($unitStatsMap[$dirId])) {
                    $unitStatsMap[$dirId] = [
                        'id'            => $dirId,
                        'nama'          => $dirNamesById[$dirId] ?? 'Direktorat Akademik',
                        'is_pusat'      => $dirId === $pusatDirId,
                        'is_active'     => true,
                        'waiting_unit'  => 0,
                        'waiting_admik' => 0,
                        'waiting_total' => 0,
                        'overdue'       => 0,
                        'terbit'        => 0,
                        'ditolak'       => 0,
                    ];
                }

                $st = (string) $row->status_norm;
                if ($st === 'terbit') {
                    $terbitCount += $cnt;
                    $unitStatsMap[$dirId]['terbit'] += $cnt;
                    if ((int) $row->is_stale === 1) {
                        $staleFaqCount += $cnt;
                        if (!empty($row->oldest_terbit_ts)) {
                            $tsCandidate = Carbon::parse($row->oldest_terbit_ts)->timezone('Asia/Jakarta');
                            if ($oldestTerbitTs === null || $tsCandidate->lt($oldestTerbitTs)) {
                                $oldestTerbitTs = $tsCandidate;
                            }
                        }
                    } else {
                        $freshFaqCount += $cnt;
                    }
                } elseif ($st === 'diterima') {
                    $disetujuiCount += $cnt;
                } elseif (FaqVersion::isWaitingValidation($st)) {
                    $menungguCount += $cnt;
                    $isOverdue = ((int) $row->is_overdue === 1);
                    if ($isOverdue) {
                        $overdueWaitingCount += $cnt;
                        $unitStatsMap[$dirId]['overdue'] += $cnt;
                    }
                    if ($st === 'menunggu validasi unit') {
                        $unitWaitingCount += $cnt;
                        if ($isOverdue) {
                            $unitOverdueCount += $cnt;
                        }
                        $unitStatsMap[$dirId]['waiting_unit'] += $cnt;
                    } else {
                        $admikWaitingCount += $cnt;
                        if ($isOverdue) {
                            $admikOverdueCount += $cnt;
                        }
                        $unitStatsMap[$dirId]['waiting_admik'] += $cnt;
                    }
                    $unitStatsMap[$dirId]['waiting_total'] += $cnt;
                } elseif ($st === 'ditolak') {
                    $ditolakCount += $cnt;
                    $unitStatsMap[$dirId]['ditolak'] += $cnt;
                } else {
                    $draftCount += $cnt;
                }
            }

            $totalFaqNonDraft = max(0, $totalFaq - $draftCount);
            $oldestStaleDays = $oldestTerbitTs ? (int) $oldestTerbitTs->diffInDays($nowJkt) : 0;

            $unitBottlenecks = collect($unitStatsMap)
                ->filter(fn ($u) => $u['is_active'] || $u['terbit'] > 0)
                ->sort(function ($a, $b) {
                    if ($b['terbit'] !== $a['terbit']) {
                        return $b['terbit'] <=> $a['terbit'];
                    }
                    if ($b['is_pusat'] !== $a['is_pusat']) {
                        return (int) $b['is_pusat'] <=> (int) $a['is_pusat'];
                    }
                    return strcmp((string) $a['nama'], (string) $b['nama']);
                })
                ->map(fn ($u) => (object) $u)
                ->values();

            $userRoleCounts = User::where('is_active', true)
                ->selectRaw('tRoles_id, COUNT(*) as total')
                ->groupBy('tRoles_id')
                ->pluck('total', 'tRoles_id');
            $admCount = (int) ($userRoleCounts[1] ?? 0);
            $deCount  = (int) ($userRoleCounts[2] ?? 0);
            $valCount = (int) ($userRoleCounts[3] ?? 0);
            $totalActiveUsers = (int) $userRoleCounts->sum();
            $totalRolesCount = Role::count() ?: 3;

            $trendStart       = $nowJkt->copy()->subDays(6)->startOfDay();
            $prevTrendStart   = $nowJkt->copy()->subDays(13)->startOfDay();
            $logWindowStart   = $nowJkt->copy()->subDays(29)->startOfDay(); // Sinkron dengan preset Explorer 30d
            $ignoredLogTokens = ['buka-faq', 'buka-faq-guest', 'feedback-membantu', 'feedback-belum'];

            $weeklySearches = 0;
            $prevWeeklySearches = 0;
            $weeklyDeltaPct = null;

            // 1.1 Celah Pengetahuan: Pencarian Mahasiswa Tanpa Hasil (30 hari terakhir, dapat difilter per Fakultas/Tamu)
            $gapUnitOptions = ['all' => 'Semua Fakultas & Tamu'];
            foreach (PortalController::FAKULTAS_MAP as $fCode => $fName) {
                $gapUnitOptions[(string) $fCode] = $fName;
            }
            $gapUnitOptions['GUEST'] = 'Tamu / Pengunjung Umum';

            $reqGapUnit      = trim((string) $request->query('gap_unit', 'all'));
            $selectedGapUnit = array_key_exists($reqGapUnit, $gapUnitOptions) ? $reqGapUnit : 'all';

            $zeroResultKeywords  = collect();
            $zeroResultTotal     = 0;
            $zeroResultCardTotal = 0;
            $zeroResultBySegment = [];
            $realViewSearchCount = 0;

            if (Schema::hasTable('tlogmahasiswa')) {
                $weeklyAgg = DB::table('tlogmahasiswa')
                    ->where('waktu_pencarian', '>=', $prevTrendStart)
                    ->where(function ($sub) {
                        $sub->whereIn('jenis_interaksi', ['view', 'zero_result'])
                            ->orWhere(fn ($zq) => $zq->whereNull('tFaqs_id')->where('hasil', 0));
                    })
                    ->selectRaw('SUM(CASE WHEN waktu_pencarian >= ? THEN 1 ELSE 0 END) as curr_total', [$trendStart])
                    ->selectRaw('SUM(CASE WHEN waktu_pencarian < ? THEN 1 ELSE 0 END) as prev_total', [$trendStart])
                    ->first();

                $weeklySearches     = (int) ($weeklyAgg->curr_total ?? 0);
                $prevWeeklySearches = (int) ($weeklyAgg->prev_total ?? 0);
                $weeklyDeltaPct     = $prevWeeklySearches > 0
                    ? (int) round((($weeklySearches - $prevWeeklySearches) / $prevWeeklySearches) * 100)
                    : null;

                $monthlyAgg = DB::table('tlogmahasiswa')
                    ->where('waktu_pencarian', '>=', $logWindowStart)
                    ->selectRaw("SUM(CASE WHEN jenis_interaksi = 'view' THEN 1 ELSE 0 END) as view_total")
                    ->selectRaw('SUM(CASE WHEN tFaqs_id IS NULL AND hasil = 0 THEN 1 ELSE 0 END) as zero_total')
                    ->first();

                $realViewSearchCount = (int) ($monthlyAgg->view_total ?? 0);
                $zeroResultTotal     = (int) ($monthlyAgg->zero_total ?? 0);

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

                $tagRouteUrl = route('superadmin.katakunci');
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
                        ->map(function ($item) use ($tagRouteUrl) {
                            arsort($item['segments']);
                            $topSeg = (string) (array_key_first($item['segments']) ?? 'Mahasiswa');
                            return [
                                'keyword'     => $item['keyword'],
                                'count'       => $item['count'],
                                'top_segment' => $topSeg,
                                'last_label'  => $item['last_at']->translatedFormat('d M, H.i') . ' WIB',
                                'search_url'  => route('superadmin.daftarFAQ', ['search' => $item['keyword']]),
                                'tag_url'     => $tagRouteUrl,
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
                $zeroResultCardTotal = (int) $activeGapSlice['total'];
            }

            $monthlySearchTotal = $realViewSearchCount + $zeroResultTotal;
            $searchSuccessRate = $monthlySearchTotal > 0
                ? (int) round(($realViewSearchCount / $monthlySearchTotal) * 100)
                : null;

            $initialExplorer = $this->buildExplorerPayload(
                'topik',
                '30d',
                null,
                null,
                'desc',
                $nowJkt,
                $allDirs
            );

            // 1.3 Pantauan Panggilan Konsultasi Langsung (7 hari terakhir dari tvideocall bila tabel masih tersedia)
            $allowedCallIds = [$pusatDirId];
            $callTargetUnits = $allDirs
                ->filter(fn ($d) => in_array((int) $d->id, $allowedCallIds, true))
                ->pluck('nama')
                ->values()
                ->all();

            $callStats = (object) [
                'weekly_total'      => 0,
                'answered'          => 0,
                'missed_or_waiting' => 0,
                'waiting_now'       => 0,
                'top_fakultas'      => null,
                'target_units'      => $callTargetUnits,
            ];

            if (Schema::hasTable('tvideocall')) {
                $recentCalls = DB::table('tvideocall')
                    ->where('created_at', '>=', $trendStart)
                    ->get(['status', 'admin_id', 'fakultas', 'created_at']);

                $callStats->weekly_total = $recentCalls->count();
                $callStats->answered = $recentCalls->filter(function ($c) {
                    $stCall = strtolower((string) $c->status);
                    return $stCall === 'connected' || ($stCall !== 'waiting' && !empty($c->admin_id));
                })->count();
                $callStats->missed_or_waiting = $recentCalls->filter(function ($c) {
                    $stCall = strtolower((string) $c->status);
                    return $stCall === 'waiting' || ($stCall === 'ended' && empty($c->admin_id));
                })->count();

                $twoHoursAgo = $nowJkt->copy()->subHours(2);
                $callStats->waiting_now = $recentCalls->filter(function ($c) use ($twoHoursAgo) {
                    return strtolower((string) $c->status) === 'waiting'
                        && empty($c->admin_id)
                        && $c->created_at
                        && Carbon::parse($c->created_at)->timezone('Asia/Jakarta')->gte($twoHoursAgo);
                })->count();

                $callStats->top_fakultas = $recentCalls->pluck('fakultas')
                    ->map(fn ($f) => trim((string) $f))
                    ->filter()
                    ->countBy()
                    ->sortDesc()
                    ->keys()
                    ->first() ?: null;
            }

            // Statistik Views, Likes & Dislikes memakai covering index + cache 30s
            $interactionSummary = LogMahasiswa::getFaqInteractionSummary();
            $totalViewsCount    = 0;
            $totalLikesCount    = 0;
            $totalDislikesCount = 0;

            foreach ($interactionSummary as $st) {
                $totalViewsCount    += $st['views'];
                $totalLikesCount    += $st['likes'];
                $totalDislikesCount += $st['dislikes'];
            }

            $feedbackTotal = $totalLikesCount + $totalDislikesCount;
            $helpfulRate = $feedbackTotal > 0
                ? (int) round(($totalLikesCount / $feedbackTotal) * 100)
                : null;

            $publishedFaqs = DB::table('tfaqs as f')
                ->whereExists(function ($sub) {
                    $sub->select(DB::raw(1))
                        ->from('tfaqsversion as fv')
                        ->whereColumn('fv.tFaqs_id', 'f.id')
                        ->whereRaw("LOWER(COALESCE(fv.status, '')) = 'terbit'");
                })
                ->select('f.id', 'f.pertanyaan')
                ->orderBy('f.id')
                ->get();

            // shortcut: client-side sort & pagination over all published FAQs; move to AJAX endpoint if FAQ count grows past ~1,000
            $faqInteractionRows = [];
            foreach ($publishedFaqs as $pf) {
                $fid = (string) $pf->id;
                $st = $interactionSummary[$fid] ?? null;
                $faqInteractionRows[] = [
                    'id'         => $fid,
                    'pertanyaan' => (string) $pf->pertanyaan,
                    'views'      => (int) ($st['views'] ?? 0),
                    'likes'      => (int) ($st['likes'] ?? 0),
                    'dislikes'   => (int) ($st['dislikes'] ?? 0),
                ];
            }
        } catch (Throwable $e) {
            Log::warning('Gagal memuat statistik dashboard Super Admin: ' . $e->getMessage());
            $totalFaq = 0;
            $totalFaqNonDraft = 0;
            $faqThisMonth = 0;
            $faqTerbitThisMonth = 0;
            $terbitCount = 0;
            $disetujuiCount = 0;
            $menungguCount = 0;
            $ditolakCount = 0;
            $draftCount = 0;
            $overdueWaitingCount = 0;
            $unitWaitingCount = 0;
            $unitOverdueCount = 0;
            $admikWaitingCount = 0;
            $admikOverdueCount = 0;
            $staleFaqCount = 0;
            $freshFaqCount = 0;
            $oldestStaleDays = 0;
            $activeUnitsCount = 0;
            $unitBottlenecks = collect();
            $totalActiveUsers = 0;
            $deCount = 0;
            $valCount = 0;
            $admCount = 0;
            $totalRolesCount = 3;
            $weeklySearches = 0;
            $prevWeeklySearches = 0;
            $weeklyDeltaPct = null;
            $zeroResultKeywords = collect();
            $zeroResultTotal = 0;
            $zeroResultCardTotal = 0;
            $zeroResultBySegment = [];
            $gapUnitOptions = ['all' => 'Semua Fakultas & Tamu'];
            $selectedGapUnit = 'all';
            $realViewSearchCount = 0;
            $searchSuccessRate = null;
            $helpfulRate = null;
            $initialExplorer = [
                'metric'        => 'topik',
                'period'        => '30d',
                'dir'           => 'desc',
                'default_view'  => 'list',
                'subtitle'      => 'Topik & kata kunci paling sering dicari mahasiswa',
                'period_label'  => '30 Hari Terakhir',
                'has_data'      => false,
                'empty_title'   => 'Belum ada topik pencarian tercatat',
                'empty_desc'    => 'Data topik akan tampil otomatis setelah mahasiswa melakukan pencarian atau membuka FAQ.',
                'items'         => [],
                'chart'         => ['type' => 'bar', 'stacked' => false, 'labels' => [], 'full_labels' => [], 'datasets' => []],
                'summary_left'  => 'Paling ramai: —',
                'summary_right' => 'Total: 0 interaksi',
            ];
            $callStats = (object) [
                'weekly_total'      => 0,
                'answered'          => 0,
                'missed_or_waiting' => 0,
                'waiting_now'       => 0,
                'top_fakultas'      => null,
                'target_units'      => [],
            ];
            $totalViewsCount = 0;
            $totalLikesCount = 0;
            $totalDislikesCount = 0;
            $faqInteractionRows = [];
        }

        $dashboardView = auth()->user()?->isValidatorAdmik()
            ? 'validator.dashboard'
            : 'superadmin.dashboard';

        return view($dashboardView, compact(
            'nowJkt',
            'totalFaq',
            'totalFaqNonDraft',
            'faqThisMonth',
            'faqTerbitThisMonth',
            'terbitCount',
            'disetujuiCount',
            'menungguCount',
            'ditolakCount',
            'draftCount',
            'overdueWaitingCount',
            'unitWaitingCount',
            'unitOverdueCount',
            'admikWaitingCount',
            'admikOverdueCount',
            'staleFaqCount',
            'freshFaqCount',
            'oldestStaleDays',
            'activeUnitsCount',
            'unitBottlenecks',
            'totalActiveUsers',
            'deCount',
            'valCount',
            'admCount',
            'totalRolesCount',
            'weeklySearches',
            'prevWeeklySearches',
            'weeklyDeltaPct',
            'initialExplorer',
            'zeroResultKeywords',
            'zeroResultTotal',
            'zeroResultCardTotal',
            'zeroResultBySegment',
            'gapUnitOptions',
            'selectedGapUnit',
            'realViewSearchCount',
            'searchSuccessRate',
            'helpfulRate',
            'callStats',
            'totalViewsCount',
            'totalLikesCount',
            'totalDislikesCount',
            'faqInteractionRows'
        ));
    }

    /**
     * Endpoint JSON untuk Eksplorasi Analitik Kustom di Dashboard Super Admin.
     */
    public function dashboardExplorer(Request $request)
    {
        $validated = $request->validate([
            'metric'     => ['nullable', 'string', 'in:topik,fakultas_akses,unit_ditanya,unit_faq,tren'],
            'period'     => ['nullable', 'string', 'in:7d,30d,180d,all,custom'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date'   => ['nullable', 'date_format:Y-m-d'],
            'dir'        => ['nullable', 'string', 'in:desc,asc'],
        ]);

        $payload = $this->buildExplorerPayload(
            $validated['metric'] ?? 'topik',
            $validated['period'] ?? '30d',
            $validated['start_date'] ?? null,
            $validated['end_date'] ?? null,
            $validated['dir'] ?? 'desc',
            Carbon::now('Asia/Jakarta')
        );

        return response()->json([
            'status' => 'ok',
            'data'   => $payload,
        ]);
    }

    /**
     * Bangun data analitik kustom berdasarkan kombinasi pertanyaan, rentang waktu, dan urutan.
     */
    private function buildExplorerPayload(
        string $metric,
        string $period,
        ?string $startDate,
        ?string $endDate,
        string $dir,
        Carbon $nowJkt,
        ?\Illuminate\Support\Collection $preloadedDirs = null
    ): array {
        $from = null;
        $to = null;
        $periodLabel = '30 Hari Terakhir';

        if ($period === '7d') {
            $from = $nowJkt->copy()->subDays(6)->startOfDay();
            $to = $nowJkt->copy()->endOfDay();
            $periodLabel = '7 Hari Terakhir';
        } elseif ($period === '180d') {
            $from = $nowJkt->copy()->subDays(179)->startOfDay();
            $to = $nowJkt->copy()->endOfDay();
            $periodLabel = '6 Bulan Terakhir';
        } elseif ($period === 'all') {
            $periodLabel = 'Semua Waktu';
        } elseif ($period === 'custom' && $startDate && $endDate) {
            try {
                $from = Carbon::createFromFormat('Y-m-d', $startDate, 'Asia/Jakarta')->startOfDay();
                $to = Carbon::createFromFormat('Y-m-d', $endDate, 'Asia/Jakarta')->endOfDay();
                if ($from->gt($to)) {
                    [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
                }
                $periodLabel = $from->translatedFormat('d M Y') . ' – ' . $to->translatedFormat('d M Y');
            } catch (Throwable $e) {
                $from = $nowJkt->copy()->subDays(29)->startOfDay();
                $to = $nowJkt->copy()->endOfDay();
                $period = '30d';
                $periodLabel = '30 Hari Terakhir';
            }
        } else {
            $from = $nowJkt->copy()->subDays(29)->startOfDay();
            $to = $nowJkt->copy()->endOfDay();
            $period = '30d';
        }

        $shortFacultyMap = [
            '11' => 'Farmasi',
            '12' => 'Hukum',
            '13' => 'FBE',
            '14' => 'Politeknik',
            '15' => 'Psikologi',
            '16' => 'Teknik',
            '17' => 'Teknobiologi',
            '18' => 'FIK',
            '19' => 'Kedokteran',
        ];
        $ignoredLogTokens = ['buka-faq', 'buka-faq-guest', 'feedback-membantu', 'feedback-belum'];
        $applyTimeRange = static function ($qb, string $col) use ($from, $to) {
            if ($from && $to) {
                $qb->whereBetween($col, [$from, $to]);
            }
            return $qb;
        };

        $subtitles = [
            'topik'          => 'Topik & kata kunci yang paling banyak dicari atau dibuka mahasiswa',
            'fakultas_akses' => 'Fakultas yang mahasiswanya paling aktif memakai KMS',
            'unit_ditanya'   => 'Unit / Fakultas yang FAQ-nya paling ramai ditanyakan & dilihat',
            'unit_faq'       => 'Perbandingan jumlah koleksi & status FAQ per Unit / Fakultas',
            'tren'           => 'Pergerakan jumlah pencarian terjawab vs buntu dari waktu ke waktu',
        ];

        $items = [];
        $chart = ['type' => 'bar', 'stacked' => false, 'labels' => [], 'full_labels' => [], 'datasets' => []];
        $hasData = false;
        $emptyTitle = 'Belum ada data pada periode ini';
        $emptyDesc = 'Coba ubah rentang tanggal atau pilih jenis pertanyaan lain.';
        $summaryLeft = 'Periode: ' . $periodLabel;
        $summaryRight = '';

        try {
            if ($metric === 'topik') {
                $genericTagLowers = ['umum', 'akademik', 'teknik', 'politeknik ubaya'];
                $resolveFaqTopic = static function ($faq) use ($genericTagLowers): string {
                    if (!$faq) {
                        return '';
                    }
                    $fallback = '';
                    foreach ($faq->tags ?? [] as $t) {
                        $tName = trim((string) ($t->nama ?? ''));
                        if ($tName === '') {
                            continue;
                        }
                        if ($fallback === '') {
                            $fallback = $tName;
                        }
                        $tLower = mb_strtolower($tName);
                        if (!str_starts_with($tLower, 'fakultas ') && !in_array($tLower, $genericTagLowers, true)) {
                            return $tName;
                        }
                    }
                    return $fallback !== '' ? $fallback : \Illuminate\Support\Str::limit((string) $faq->pertanyaan, 38);
                };

                if (Schema::hasTable('tlogmahasiswa')) {
                    $q = DB::table('tlogmahasiswa')
                        ->leftJoin('tsession', 'tlogmahasiswa.tSession_id', '=', 'tsession.id')
                        ->where(function ($sub) {
                            $sub->whereIn('tlogmahasiswa.jenis_interaksi', ['view', 'zero_result'])
                                ->orWhere(fn ($zq) => $zq->whereNull('tlogmahasiswa.tFaqs_id')->where('tlogmahasiswa.hasil', 0));
                        });
                    $applyTimeRange($q, 'tlogmahasiswa.waktu_pencarian');

                    // Agregasi langsung di SQL tanpa batas 3.000 baris agar 6 Bulan / Semua Waktu tetap akurat
                    $aggTopicRows = $q
                        ->selectRaw('tlogmahasiswa.jenis_interaksi, tlogmahasiswa.hasil, tlogmahasiswa.tFaqs_id, tsession.kode_fakultas')
                        ->selectRaw("LOWER(TRIM(SUBSTR(COALESCE(tlogmahasiswa.keyword, ''), 1, 120))) as kw_lower")
                        ->selectRaw("MIN(TRIM(SUBSTR(COALESCE(tlogmahasiswa.keyword, ''), 1, 120))) as kw_sample")
                        ->selectRaw('COUNT(*) as cnt')
                        ->groupBy('tlogmahasiswa.jenis_interaksi', 'tlogmahasiswa.hasil', 'tlogmahasiswa.tFaqs_id', 'tsession.kode_fakultas', 'kw_lower')
                        ->get();

                    $neededFaqIds = [];
                    foreach ($aggTopicRows as $r) {
                        $cleanKw = trim((string) preg_replace('/\s+/', ' ', (string) ($r->kw_sample ?? '')));
                        $kwLower = mb_strtolower($cleanKw);
                        $isTyped = mb_strlen($cleanKw) >= 2 && !in_array($kwLower, $ignoredLogTokens, true);
                        if (!$isTyped && !empty($r->tFaqs_id)) {
                            $neededFaqIds[] = (string) $r->tFaqs_id;
                        }
                    }
                    $neededFaqIds = array_values(array_unique($neededFaqIds));
                    $faqById = !empty($neededFaqIds)
                        ? Faq::with('tags')->whereIn('id', $neededFaqIds)->get()->keyBy('id')
                        : collect();

                    $groups = [];
                    $totalMatched = 0;

                    foreach ($aggTopicRows as $r) {
                        $jenis = strtolower((string) ($r->jenis_interaksi ?? ''));
                        $isZero = ($jenis === 'zero_result') || (empty($r->tFaqs_id) && (int) ($r->hasil ?? 1) === 0);
                        $cleanKw = trim((string) preg_replace('/\s+/', ' ', (string) ($r->kw_sample ?? '')));
                        $kwLower = mb_strtolower($cleanKw);
                        $isTyped = mb_strlen($cleanKw) >= 2 && !in_array($kwLower, $ignoredLogTokens, true);

                        $topicLabel = '';
                        if ($isTyped) {
                            $topicLabel = $cleanKw;
                        } elseif (!$isZero && !empty($r->tFaqs_id) && $faqById->has($r->tFaqs_id)) {
                            $topicLabel = $resolveFaqTopic($faqById->get($r->tFaqs_id));
                        }

                        $key = mb_strtolower(trim($topicLabel));
                        if ($key === '' || mb_strlen($key) < 2) {
                            continue;
                        }

                        $cnt = (int) $r->cnt;
                        $totalMatched += $cnt;
                        $kodeRaw = trim((string) ($r->kode_fakultas ?? ''));
                        $segShort = ($kodeRaw === '' || strtoupper($kodeRaw) === 'GUEST')
                            ? 'Tamu / Umum'
                            : ($shortFacultyMap[substr($kodeRaw, 0, 2)] ?? ('Fak. ' . substr($kodeRaw, 0, 2)));

                        if (!isset($groups[$key])) {
                            $groups[$key] = ['label' => $topicLabel, 'count' => 0, 'segments' => []];
                        }
                        $groups[$key]['count'] += $cnt;
                        $groups[$key]['segments'][$segShort] = ($groups[$key]['segments'][$segShort] ?? 0) + $cnt;
                    }

                    if (!empty($groups)) {
                        $hasData = true;
                        uasort($groups, fn ($a, $b) => $dir === 'asc'
                            ? ($a['count'] <=> $b['count'])
                            : ($b['count'] <=> $a['count']));
                        $slices = array_slice(array_values($groups), 0, 6);
                        $maxVal = max(1, ...array_map(fn ($x) => (int) $x['count'], $slices));

                        foreach ($slices as $sl) {
                            $segs = $sl['segments'];
                            arsort($segs);
                            $topSeg = (string) (array_key_first($segs) ?? 'Umum');
                            $val = (int) $sl['count'];
                            $items[] = [
                                'label'       => $sl['label'],
                                'short_label' => \Illuminate\Support\Str::limit($sl['label'], 18),
                                'value'       => $val,
                                'value_fmt'   => number_format($val, 0, ',', '.'),
                                'unit_suffix' => 'kali',
                                'badge'       => $topSeg,
                                'bar_pct'     => max(8, (int) round(($val / $maxVal) * 100)),
                                'href'        => route('superadmin.daftarFAQ', ['search' => $sl['label']]),
                            ];
                        }

                        $chart = [
                            'type'        => 'bar',
                            'stacked'     => false,
                            'labels'      => array_column($items, 'short_label'),
                            'full_labels' => array_column($items, 'label'),
                            'datasets'    => [[
                                'label'           => 'Frekuensi',
                                'data'            => array_column($items, 'value'),
                                'backgroundColor' => '#85172C',
                            ]],
                        ];

                        $topPreview = implode(' · ', array_slice(array_column($items, 'label'), 0, 3));
                        $summaryLeft = ($dir === 'asc' ? 'Paling jarang: ' : 'Paling ramai: ') . $topPreview;
                        $summaryRight = 'Total: ' . number_format($totalMatched, 0, ',', '.') . ' interaksi';
                    }
                }
                $emptyTitle = 'Belum ada topik pencarian pada periode ini';
                $emptyDesc = 'Data topik akan tampil otomatis setelah mahasiswa mencari atau membuka FAQ pada rentang waktu yang dipilih.';
            } elseif ($metric === 'fakultas_akses') {
                $facMap = [];
                foreach (PortalController::FAKULTAS_MAP as $code => $fullName) {
                    $facMap[(string) $code] = [
                        'code'        => (string) $code,
                        'full_label'  => $fullName,
                        'short_label' => $shortFacultyMap[(string) $code] ?? ('Fak. ' . $code),
                        'answered'    => 0,
                        'unanswered'  => 0,
                        'sessions'    => 0,
                    ];
                }
                $facMap['GUEST'] = [
                    'code'        => 'GUEST',
                    'full_label'  => 'Tamu / Pengunjung Umum',
                    'short_label' => 'Tamu / Umum',
                    'answered'    => 0,
                    'unanswered'  => 0,
                    'sessions'    => 0,
                ];

                if (Schema::hasTable('tlogmahasiswa')) {
                    $q = DB::table('tlogmahasiswa')
                        ->leftJoin('tsession', 'tlogmahasiswa.tSession_id', '=', 'tsession.id')
                        ->where(function ($sub) {
                            $sub->whereIn('tlogmahasiswa.jenis_interaksi', ['view', 'zero_result'])
                                ->orWhere(fn ($zq) => $zq->whereNull('tlogmahasiswa.tFaqs_id')->where('tlogmahasiswa.hasil', 0));
                        });
                    $applyTimeRange($q, 'tlogmahasiswa.waktu_pencarian');

                    // 1 query SQL gabungan menggantikan 2 query JOIN identik
                    $facRows = $q
                        ->selectRaw("CASE WHEN tsession.kode_fakultas IS NULL OR TRIM(tsession.kode_fakultas) = '' OR UPPER(TRIM(tsession.kode_fakultas)) = 'GUEST' THEN 'GUEST' ELSE SUBSTR(TRIM(tsession.kode_fakultas), 1, 2) END as fac_code")
                        ->selectRaw("SUM(CASE WHEN LOWER(COALESCE(tlogmahasiswa.jenis_interaksi, '')) = 'zero_result' OR (COALESCE(tlogmahasiswa.jenis_interaksi, '') = '' AND COALESCE(tlogmahasiswa.hasil, 1) = 0) THEN 1 ELSE 0 END) as unanswered_cnt")
                        ->selectRaw("SUM(CASE WHEN LOWER(COALESCE(tlogmahasiswa.jenis_interaksi, '')) = 'zero_result' OR (COALESCE(tlogmahasiswa.jenis_interaksi, '') = '' AND COALESCE(tlogmahasiswa.hasil, 1) = 0) THEN 0 ELSE 1 END) as answered_cnt")
                        ->selectRaw('COUNT(DISTINCT tlogmahasiswa.tSession_id) as sess_cnt')
                        ->groupBy('fac_code')
                        ->get();

                    foreach ($facRows as $fr) {
                        $key = (string) $fr->fac_code;
                        if (!isset($facMap[$key])) {
                            $facMap[$key] = [
                                'code'        => $key,
                                'full_label'  => PortalController::resolveNamaFakultas($key),
                                'short_label' => $shortFacultyMap[$key] ?? ('Fak. ' . $key),
                                'answered'    => 0,
                                'unanswered'  => 0,
                                'sessions'    => 0,
                            ];
                        }
                        $facMap[$key]['answered']   += (int) $fr->answered_cnt;
                        $facMap[$key]['unanswered'] += (int) $fr->unanswered_cnt;
                        $facMap[$key]['sessions']   += (int) $fr->sess_cnt;
                    }
                }

                $rowsList = collect($facMap)->map(function ($f) {
                    $f['total'] = $f['answered'] + $f['unanswered'];
                    $f['rate'] = $f['total'] > 0 ? (int) round(($f['answered'] / $f['total']) * 100) : null;
                    return $f;
                });

                $totalAllInteractions = (int) $rowsList->sum('total');
                $activeRows = $rowsList->filter(fn ($f) => $f['total'] > 0);
                if ($dir === 'desc') {
                    $selected = ($activeRows->isNotEmpty() ? $activeRows : $rowsList)
                        ->sortByDesc('total')
                        ->take(6)
                        ->values();
                } else {
                    $selected = $rowsList
                        ->reject(fn ($f) => $f['code'] === 'GUEST' && $f['total'] === 0)
                        ->sortBy('total')
                        ->take(6)
                        ->values();
                }

                $hasData = $totalAllInteractions > 0 || $dir === 'asc';
                if ($hasData) {
                    $maxVal = max(1, (int) $selected->max('total'));
                    foreach ($selected as $f) {
                        $val = (int) $f['total'];
                        $badgeTxt = $val > 0
                            ? ($f['sessions'] . ' sesi · ' . $f['rate'] . '% terjawab')
                            : 'Belum ada akses';
                        $items[] = [
                            'label'       => $f['full_label'],
                            'short_label' => $f['short_label'],
                            'value'       => $val,
                            'value_fmt'   => number_format($val, 0, ',', '.'),
                            'unit_suffix' => 'interaksi',
                            'badge'       => $badgeTxt,
                            'bar_pct'     => $val > 0 ? max(8, (int) round(($val / $maxVal) * 100)) : 0,
                            'href'        => null,
                            '_ans'        => $f['answered'],
                            '_unans'      => $f['unanswered'],
                        ];
                    }

                    $chart = [
                        'type'        => 'bar',
                        'stacked'     => true,
                        'labels'      => array_column($items, 'short_label'),
                        'full_labels' => array_column($items, 'label'),
                        'datasets'    => [
                            [
                                'label'           => 'Terjawab',
                                'data'            => array_column($items, '_ans'),
                                'backgroundColor' => '#059669',
                            ],
                            [
                                'label'           => 'Belum terjawab',
                                'data'            => array_column($items, '_unans'),
                                'backgroundColor' => '#DC2626',
                            ],
                        ],
                    ];
                    $items = array_map(fn ($it) => array_diff_key($it, ['_ans' => 1, '_unans' => 1]), $items);

                    $summaryLeft = ($dir === 'asc' ? 'Fakultas paling sepi' : 'Fakultas teraktif') . ' · ' . $periodLabel;
                    $summaryRight = 'Total: ' . number_format($totalAllInteractions, 0, ',', '.') . ' interaksi';
                }
                $emptyTitle = 'Belum ada akses mahasiswa pada periode ini';
                $emptyDesc = 'Statistik pemakaian per fakultas akan muncul setelah mahasiswa masuk melalui Portal Mahasiswa.';
            } elseif ($metric === 'unit_ditanya') {
                $dirs = $preloadedDirs ?? Direktorat::orderByDesc('is_pusat')->orderBy('nama')->get();
                $unitMap = [];
                foreach ($dirs as $d) {
                    if (!($d->is_active ?? true)) {
                        continue;
                    }
                    $unitMap[(int) $d->id] = [
                        'id'       => (int) $d->id,
                        'nama'     => $d->nama,
                        'views'    => 0,
                        'likes'    => 0,
                        'dislikes' => 0,
                    ];
                }

                if (Schema::hasTable('tlogmahasiswa') && Schema::hasTable('tfaqs')) {
                    $q = DB::table('tlogmahasiswa')
                        ->join('tfaqs', 'tfaqs.id', '=', 'tlogmahasiswa.tFaqs_id')
                        ->whereNotNull('tlogmahasiswa.tFaqs_id');
                    $applyTimeRange($q, 'tlogmahasiswa.waktu_pencarian');

                    $uRows = $q->select(
                        'tfaqs.tDirektorat_id as dir_id',
                        'tlogmahasiswa.jenis_interaksi',
                        'tlogmahasiswa.hasil',
                        DB::raw('COUNT(*) as total')
                    )
                        ->groupBy('tfaqs.tDirektorat_id', 'tlogmahasiswa.jenis_interaksi', 'tlogmahasiswa.hasil')
                        ->get();

                    $pusatId = (int) ($dirs->firstWhere('is_pusat', true)?->id ?? 1);
                    foreach ($uRows as $ur) {
                        $did = (int) ($ur->dir_id ?: $pusatId);
                        if (!isset($unitMap[$did])) {
                            $unitMap[$did] = [
                                'id'       => $did,
                                'nama'     => $dirs->firstWhere('id', $did)?->nama ?? 'Direktorat Akademik',
                                'views'    => 0,
                                'likes'    => 0,
                                'dislikes' => 0,
                            ];
                        }
                        $type = strtolower((string) ($ur->jenis_interaksi ?? ''));
                        $cnt = (int) $ur->total;
                        if ($type === 'like') {
                            $unitMap[$did]['likes'] += $cnt;
                        } elseif ($type === 'dislike' || ($type === '' && (int) $ur->hasil === 0)) {
                            $unitMap[$did]['dislikes'] += $cnt;
                        } else {
                            $unitMap[$did]['views'] += $cnt;
                        }
                    }
                }

                $allUnitViews = (int) collect($unitMap)->sum('views');
                $sortedUnits = collect($unitMap)->sort(function ($a, $b) use ($dir) {
                    return $dir === 'asc'
                        ? ($a['views'] <=> $b['views'])
                        : ($b['views'] <=> $a['views']);
                });

                if ($dir === 'desc') {
                    $withViews = $sortedUnits->filter(fn ($u) => $u['views'] > 0);
                    $selected = ($withViews->isNotEmpty() ? $withViews : $sortedUnits)->take(6)->values();
                } else {
                    $selected = $sortedUnits->take(6)->values();
                }

                $hasData = $allUnitViews > 0 || ($dir === 'asc' && $selected->isNotEmpty());
                if ($hasData) {
                    $maxVal = max(1, (int) $selected->max('views'));
                    foreach ($selected as $u) {
                        $val = (int) $u['views'];
                        $shortName = str_ireplace(['Fakultas ', 'Direktorat '], ['Fak. ', 'Dir. '], (string) $u['nama']);
                        $items[] = [
                            'label'       => $u['nama'],
                            'short_label' => \Illuminate\Support\Str::limit($shortName, 16),
                            'value'       => $val,
                            'value_fmt'   => number_format($val, 0, ',', '.'),
                            'unit_suffix' => 'dilihat',
                            'badge'       => $u['likes'] . ' suka · ' . $u['dislikes'] . ' tidak',
                            'bar_pct'     => $val > 0 ? max(8, (int) round(($val / $maxVal) * 100)) : 0,
                            'href'        => route('superadmin.daftarFAQ', ['unit_id' => $u['id']]),
                            '_likes'      => $u['likes'],
                            '_dislikes'   => $u['dislikes'],
                        ];
                    }

                    $chart = [
                        'type'        => 'bar',
                        'stacked'     => false,
                        'labels'      => array_column($items, 'short_label'),
                        'full_labels' => array_column($items, 'label'),
                        'datasets'    => [
                            [
                                'label'           => 'Dilihat (Views)',
                                'data'            => array_column($items, 'value'),
                                'backgroundColor' => '#85172C',
                            ],
                            [
                                'label'           => 'Membantu (Like)',
                                'data'            => array_column($items, '_likes'),
                                'backgroundColor' => '#059669',
                            ],
                            [
                                'label'           => 'Belum membantu',
                                'data'            => array_column($items, '_dislikes'),
                                'backgroundColor' => '#DC2626',
                            ],
                        ],
                    ];
                    $items = array_map(fn ($it) => array_diff_key($it, ['_likes' => 1, '_dislikes' => 1]), $items);

                    $summaryLeft = ($dir === 'asc' ? 'Unit paling jarang ditanyakan' : 'Unit paling ramai ditanyakan') . ' · ' . $periodLabel;
                    $summaryRight = 'Total: ' . number_format($allUnitViews, 0, ',', '.') . ' dilihat';
                }
                $emptyTitle = 'Belum ada pertanyaan unit yang dibuka pada periode ini';
                $emptyDesc = 'Metrik unit paling ramai ditanyakan akan terisi otomatis saat mahasiswa membuka jawaban FAQ.';
            } elseif ($metric === 'unit_faq') {
                $dirs = $preloadedDirs ?? Direktorat::orderByDesc('is_pusat')->orderBy('nama')->get();
                $pusatId = (int) ($dirs->firstWhere('is_pusat', true)?->id ?? 1);
                $dirNamesById = $dirs->pluck('nama', 'id');

                $unitMap = [];
                foreach ($dirs as $d) {
                    if (!($d->is_active ?? true)) {
                        continue;
                    }
                    $unitMap[(int) $d->id] = [
                        'id'      => (int) $d->id,
                        'nama'    => $d->nama,
                        'terbit'  => 0,
                        'antrean' => 0,
                        'revisi'  => 0,
                        'total'   => 0,
                    ];
                }

                // Agregasi status FAQ per unit langsung di SQL memakai idx_tfaqsversion_latest_status
                $uFaqQ = DB::table('tfaqs as f')
                    ->leftJoin('tfaqsversion as fv', function ($j) {
                        $j->on('fv.tFaqs_id', '=', 'f.id')->where('fv.is_latest', 1);
                    });
                if ($from && $to) {
                    $uFaqQ->whereBetween(DB::raw('COALESCE(fv.updated_at, f.updated_at, f.created_at)'), [$from->toDateTimeString(), $to->toDateTimeString()]);
                }
                $uFaqRows = $uFaqQ
                    ->selectRaw('COALESCE(f.tDirektorat_id, ?) as dir_id', [$pusatId])
                    ->selectRaw("LOWER(COALESCE(fv.status, 'draf')) as status_norm")
                    ->selectRaw('COUNT(*) as cnt')
                    ->groupBy('dir_id', 'status_norm')
                    ->get();

                foreach ($uFaqRows as $row) {
                    $did = (int) ($row->dir_id ?: $pusatId);
                    if (!isset($unitMap[$did])) {
                        $unitMap[$did] = [
                            'id'      => $did,
                            'nama'    => $dirNamesById[$did] ?? 'Direktorat Akademik',
                            'terbit'  => 0,
                            'antrean' => 0,
                            'revisi'  => 0,
                            'total'   => 0,
                        ];
                    }

                    $st  = (string) $row->status_norm;
                    $cnt = (int) $row->cnt;
                    $unitMap[$did]['total'] += $cnt;
                    if ($st === 'terbit') {
                        $unitMap[$did]['terbit'] += $cnt;
                    } elseif ($st === 'diterima' || FaqVersion::isWaitingValidation($st)) {
                        $unitMap[$did]['antrean'] += $cnt;
                    } else {
                        $unitMap[$did]['revisi'] += $cnt;
                    }
                }

                $totalFaqScope = (int) collect($unitMap)->sum('total');
                $sortedUnits = collect($unitMap)->sort(function ($a, $b) use ($dir) {
                    if ($a['total'] !== $b['total']) {
                        return $dir === 'asc'
                            ? ($a['total'] <=> $b['total'])
                            : ($b['total'] <=> $a['total']);
                    }
                    return $dir === 'asc'
                        ? ($a['terbit'] <=> $b['terbit'])
                        : ($b['terbit'] <=> $a['terbit']);
                });

                $selected = $sortedUnits->take(6)->values();
                $hasData = $selected->isNotEmpty() && ($totalFaqScope > 0 || $dir === 'asc');
                if ($hasData) {
                    $maxVal = max(1, (int) $selected->max('total'));
                    foreach ($selected as $u) {
                        $val = (int) $u['total'];
                        $shortName = str_ireplace(['Fakultas ', 'Direktorat '], ['Fak. ', 'Dir. '], (string) $u['nama']);
                        $items[] = [
                            'label'       => $u['nama'],
                            'short_label' => \Illuminate\Support\Str::limit($shortName, 16),
                            'value'       => $val,
                            'value_fmt'   => number_format($val, 0, ',', '.'),
                            'unit_suffix' => 'FAQ',
                            'badge'       => $u['terbit'] . ' terbit · ' . $u['antrean'] . ' antrean',
                            'bar_pct'     => $val > 0 ? max(8, (int) round(($val / $maxVal) * 100)) : 0,
                            'href'        => route('superadmin.daftarFAQ', ['unit_id' => $u['id']]),
                            '_terbit'     => $u['terbit'],
                            '_antrean'    => $u['antrean'],
                            '_revisi'     => $u['revisi'],
                        ];
                    }

                    $chart = [
                        'type'        => 'bar',
                        'stacked'     => true,
                        'labels'      => array_column($items, 'short_label'),
                        'full_labels' => array_column($items, 'label'),
                        'datasets'    => [
                            [
                                'label'           => 'Terbit',
                                'data'            => array_column($items, '_terbit'),
                                'backgroundColor' => '#236B64',
                            ],
                            [
                                'label'           => 'Antrean / Siap Terbit',
                                'data'            => array_column($items, '_antrean'),
                                'backgroundColor' => '#2563EB',
                            ],
                            [
                                'label'           => 'Ditolak / Draf',
                                'data'            => array_column($items, '_revisi'),
                                'backgroundColor' => '#DC2626',
                            ],
                        ],
                    ];
                    $items = array_map(fn ($it) => array_diff_key($it, ['_terbit' => 1, '_antrean' => 1, '_revisi' => 1]), $items);

                    $summaryLeft = ($dir === 'asc' ? 'Unit FAQ paling sedikit' : 'Unit FAQ terbanyak') . ' · ' . $periodLabel;
                    $summaryRight = 'Total: ' . number_format($totalFaqScope, 0, ',', '.') . ' FAQ';
                }
                $emptyTitle = 'Belum ada pembaruan FAQ pada periode ini';
                $emptyDesc = 'Coba pilih rentang Semua Waktu untuk melihat seluruh koleksi FAQ milik setiap unit.';
            } elseif ($metric === 'tren') {
                $rangeStart = $from ? $from->copy() : $nowJkt->copy()->subDays(29)->startOfDay();
                $rangeEnd = $to ? $to->copy() : $nowJkt->copy()->endOfDay();

                if ($period === 'all' && Schema::hasTable('tlogmahasiswa')) {
                    $minDateRaw = DB::table('tlogmahasiswa')->min('waktu_pencarian');
                    if ($minDateRaw) {
                        $rangeStart = Carbon::parse($minDateRaw)->timezone('Asia/Jakarta')->startOfDay();
                    }
                }

                $spanDays = max(1, (int) $rangeStart->diffInDays($rangeEnd) + 1);
                $granularity = $spanDays <= 35 ? 'day' : ($spanDays <= 120 ? 'week' : 'month');

                $buckets = [];
                $cursor = $rangeStart->copy();
                if ($granularity === 'day') {
                    while ($cursor->lte($rangeEnd)) {
                        $k = $cursor->toDateString();
                        $buckets[$k] = [
                            'label'      => $cursor->translatedFormat('d M'),
                            'full_label' => $cursor->translatedFormat('d M Y'),
                            'answered'   => 0,
                            'unanswered' => 0,
                        ];
                        $cursor->addDay();
                    }
                } elseif ($granularity === 'week') {
                    $cursor->startOfWeek();
                    while ($cursor->lte($rangeEnd)) {
                        $k = $cursor->format('o-W');
                        $buckets[$k] = [
                            'label'      => 'Mg ' . $cursor->translatedFormat('d M'),
                            'full_label' => 'Minggu ' . $cursor->translatedFormat('d M Y'),
                            'answered'   => 0,
                            'unanswered' => 0,
                        ];
                        $cursor->addWeek();
                    }
                } else {
                    $cursor->startOfMonth();
                    while ($cursor->lte($rangeEnd)) {
                        $k = $cursor->format('Y-m');
                        $buckets[$k] = [
                            'label'      => $cursor->translatedFormat('M Y'),
                            'full_label' => $cursor->translatedFormat('F Y'),
                            'answered'   => 0,
                            'unanswered' => 0,
                        ];
                        $cursor->addMonth();
                    }
                }

                $totalPeriodAll = 0;
                if (Schema::hasTable('tlogmahasiswa')) {
                    $dailyRows = DB::table('tlogmahasiswa')
                        ->whereBetween('waktu_pencarian', [$rangeStart, $rangeEnd])
                        ->where(function ($sub) {
                            $sub->whereIn('jenis_interaksi', ['view', 'zero_result'])
                                ->orWhere(fn ($zq) => $zq->whereNull('tFaqs_id')->where('hasil', 0));
                        })
                        ->selectRaw('DATE(waktu_pencarian) as d, jenis_interaksi, hasil, COUNT(*) as total')
                        ->groupBy('d', 'jenis_interaksi', 'hasil')
                        ->get();

                    foreach ($dailyRows as $dr) {
                        $dt = Carbon::parse($dr->d, 'Asia/Jakarta');
                        $bKey = match ($granularity) {
                            'day'   => $dt->toDateString(),
                            'week'  => $dt->format('o-W'),
                            default => $dt->format('Y-m'),
                        };
                        if (!isset($buckets[$bKey])) {
                            continue;
                        }
                        $cnt = (int) $dr->total;
                        $totalPeriodAll += $cnt;
                        $jenis = strtolower((string) ($dr->jenis_interaksi ?? ''));
                        $isZero = ($jenis === 'zero_result') || ($jenis === '' && (int) ($dr->hasil ?? 1) === 0);
                        if ($isZero) {
                            $buckets[$bKey]['unanswered'] += $cnt;
                        } else {
                            $buckets[$bKey]['answered'] += $cnt;
                        }
                    }
                }

                $hasData = true;
                $bucketList = array_values($buckets);
                $totals = array_map(fn ($b) => $b['answered'] + $b['unanswered'], $bucketList);

                $chart = [
                    'type'        => 'line',
                    'stacked'     => false,
                    'labels'      => array_column($bucketList, 'label'),
                    'full_labels' => array_column($bucketList, 'full_label'),
                    'datasets'    => [
                        [
                            'label'           => 'Total Pencarian',
                            'data'            => $totals,
                            'backgroundColor' => 'rgba(133, 23, 44, 0.14)',
                            'borderColor'     => '#85172C',
                        ],
                        [
                            'label'           => 'Belum Terjawab',
                            'data'            => array_column($bucketList, 'unanswered'),
                            'backgroundColor' => 'rgba(220, 38, 38, 0.08)',
                            'borderColor'     => '#DC2626',
                        ],
                    ],
                ];

                $rankedBuckets = collect($bucketList)->map(function ($b) {
                    $b['total'] = $b['answered'] + $b['unanswered'];
                    return $b;
                })->sortByDesc('total')->take(6)->values();
                $maxBucket = max(1, (int) $rankedBuckets->max('total'));

                foreach ($rankedBuckets as $rb) {
                    $val = (int) $rb['total'];
                    $items[] = [
                        'label'       => $rb['full_label'],
                        'short_label' => $rb['label'],
                        'value'       => $val,
                        'value_fmt'   => number_format($val, 0, ',', '.'),
                        'unit_suffix' => 'interaksi',
                        'badge'       => $rb['answered'] . ' terjawab · ' . $rb['unanswered'] . ' buntu',
                        'bar_pct'     => $val > 0 ? max(8, (int) round(($val / $maxBucket) * 100)) : 0,
                        'href'        => null,
                    ];
                }

                $granLabel = match ($granularity) {
                    'day'   => 'Harian',
                    'week'  => 'Mingguan',
                    default => 'Bulanan',
                };
                $summaryLeft = "Granularitas {$granLabel} · {$periodLabel}";
                $summaryRight = 'Total: ' . number_format($totalPeriodAll, 0, ',', '.') . ' interaksi';
            }
        } catch (Throwable $e) {
            Log::warning('Gagal memuat data explorer dashboard: ' . $e->getMessage());
        }

        return [
            'metric'        => $metric,
            'period'        => $period,
            'dir'           => $dir,
            'default_view'  => $metric === 'tren' ? 'chart' : 'list',
            'subtitle'      => $subtitles[$metric] ?? 'Analitik kustom KMS',
            'period_label'  => $periodLabel,
            'has_data'      => $hasData,
            'empty_title'   => $emptyTitle,
            'empty_desc'    => $emptyDesc,
            'items'         => $items,
            'chart'         => $chart,
            'summary_left'  => $summaryLeft,
            'summary_right' => $summaryRight,
        ];
    }

    /**
     * Halaman khusus Log Aktivitas Sistem (terpusat & terindeks untuk seluruh modul utama).
     */
    public function logAktivitas(Request $request)
    {
        $nowJkt = Carbon::now('Asia/Jakarta');
        $modul  = (string) $request->input('modul', 'all');
        $actor  = (string) $request->input('actor_id', 'all');
        $period = (string) $request->input('period', '30d');
        $search = trim((string) $request->input('search', ''));
        $startDate = $request->input('start_date');
        $endDate   = $request->input('end_date');

        $modulCounts = ['all' => 0, 'faq' => 0, 'pengguna' => 0, 'unit' => 0, 'sistem' => 0];
        $actorOptions = collect();
        $logs = new LengthAwarePaginator([], 0, 15);

        try {
            if (Schema::hasTable('tactivity_logs')) {
                $groupedMod = DB::table('tactivity_logs')
                    ->selectRaw('modul, COUNT(*) as total')
                    ->groupBy('modul')
                    ->pluck('total', 'modul');

                foreach (['faq', 'pengguna', 'unit', 'sistem'] as $mKey) {
                    $modulCounts[$mKey] = (int) ($groupedMod[$mKey] ?? 0);
                    $modulCounts['all'] += $modulCounts[$mKey];
                }

                $actorOptions = ActivityLog::query()
                    ->select('id_actor', 'actor_nama')
                    ->whereNotNull('id_actor')
                    ->distinct()
                    ->orderBy('actor_nama')
                    ->get();

                $query = ActivityLog::query()->orderByDesc('created_at')->orderByDesc('id');

                if (in_array($modul, ['faq', 'pengguna', 'unit', 'sistem'], true)) {
                    $query->where('modul', $modul);
                }

                if ($actor !== 'all' && ctype_digit($actor)) {
                    $query->where('id_actor', (int) $actor);
                }

                if ($period === '7d') {
                    $query->where('created_at', '>=', $nowJkt->copy()->subDays(6)->startOfDay());
                } elseif ($period === '30d') {
                    $query->where('created_at', '>=', $nowJkt->copy()->subDays(29)->startOfDay());
                } elseif ($period === 'custom' && $startDate && $endDate) {
                    try {
                        $from = Carbon::createFromFormat('Y-m-d', (string) $startDate, 'Asia/Jakarta')->startOfDay();
                        $to   = Carbon::createFromFormat('Y-m-d', (string) $endDate, 'Asia/Jakarta')->endOfDay();
                        if ($from->gt($to)) {
                            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
                        }
                        $query->whereBetween('created_at', [$from, $to]);
                    } catch (Throwable $e) {
                        // Abaikan rentang custom tidak valid
                    }
                }

                if ($search !== '') {
                    $query->where(function ($q) use ($search) {
                        $like = '%' . $search . '%';
                        $q->where('aktivitas', 'like', $like)
                          ->orWhere('detail', 'like', $like)
                          ->orWhere('target_id', 'like', $like)
                          ->orWhere('actor_nama', 'like', $like)
                          ->orWhere('status_label', 'like', $like);
                    });
                }

                $logs = $query->paginate(15)->withQueryString();
            }
        } catch (Throwable $e) {
            Log::warning('Gagal memuat halaman Log Aktivitas: ' . $e->getMessage());
        }

        return view('superadmin.log-aktivitas', compact(
            'logs',
            'modulCounts',
            'actorOptions',
            'modul',
            'actor',
            'period',
            'search',
            'startDate',
            'endDate'
        ));
    }

    /**
     * Halaman Pengaturan Sistem Utama (Waktu Idle Auto-Logout & Rentang Hari Log Rekomendasi FAQ).
     */
    public function pengaturanSistem()
    {
        $currentValues = Setting::allIntValues();
        $settingsMeta  = Setting::DEFAULTS;

        return view('superadmin.pengaturansistem', compact('currentValues', 'settingsMeta'));
    }

    /**
     * Halaman Khusus Pengaturan Poin & Bobot Algoritma Rekomendasi FAQ.
     */
    public function pengaturanPoin()
    {
        $currentValues = Setting::allIntValues();
        $settingsMeta  = Setting::DEFAULTS;

        return view('superadmin.pengaturanpoin', compact('currentValues', 'settingsMeta'));
    }

    /**
     * Simpan pembaruan Pengaturan Sistem / Pengaturan Poin ke tabel tsettings.
     */
    public function updatePengaturanSistem(Request $request)
    {
        $scope = $request->input('scope', 'all');
        $targetGroups = match ($scope) {
            'main' => ['session', 'log_window'],
            'poin' => ['recommendation'],
            default => ['session', 'log_window', 'recommendation'],
        };

        $rules = [];
        foreach (Setting::DEFAULTS as $key => $meta) {
            if (!in_array($meta['group'] ?? '', $targetGroups, true)) {
                continue;
            }
            $rules[$key] = in_array($meta['group'], ['session', 'log_window'], true)
                ? ['required', 'integer', 'min:1']
                : ['required', 'integer'];
        }

        $validated = $request->validate($rules, [
            '*.required' => 'Semua nilai pengaturan wajib diisi.',
            '*.integer'  => 'Nilai pengaturan harus berupa angka bulat (integer).',
            '*.min'      => 'Nilai durasi waktu / rentang hari minimal harus 1.',
        ]);

        $redirectRoute = $scope === 'poin' ? 'superadmin.pengaturanPoin' : 'superadmin.pengaturanSistem';

        try {
            $oldValues = Setting::allIntValues();
            Setting::ensureDefaults();
            $changedItems = [];

            foreach (Setting::DEFAULTS as $key => $meta) {
                if (array_key_exists($key, $validated)) {
                    $newVal = (int) $validated[$key];
                    $oldVal = (int) ($oldValues[$key] ?? $meta['value']);
                    if ($newVal !== $oldVal) {
                        $changedItems[] = ($meta['label'] ?? $key) . ": {$oldVal} → {$newVal}";
                    }
                    Setting::updateOrCreate(
                        ['key' => $key],
                        [
                            'value'      => (string) $newVal,
                            'keterangan' => $meta['keterangan'],
                        ]
                    );
                }
            }
            Setting::clearCache();

            $scopeLabel = match ($scope) {
                'poin' => 'Bobot Algoritma Rekomendasi',
                'main' => 'Durasi Idle & Rentang Log',
                default => 'Seluruh Pengaturan Sistem',
            };
            $detailStr = !empty($changedItems)
                ? "{$scopeLabel}: " . implode('; ', $changedItems)
                : "{$scopeLabel} disimpan tanpa perubahan nilai.";

            ActivityLog::record(
                'sistem',
                'simpan',
                $scope === 'poin' ? 'Mengubah Bobot Rekomendasi FAQ' : 'Mengubah Pengaturan Sistem',
                $detailStr,
                'setting',
                $scope,
                'Diperbarui',
                'selesai'
            );

            $msg = $scope === 'poin'
                ? 'Pengaturan poin & bobot algoritma rekomendasi berhasil disimpan.'
                : 'Pengaturan sistem (waktu sesi & rentang hari log rekomendasi) berhasil disimpan.';

            return redirect()->route($redirectRoute)->with('success', $msg);
        } catch (Throwable $e) {
            return redirect()->route($redirectRoute)
                ->with('error', 'Gagal menyimpan pengaturan: ' . $e->getMessage());
        }
    }

    /**
     * Reset nilai di tabel tsettings kembali ke nilai bawaan (DEFAULTS).
     */
    public function resetPengaturanSistem(Request $request)
    {
        $scope = $request->input('scope', 'all');
        $redirectRoute = $scope === 'poin' ? 'superadmin.pengaturanPoin' : 'superadmin.pengaturanSistem';

        try {
            Setting::ensureDefaults();
            $targetGroups = match ($scope) {
                'main' => ['session', 'log_window'],
                'poin' => ['recommendation'],
                default => ['session', 'log_window', 'recommendation'],
            };

            foreach (Setting::DEFAULTS as $key => $meta) {
                if (in_array($meta['group'] ?? '', $targetGroups, true)) {
                    Setting::updateOrCreate(
                        ['key' => $key],
                        [
                            'value'      => $meta['value'],
                            'keterangan' => $meta['keterangan'],
                        ]
                    );
                }
            }
            Setting::clearCache();

            $scopeLabel = match ($scope) {
                'poin' => 'Bobot Algoritma Rekomendasi',
                'main' => 'Durasi Idle & Rentang Log',
                default => 'Seluruh Pengaturan Sistem',
            };
            ActivityLog::record(
                'sistem',
                'reset',
                'Mereset Pengaturan Sistem',
                "{$scopeLabel} dikembalikan ke nilai bawaan (default).",
                'setting',
                $scope,
                'Reset Default',
                'revisi'
            );

            return redirect()->route($redirectRoute)
                ->with('success', 'Pengaturan berhasil dikembalikan ke nilai bawaan (default).');
        } catch (Throwable $e) {
            return redirect()->route($redirectRoute)
                ->with('error', 'Gagal mereset pengaturan sistem: ' . $e->getMessage());
        }
    }

    /* =========================================================================
     * KELOLA UNIT / DIREKTORAT (tdirektorat) — Super Admin & Validator Admik
     * ========================================================================= */

    private function assertCanManageUnits(): User
    {
        $caller = Auth::user();
        if (!$caller) {
            abort(403, 'Silakan login terlebih dahulu.');
        }
        $caller->loadMissing(['role', 'direktorat']);

        if (!$caller->isAdmin() && !$caller->isValidatorAdmik()) {
            abort(403, 'Akses ditolak: Hanya Super Admin atau Validator Direktorat Akademik yang dapat mengelola Unit.');
        }

        return $caller;
    }

    public function unitIndex()
    {
        $caller = $this->assertCanManageUnits();
        $isSuperAdmin = $caller->isAdmin();

        $withCounts = [
            'users as validators_count'   => fn ($q) => $q->where('tRoles_id', 3),
            'users as data_entries_count' => fn ($q) => $q->where('tRoles_id', 2),
        ];

        if (Schema::hasColumn('tfaqs', 'tDirektorat_id')) {
            $withCounts[] = 'faqs as faqs_count';
        }

        $query = Direktorat::withCount($withCounts);

        if (Schema::hasColumn('tdirektorat', 'is_pusat')) {
            $query->orderByDesc('is_pusat');
        }

        $direktorats = $query->orderBy('nama', 'asc')->get();

        $unitBaseUrl   = $isSuperAdmin ? url('/superadmin/kelola-unit') : url('/validator/kelola-unit');
        $unitStoreUrl  = $isSuperAdmin ? route('superadmin.kelolaUnit.store') : route('validator.kelolaUnit.store');

        return view('validator.kelola-unit', compact(
            'direktorats',
            'isSuperAdmin',
            'unitBaseUrl',
            'unitStoreUrl'
        ));
    }

    public function unitStore(Request $request)
    {
        $this->assertCanManageUnits();

        $validated = $request->validate([
            'nama'      => ['required', 'string', 'max:100', 'unique:tdirektorat,nama'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'nama.required' => 'Nama Unit / Direktorat wajib diisi.',
            'nama.max'      => 'Nama Unit / Direktorat maksimal 100 karakter.',
            'nama.unique'   => 'Nama Unit / Direktorat sudah terdaftar di sistem.',
        ]);

        try {
            $dir = Direktorat::create([
                'nama'      => trim($validated['nama']),
                'is_pusat'  => false,
                'is_active' => $request->has('is_active') ? (bool) $request->input('is_active') : true,
            ]);

            ActivityLog::record(
                'unit',
                'buat',
                'Menambahkan Unit / Fakultas',
                "Unit baru: {$dir->nama}",
                'direktorat',
                (string) $dir->id,
                $dir->is_active ? 'Aktif' : 'Nonaktif',
                $dir->is_active ? 'terbit' : 'neutral'
            );

            return redirect()->back()
                ->with('success', "Unit \"{$dir->nama}\" berhasil ditambahkan dan ruang kerja unit langsung siap digunakan.");
        } catch (Throwable $e) {
            return redirect()->back()
                ->with('error', 'Gagal menambahkan unit: ' . $e->getMessage());
        }
    }

    public function unitUpdate(Request $request, $id)
    {
        $this->assertCanManageUnits();

        $dir = Direktorat::findOrFail($id);

        $validated = $request->validate([
            'nama'      => ['required', 'string', 'max:100', 'unique:tdirektorat,nama,' . $dir->id],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'nama.required' => 'Nama Unit / Direktorat wajib diisi.',
            'nama.unique'   => 'Nama Unit / Direktorat sudah digunakan oleh unit lain.',
        ]);

        try {
            $newActive = $request->has('is_active') ? (bool) $request->input('is_active') : false;
            if ($dir->is_pusat && !$newActive) {
                return redirect()->back()
                    ->with('error', 'Proteksi Sistem: Direktorat Akademik (Pusat) tidak dapat dinonaktifkan.');
            }

            $oldNama   = (string) $dir->nama;
            $oldActive = (bool) $dir->is_active;
            $newNama   = trim($validated['nama']);
            $finalActive = $dir->is_pusat ? true : $newActive;

            $dir->update([
                'nama'      => $newNama,
                'is_active' => $finalActive,
            ]);

            $changes = [];
            if ($oldNama !== $newNama) {
                $changes[] = "Nama: {$oldNama} → {$newNama}";
            }
            if ($oldActive !== $finalActive) {
                $changes[] = 'Status: ' . ($finalActive ? 'Aktif' : 'Nonaktif');
            }
            ActivityLog::record(
                'unit',
                'ubah',
                'Memperbarui Unit / Fakultas',
                !empty($changes) ? implode(' · ', $changes) : "Unit {$dir->nama} diperbarui.",
                'direktorat',
                (string) $dir->id,
                $dir->is_active ? 'Aktif' : 'Nonaktif',
                'selesai'
            );

            return redirect()->back()
                ->with('success', "Data unit \"{$dir->nama}\" berhasil diperbarui.");
        } catch (Throwable $e) {
            return redirect()->back()
                ->with('error', 'Gagal memperbarui unit: ' . $e->getMessage());
        }
    }

    public function unitToggleStatus($id)
    {
        $this->assertCanManageUnits();

        try {
            $dir = Direktorat::findOrFail($id);

            if ($dir->is_pusat) {
                return redirect()->back()
                    ->with('error', 'Proteksi Sistem: Direktorat Akademik (Pusat) tidak dapat dinonaktifkan.');
            }

            $dir->update(['is_active' => !$dir->is_active]);
            $label = $dir->is_active ? 'diaktifkan' : 'dinonaktifkan';

            ActivityLog::record(
                'unit',
                $dir->is_active ? 'aktifkan' : 'nonaktifkan',
                $dir->is_active ? 'Mengaktifkan Unit / Fakultas' : 'Menonaktifkan Unit / Fakultas',
                "Unit \"{$dir->nama}\" {$label}.",
                'direktorat',
                (string) $dir->id,
                $dir->is_active ? 'Aktif' : 'Nonaktif',
                $dir->is_active ? 'terbit' : 'revisi'
            );

            return redirect()->back()
                ->with('success', "Unit \"{$dir->nama}\" berhasil {$label}.");
        } catch (Throwable $e) {
            return redirect()->back()
                ->with('error', 'Gagal mengubah status unit: ' . $e->getMessage());
        }
    }

    /* =========================================================================
     * DELEGASI PENGGUNA & HAK AKSES (Super Admin, Validator Admik, Validator Unit)
     * ========================================================================= */

    private function resolveCallerScope(): array
    {
        $caller = Auth::user();
        if (!$caller || !$caller->is_active) {
            abort(403, 'Silakan login terlebih dahulu.');
        }

        $caller->loadMissing(['role', 'direktorat']);
        $isSuperAdmin     = $caller->isAdmin();
        $isValidatorAdmik = $caller->isValidatorAdmik();
        $isValidatorUnit  = $caller->isValidatorUnit();

        if (!$isSuperAdmin && !$isValidatorAdmik && !$isValidatorUnit) {
            abort(403, 'Anda tidak memiliki akses ke manajemen Pengguna & Akses.');
        }

        return [$caller, $isSuperAdmin, $isValidatorAdmik, $isValidatorUnit];
    }

    private function assertCanManageTargetUser(User $caller, User $target): void
    {
        if ($caller->isAdmin()) {
            return;
        }

        if ($caller->isValidatorAdmik()) {
            if ((int) $target->tRoles_id === 1) {
                abort(403, 'Akses ditolak: Validator tidak diizinkan mengubah atau menonaktifkan akun Super Admin.');
            }
            if ((int) $target->id !== (int) $caller->id && $target->isValidatorAdmik()) {
                abort(403, 'Akses ditolak: Pengelolaan sesama akun Validator Direktorat Akademik hanya dapat dilakukan oleh Super Admin.');
            }
            return;
        }

        if ($caller->isValidatorUnit()) {
            $ownDirId = $caller->getEffectiveDirektoratId();
            if ((int) $target->tRoles_id !== 2 || (int) $target->tDirektorat_id !== $ownDirId) {
                abort(403, 'Akses ditolak: Validator Unit hanya dapat mengelola akun Data Entry pada unitnya sendiri.');
            }
            return;
        }

        abort(403, 'Akses ditolak.');
    }

    /**
     * Menampilkan daftar pengguna dan hak akses sesuai wewenang pemanggil.
     *
     * Urutan daftar pengguna:
     * 1. Super Admin (tRoles_id = 1) selalu di urutan pertama.
     * 2. Akun yang sedang login (Current User) selalu di urutan kedua (dengan badge "Akun Anda").
     *    Jika Super Admin adalah akun yang sedang login, tampil 1 kali saja di urutan pertama.
     * 3. Pengguna lainnya diurutkan berdasarkan waktu pembuatan akun terbaru (created_at DESC, id DESC).
     */
    public function index()
    {
        [$caller, $isSuperAdmin, $isValidatorAdmik, $isValidatorUnit] = $this->resolveCallerScope();
        $callerId = (int) $caller->id;

        try {
            $userQuery = User::with(['role', 'direktorat'])
                ->orderByRaw('CASE WHEN tRoles_id = 1 THEN 0 WHEN id = ? THEN 1 ELSE 2 END ASC', [$callerId])
                ->orderByDesc('created_at')
                ->orderByDesc('id');

            if ($isValidatorUnit) {
                $ownDirId = $caller->getEffectiveDirektoratId();
                $users = $userQuery
                    ->where(function ($q) use ($ownDirId, $callerId) {
                        $q->where(function ($sub) use ($ownDirId) {
                            $sub->whereIn('tRoles_id', [2, 3])
                                ->where('tDirektorat_id', $ownDirId);
                        })
                        ->orWhere('id', $callerId);
                    })
                    ->get();
                $roles = Role::where('id', 2)->get();
                $direktorats = Direktorat::where('id', $ownDirId)->get();
            } elseif ($isValidatorAdmik) {
                $users = $userQuery->where('tRoles_id', '!=', 1)->get();
                $roles = Role::whereIn('id', [2, 3])->orderBy('id')->get();
                $direktorats = Direktorat::where('is_active', true)->orderByDesc('is_pusat')->orderBy('nama')->get();
            } else {
                $users = $userQuery->get();
                $roles = Role::orderBy('id')->get();
                $direktorats = Direktorat::where('is_active', true)->orderByDesc('is_pusat')->orderBy('nama')->get();
            }
        } catch (Throwable $e) {
            Log::warning('Database belum terhubung atau tabel belum siap: ' . $e->getMessage());
            $users = collect($this->getFallbackUsers());
            $roles = collect($this->getFallbackRoles());
            $direktorats = collect();
        }

        // Pastikan urutan collection konsisten (Super Admin -> Current User -> created_at DESC) tanpa duplikasi ID
        $users = $this->sortUsersCollection($users, $callerId);

        $penggunaBaseUrl = $isSuperAdmin
            ? url('/superadmin/pengguna-akses')
            : ($isValidatorUnit ? url('/validator-unit/pengguna-akses') : url('/validator/pengguna-akses'));

        $penggunaStoreUrl = $isSuperAdmin
            ? route('superadmin.pengguna.store')
            : ($isValidatorUnit ? route('validator.unit.pengguna.store') : route('validator.pengguna.store'));

        $viewName = $isSuperAdmin
            ? 'superadmin.pengguna&akses'
            : ($isValidatorUnit ? 'validator-unit.pengguna&akses' : 'validator.pengguna&akses');

        return view($viewName, compact(
            'users',
            'roles',
            'direktorats',
            'isSuperAdmin',
            'isValidatorAdmik',
            'isValidatorUnit',
            'penggunaBaseUrl',
            'penggunaStoreUrl'
        ));
    }

    /**
     * Menyimpan pengguna baru ke tabel tusers dengan validasi & penguncian role/unit di server.
     */
    public function store(Request $request)
    {
        [$caller, $isSuperAdmin, $isValidatorAdmik, $isValidatorUnit] = $this->resolveCallerScope();

        // Guard ketat di server sebelum validasi form agar eskalasi hak akses ditolak 403
        if ($isValidatorUnit) {
            if ($request->filled('tRoles_id') && (int) $request->input('tRoles_id') !== 2) {
                abort(403, 'Validator Unit hanya diizinkan membuat akun Data Entry.');
            }
            if ($request->filled('tDirektorat_id') && (int) $request->input('tDirektorat_id') !== $caller->getEffectiveDirektoratId()) {
                abort(403, 'Validator Unit hanya diizinkan membuat akun pada unitnya sendiri.');
            }
        } elseif ($isValidatorAdmik) {
            if ((int) $request->input('tRoles_id') === 1) {
                abort(403, 'Validator Admik tidak diizinkan membuat akun Super Admin.');
            }
        }

        $rules = [
            'nama'      => 'required|string|max:100',
            'email'     => 'required|email|max:50|unique:tusers,email',
            'npk'       => 'nullable|string|max:15|unique:tusers,npk',
            'password'  => 'required|string|min:8',
            'is_active' => 'nullable|boolean',
        ];

        if (!$isValidatorUnit) {
            $rules['tRoles_id']      = $isValidatorAdmik ? 'required|integer|in:2,3' : 'required|integer|exists:troles,id';
            $rules['tDirektorat_id'] = $isValidatorAdmik ? 'required|integer|exists:tdirektorat,id' : 'nullable|integer|exists:tdirektorat,id';
        }

        $request->validate($rules, [
            'password.required'       => 'Kata sandi awal wajib diisi.',
            'password.min'            => 'Kata sandi awal minimal harus 8 karakter.',
            'email.required'          => 'Email wajib diisi.',
            'email.email'             => 'Format email tidak valid.',
            'email.unique'            => 'Email sudah terdaftar di sistem.',
            'nama.required'           => 'Nama lengkap wajib diisi.',
            'tRoles_id.required'      => 'Pemberian role wajib dipilih.',
            'tDirektorat_id.required' => 'Unit / Direktorat wajib dipilih.',
        ]);

        try {
            if ($isValidatorUnit) {
                $finalRoleId = 2;
                $finalDirId  = $caller->getEffectiveDirektoratId();
            } else {
                $finalRoleId = (int) $request->input('tRoles_id');
                $finalDirId  = $request->filled('tDirektorat_id')
                    ? (int) $request->input('tDirektorat_id')
                    : Direktorat::pusatId();
            }

            if ($isValidatorAdmik && $finalRoleId === 3 && $finalDirId === Direktorat::pusatId()) {
                abort(403, 'Akses ditolak: Pembuatan akun Validator Direktorat Akademik hanya dapat dilakukan oleh Super Admin.');
            }

            $targetDir = Direktorat::find($finalDirId);
            if ($targetDir && isset($targetDir->is_active) && !$targetDir->is_active) {
                return redirect()->back()->withInput()->with('error', 'Unit / Fakultas yang dipilih sedang nonaktif. Aktifkan unit terlebih dahulu.');
            }

            $createdUser = User::create([
                'superId'            => $caller->id,
                'nama'               => trim($request->nama),
                'email'              => strtolower(trim($request->email)),
                'npk'                => $request->npk ?: null,
                'password'           => Hash::make($request->password),
                'password_encrypted' => \Illuminate\Support\Facades\Crypt::encryptString($request->password),
                'tRoles_id'          => $finalRoleId,
                'tDirektorat_id'     => $finalDirId,
                'is_active'          => $request->has('is_active') ? (bool) $request->is_active : true,
            ]);
            $createdUser->load(['role', 'direktorat']);
            ActivityLog::record(
                'pengguna',
                'buat',
                'Membuat Akun Pengguna',
                "{$createdUser->nama} ({$createdUser->email}) · Peran: " . ($createdUser->getRoleName() ?: '-') . ' · Unit: ' . $createdUser->getUnitName(),
                'user',
                (string) $createdUser->id,
                $createdUser->is_active ? 'Aktif' : 'Nonaktif',
                $createdUser->is_active ? 'terbit' : 'neutral'
            );

            return redirect()->back()->with('success', 'Pengguna baru berhasil ditambahkan.');
        } catch (Throwable $e) {
            return redirect()->back()->with('error', 'Gagal menambahkan pengguna: ' . $e->getMessage());
        }
    }

    /**
     * Memperbarui keterangan pengguna (nama, email, npk, unit/direktorat, status, password opsional).
     */
    public function update(Request $request, $id)
    {
        [$caller, $isSuperAdmin, $isValidatorAdmik, $isValidatorUnit] = $this->resolveCallerScope();
        $user = User::findOrFail($id);
        $this->assertCanManageTargetUser($caller, $user);

        if ($isValidatorUnit && $request->filled('tDirektorat_id') && (int) $request->input('tDirektorat_id') !== $caller->getEffectiveDirektoratId()) {
            abort(403, 'Validator Unit tidak diizinkan memindahkan staf ke unit lain.');
        }

        if ($isValidatorAdmik && (int) $request->input('tRoles_id') === 1) {
            abort(403, 'Validator Admik tidak diizinkan memberikan role Super Admin.');
        }

        $rules = [
            'nama'           => 'required|string|max:100',
            'email'          => 'required|email|max:50|unique:tusers,email,' . $user->id,
            'npk'            => 'nullable|string|max:15|unique:tusers,npk,' . $user->id,
            'password'       => 'nullable|string|min:8',
            'tDirektorat_id' => 'nullable|integer|exists:tdirektorat,id',
            'is_active'      => 'nullable|boolean',
        ];
        if (!$isValidatorUnit && $request->filled('tRoles_id')) {
            $rules['tRoles_id'] = $isValidatorAdmik ? 'required|integer|in:2,3' : 'required|integer|exists:troles,id';
        }

        $request->validate($rules, [
            'password.min'   => 'Kata sandi baru minimal harus 8 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.unique'   => 'Email sudah terdaftar oleh staf lain.',
            'nama.required'  => 'Nama lengkap wajib diisi.',
        ]);

        try {
            $newActive = $request->has('is_active') ? (bool) $request->is_active : false;
            if ($user->id === $caller->id && !$newActive) {
                return redirect()->back()->with('error', 'Proteksi Sistem: Anda tidak dapat menonaktifkan akun Anda sendiri.');
            }

            $data = [
                'nama'      => trim($request->nama),
                'email'     => strtolower(trim($request->email)),
                'npk'       => $request->npk ?: null,
                'is_active' => $newActive,
            ];

            if ($isValidatorUnit) {
                $data['tRoles_id']      = 2;
                $data['tDirektorat_id'] = $caller->getEffectiveDirektoratId();
            } else {
                if ($request->filled('tRoles_id')) {
                    $newRoleId = (int) $request->input('tRoles_id');
                    if ($user->id === $caller->id && $user->tRoles_id == 1 && $newRoleId !== 1) {
                        return redirect()->back()->with('error', 'Proteksi Sistem: Anda tidak diizinkan mendegradasi peran Super Admin pada akun Anda sendiri.');
                    }
                    if ($user->id === $caller->id && $isValidatorAdmik && $newRoleId !== 3) {
                        return redirect()->back()->with('error', 'Proteksi Sistem: Anda tidak dapat menurunkan peran Validator Admik pada akun Anda sendiri.');
                    }
                    if ($user->tRoles_id == 1 && $newRoleId !== 1) {
                        $adminCount = User::where('tRoles_id', 1)->where('is_active', true)->count();
                        if ($adminCount <= 1) {
                            return redirect()->back()->with('error', 'Proteksi Sistem: Sistem harus memiliki setidaknya satu Super Admin aktif.');
                        }
                    }
                    $data['tRoles_id'] = $newRoleId;
                }
                if ($request->filled('tDirektorat_id')) {
                    $newDirId = (int) $request->input('tDirektorat_id');
                    if ($user->id === $caller->id && $isValidatorAdmik && $newDirId !== Direktorat::pusatId()) {
                        return redirect()->back()->with('error', 'Proteksi Sistem: Anda tidak dapat memindahkan unit akun Validator Admik Anda sendiri.');
                    }
                    if ($isValidatorAdmik && (($data['tRoles_id'] ?? (int) $user->tRoles_id) === 3) && $newDirId === Direktorat::pusatId() && $user->id !== $caller->id) {
                        abort(403, 'Akses ditolak: Penunjukan Validator Direktorat Akademik hanya dapat dilakukan oleh Super Admin.');
                    }
                    $targetDir = Direktorat::find($newDirId);
                    if ($targetDir && isset($targetDir->is_active) && !$targetDir->is_active) {
                        return redirect()->back()->with('error', 'Unit / Fakultas tujuan sedang nonaktif. Aktifkan unit terlebih dahulu.');
                    }
                    $data['tDirektorat_id'] = $newDirId;
                }
            }

            if ($request->filled('password')) {
                $data['password'] = Hash::make($request->password);
                $data['password_encrypted'] = \Illuminate\Support\Facades\Crypt::encryptString($request->password);
            }

            $user->loadMissing(['role', 'direktorat']);
            $oldRoleName = $user->getRoleName() ?: '-';
            $oldUnitName = $user->getUnitName();
            $oldActive   = (bool) $user->is_active;
            $oldNama     = (string) $user->nama;

            $user->update($data);
            $user->load(['role', 'direktorat']);

            $changes = [];
            if ($oldNama !== $user->nama) {
                $changes[] = "Nama: {$oldNama} → {$user->nama}";
            }
            $newRoleName = $user->getRoleName() ?: '-';
            if ($oldRoleName !== $newRoleName) {
                $changes[] = "Peran: {$oldRoleName} → {$newRoleName}";
            }
            $newUnitName = $user->getUnitName();
            if ($oldUnitName !== $newUnitName) {
                $changes[] = "Unit: {$oldUnitName} → {$newUnitName}";
            }
            if ($oldActive !== (bool) $user->is_active) {
                $changes[] = 'Status: ' . ($user->is_active ? 'Aktif' : 'Nonaktif');
            }
            if ($request->filled('password')) {
                $changes[] = 'Kata sandi diperbarui';
            }

            ActivityLog::record(
                'pengguna',
                'ubah',
                'Memperbarui Akun Pengguna',
                $user->nama . ' (' . $user->email . ')' . (!empty($changes) ? ' — ' . implode(' · ', $changes) : ''),
                'user',
                (string) $user->id,
                $user->is_active ? 'Aktif' : 'Nonaktif',
                'selesai'
            );

            return redirect()->back()->with('success', 'Keterangan pengguna "' . $user->nama . '" berhasil diperbarui.');
        } catch (Throwable $e) {
            return redirect()->back()->with('error', 'Gagal memperbarui pengguna: ' . $e->getMessage());
        }
    }

    /**
     * Menugaskan/mengganti role pengguna (Add / Update Role).
     */
    public function updateRole(Request $request, $id)
    {
        [$caller, $isSuperAdmin, $isValidatorAdmik, $isValidatorUnit] = $this->resolveCallerScope();
        if ($isValidatorUnit) {
            abort(403, 'Validator Unit tidak memiliki wewenang mengubah role pengguna.');
        }

        $user = User::findOrFail($id);
        $this->assertCanManageTargetUser($caller, $user);

        if ($isValidatorAdmik && (int) $request->input('tRoles_id') === 1) {
            abort(403, 'Validator Admik tidak diizinkan memberikan role Super Admin.');
        }

        $request->validate([
            'tRoles_id'      => $isValidatorAdmik ? 'required|integer|in:2,3' : 'required|integer|exists:troles,id',
            'tDirektorat_id' => 'nullable|integer|exists:tdirektorat,id',
        ]);

        try {
            $currentUserId = $caller->id;
            if ($user->id == $currentUserId && $user->tRoles_id == 1 && $request->tRoles_id != 1) {
                return redirect()->back()->with('error', 'Proteksi Sistem: Anda tidak diizinkan mendegradasi peran Super Admin pada akun Anda sendiri.');
            }
            if ($user->id == $currentUserId && $isValidatorAdmik && ((int) $request->tRoles_id !== 3 || ($request->filled('tDirektorat_id') && (int) $request->tDirektorat_id !== Direktorat::pusatId()))) {
                return redirect()->back()->with('error', 'Proteksi Sistem: Anda tidak dapat menurunkan peran atau memindahkan unit akun Validator Admik Anda sendiri.');
            }
            if ($isValidatorAdmik && (int) $request->tRoles_id === 3 && ((int) ($request->input('tDirektorat_id') ?: $user->tDirektorat_id)) === Direktorat::pusatId() && $user->id != $currentUserId) {
                abort(403, 'Akses ditolak: Penunjukan Validator Direktorat Akademik hanya dapat dilakukan oleh Super Admin.');
            }
            if ($request->filled('tDirektorat_id')) {
                $targetDir = Direktorat::find((int) $request->tDirektorat_id);
                if ($targetDir && isset($targetDir->is_active) && !$targetDir->is_active) {
                    return redirect()->back()->with('error', 'Unit / Fakultas tujuan sedang nonaktif.');
                }
            }

            if ($user->tRoles_id == 1 && $request->tRoles_id != 1) {
                $adminCount = User::where('tRoles_id', 1)->where('is_active', true)->count();
                if ($adminCount <= 1) {
                    return redirect()->back()->with('error', 'Proteksi Sistem: Sistem harus memiliki setidaknya satu Super Admin aktif. Perubahan peran ditolak.');
                }
            }

            $user->loadMissing(['role', 'direktorat']);
            $oldRoleName = $user->getRoleName() ?: '-';
            $oldUnitName = $user->getUnitName();

            $payload = ['tRoles_id' => (int) $request->tRoles_id];
            if ($request->filled('tDirektorat_id')) {
                $payload['tDirektorat_id'] = (int) $request->tDirektorat_id;
            }

            $user->update($payload);
            $user->load(['role', 'direktorat']);

            ActivityLog::record(
                'pengguna',
                'ubah_role',
                'Mengubah Role / Unit Pengguna',
                "{$user->nama}: Peran {$oldRoleName} → " . ($user->getRoleName() ?: '-') . " · Unit {$oldUnitName} → " . $user->getUnitName(),
                'user',
                (string) $user->id,
                $user->getRoleName() ?: 'Diperbarui',
                'validasi'
            );

            return redirect()->back()->with('success', 'Peran untuk "' . $user->nama . '" berhasil diperbarui.');
        } catch (Throwable $e) {
            return redirect()->back()->with('error', 'Gagal mengubah peran: ' . $e->getMessage());
        }
    }

    /**
     * Mencabut role pengguna dengan syarat yang ketat (Strict Remove Role).
     */
    public function removeRole(Request $request, $id)
    {
        [$caller] = $this->resolveCallerScope();
        $user = User::findOrFail($id);
        $this->assertCanManageTargetUser($caller, $user);

        $request->validate([
            'konfirmasi_teks' => 'required|string',
        ]);

        if (strtoupper(trim($request->konfirmasi_teks)) !== 'CABUT PERAN') {
            return redirect()->back()->with('error', 'Konfirmasi teks tidak cocok. Masukkan kata "CABUT PERAN" dengan benar.');
        }

        try {
            $currentUserId = $caller->id;

            if ($user->id == $currentUserId) {
                return redirect()->back()->with('error', 'Akses Ditolak: Anda tidak dapat mencabut hak akses pada akun yang sedang Anda gunakan.');
            }

            if ($user->tRoles_id == 1) {
                $activeSuperAdmins = User::where('tRoles_id', 1)->where('is_active', true)->count();
                if ($activeSuperAdmins <= 1) {
                    return redirect()->back()->with('error', 'Proteksi Kuorum: User ini adalah Super Admin aktif terakhir. Pencabutan role dilarang.');
                }
            }

            $user->loadMissing(['role', 'direktorat']);
            $revokedRole = $user->getRoleName() ?: '-';
            $user->update([
                'is_active' => false,
            ]);

            ActivityLog::record(
                'pengguna',
                'cabut_role',
                'Mencabut Peran & Menonaktifkan Akun',
                "{$user->nama} ({$user->email}) · Peran sebelumnya: {$revokedRole}",
                'user',
                (string) $user->id,
                'Nonaktif',
                'danger'
            );

            return redirect()->back()->with('success', 'Hak akses untuk "' . $user->nama . '" telah dicabut dan status akun dinonaktifkan demi keamanan.');
        } catch (Throwable $e) {
            return redirect()->back()->with('error', 'Gagal mencabut role: ' . $e->getMessage());
        }
    }

    /**
     * Toggle status aktif/nonaktif akun.
     */
    public function toggleStatus($id)
    {
        [$caller] = $this->resolveCallerScope();
        $user = User::findOrFail($id);
        $this->assertCanManageTargetUser($caller, $user);

        try {
            $currentUserId = $caller->id;

            if ($user->id == $currentUserId && $user->is_active) {
                return redirect()->back()->with('error', 'Proteksi Sistem: Anda tidak dapat menonaktifkan akun Anda sendiri.');
            }

            $user->loadMissing(['role', 'direktorat']);
            $user->update(['is_active' => !$user->is_active]);

            $statusText = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
            ActivityLog::record(
                'pengguna',
                $user->is_active ? 'aktifkan' : 'nonaktifkan',
                $user->is_active ? 'Mengaktifkan Akun Pengguna' : 'Menonaktifkan Akun Pengguna',
                "{$user->nama} ({$user->email}) · " . ($user->getRoleName() ?: '-'),
                'user',
                (string) $user->id,
                $user->is_active ? 'Aktif' : 'Nonaktif',
                $user->is_active ? 'terbit' : 'revisi'
            );
            return redirect()->back()->with('success', 'Akun "' . $user->nama . '" berhasil ' . $statusText . '.');
        } catch (Throwable $e) {
            return redirect()->back()->with('error', 'Gagal mengubah status: ' . $e->getMessage());
        }
    }

    /**
     * Menghapus akun pengguna (dengan proteksi anti-lockout & kuorum Super Admin).
     */
    public function destroy($id)
    {
        [$caller] = $this->resolveCallerScope();
        $user = User::findOrFail($id);
        $this->assertCanManageTargetUser($caller, $user);

        if ($user->id == $caller->id) {
            return redirect()->back()->with('error', 'Proteksi Sistem: Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($user->tRoles_id == 1) {
            $activeSuperAdmins = User::where('tRoles_id', 1)->where('is_active', true)->count();
            if ($activeSuperAdmins <= 1) {
                return redirect()->back()->with('error', 'Proteksi Kuorum: Tidak dapat menghapus satu-satunya Super Admin aktif.');
            }
        }

        try {
            $user->loadMissing(['role', 'direktorat']);
            $nama = $user->nama;
            $detailDel = "{$nama} ({$user->email}) · Peran: " . ($user->getRoleName() ?: '-') . ' · Unit: ' . $user->getUnitName();
            $targetUid = (string) $user->id;
            $user->delete();

            ActivityLog::record(
                'pengguna',
                'hapus',
                'Menghapus Akun Pengguna',
                $detailDel,
                'user',
                $targetUid,
                'Dihapus',
                'danger'
            );

            return redirect()->back()->with('success', 'Akun "' . $nama . '" berhasil dihapus.');
        } catch (Throwable $e) {
            return redirect()->back()->with('error', 'Akun "' . $user->nama . '" tidak dapat dihapus karena masih memiliki riwayat FAQ/validasi. Silakan nonaktifkan akun sebagai gantinya.');
        }
    }

    private function sortUsersCollection($users, int $callerId)
    {
        return collect($users)
            ->unique('id')
            ->sort(function ($a, $b) use ($callerId) {
                $pA = ((int) ($a->tRoles_id ?? 0) === 1) ? 0 : (((int) ($a->id ?? 0) === $callerId) ? 1 : 2);
                $pB = ((int) ($b->tRoles_id ?? 0) === 1) ? 0 : (((int) ($b->id ?? 0) === $callerId) ? 1 : 2);

                if ($pA !== $pB) {
                    return $pA <=> $pB;
                }

                $timeA = isset($a->created_at) && $a->created_at ? Carbon::parse($a->created_at)->getTimestamp() : 0;
                $timeB = isset($b->created_at) && $b->created_at ? Carbon::parse($b->created_at)->getTimestamp() : 0;

                if ($timeA !== $timeB) {
                    return $timeB <=> $timeA; // created_at DESC
                }

                return ((int) ($b->id ?? 0)) <=> ((int) ($a->id ?? 0));
            })
            ->values();
    }

    private function getFallbackRoles()
    {
        return [
            (object)['id' => 1, 'nama' => 'Super Admin', 'created_at' => now()],
            (object)['id' => 2, 'nama' => 'Data Entry', 'created_at' => now()],
            (object)['id' => 3, 'nama' => 'Validator', 'created_at' => now()],
        ];
    }

    private function getFallbackUsers()
    {
        $roleAdmin = (object)['id' => 1, 'nama' => 'Super Admin'];
        $roleDataEntry = (object)['id' => 2, 'nama' => 'Data Entry'];
        $roleValidator = (object)['id' => 3, 'nama' => 'Validator'];

        return [
            (object)[
                'id' => 1,
                'nama' => 'Dimas Pratama (Admin KMS)',
                'email' => 'adminkms@gmail.com',
                'npk' => 'ADM-2024-001',
                'tRoles_id' => 1,
                'tDirektorat_id' => 1,
                'role' => $roleAdmin,
                'direktorat' => (object)['id' => 1, 'nama' => 'Direktorat Akademik', 'is_pusat' => true],
                'is_active' => true,
                'created_at' => now()->subMonths(6),
                'updated_at' => now()->subDays(2),
            ],
            (object)[
                'id' => 2,
                'nama' => 'Siti Rahmawati',
                'email' => 'siti.rahma@campus.ac.id',
                'npk' => 'DTE-2024-012',
                'tRoles_id' => 2,
                'tDirektorat_id' => 1,
                'role' => $roleDataEntry,
                'direktorat' => (object)['id' => 1, 'nama' => 'Direktorat Akademik', 'is_pusat' => true],
                'is_active' => true,
                'created_at' => now()->subMonths(4),
                'updated_at' => now()->subDays(5),
            ],
            (object)[
                'id' => 3,
                'nama' => 'Dr. Hendra Wijaya',
                'email' => 'hendra.wijaya@campus.ac.id',
                'npk' => 'VAL-2024-003',
                'tRoles_id' => 3,
                'tDirektorat_id' => 1,
                'role' => $roleValidator,
                'direktorat' => (object)['id' => 1, 'nama' => 'Direktorat Akademik', 'is_pusat' => true],
                'is_active' => true,
                'created_at' => now()->subMonths(5),
                'updated_at' => now()->subDay(),
            ],
        ];
    }
}
