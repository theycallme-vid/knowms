<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    protected $table = 'tfaqs';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'id_dataentry',
        'tDirektorat_id',
        'id_riwayat_import',
        'pertanyaan',
    ];

    /** Data Entry yang membuat FAQ */
    public function dataEntry()
    {
        return $this->belongsTo(User::class, 'id_dataentry');
    }

    /** Unit / Direktorat pemilik FAQ */
    public function direktorat()
    {
        return $this->belongsTo(Direktorat::class, 'tDirektorat_id');
    }

    /** Riwayat milestone & log validasi FAQ */
    public function validasiLogs()
    {
        return $this->hasMany(FaqValidasiLog::class, 'tFaqs_id')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc');
    }

    public function isPusatUnit(): bool
    {
        if ($this->relationLoaded('direktorat') && $this->direktorat) {
            return (bool) $this->direktorat->is_pusat;
        }
        if (empty($this->tDirektorat_id)) {
            return true;
        }
        return (int) $this->tDirektorat_id === Direktorat::pusatId();
    }

    public function getUnitNameAttribute(): string
    {
        if (!$this->relationLoaded('direktorat') && !empty($this->tDirektorat_id)) {
            $this->load('direktorat');
        }
        return $this->direktorat?->nama ?: ($this->dataEntry?->direktorat?->nama ?: 'Direktorat Akademik');
    }

    /** Versi-versi dari FAQ ini (diurutkan dari version_number tertinggi via index) */
    public function versions()
    {
        return $this->hasMany(FaqVersion::class, 'tFaqs_id')
            ->orderByDesc('version_number')
            ->orderByDesc('updated_at');
    }

    /** Versi terbaru (berdasarkan flag is_latest & version_number terindeks) */
    public function latestVersion()
    {
        return $this->hasOne(FaqVersion::class, 'tFaqs_id')
            ->where('is_latest', 1)
            ->orderByDesc('version_number');
    }

    /** Accessor untuk latest version yang selalu mengambil nomor versi tertinggi */
    public function getLatestVersionAttribute()
    {
        if ($this->relationLoaded('versions')) {
            return $this->versions
                ->sortByDesc(function ($v) {
                    return (int) ($v->version_number ?: FaqVersion::extractVersionNumber((string) $v->id));
                })
                ->first();
        }
        return $this->versions()->first();
    }

    /**
     * Scope: Filter FAQ berdasarkan status pada VERSI TERBARU.
     * Jika Draf tidak termasuk filter, evaluasi pada versi non-Draf tertinggi agar FAQ yang sudah Terbit
     * tidak hilang dari daftar/filter saat Data Entry menyimpan revisi Draf baru.
     */
    public function scopeWhereLatestVersionIn($query, array $statuses)
    {
        $includesDraft = in_array('Draf', $statuses, true);

        return $query->whereExists(function ($sub) use ($statuses, $includesDraft) {
            $sub->select(\Illuminate\Support\Facades\DB::raw(1))
                ->from('tfaqsversion as fv_latest')
                ->whereColumn('fv_latest.tFaqs_id', 'tfaqs.id')
                ->whereIn('fv_latest.status', $statuses);

            if ($includesDraft) {
                $sub->where('fv_latest.is_latest', 1);
                return;
            }

            $sub->where('fv_latest.status', '!=', 'Draf')
                ->whereNotExists(function ($newer) {
                    $newer->select(\Illuminate\Support\Facades\DB::raw(1))
                        ->from('tfaqsversion as fv_newer')
                        ->whereColumn('fv_newer.tFaqs_id', 'fv_latest.tFaqs_id')
                        ->where('fv_newer.status', '!=', 'Draf')
                        ->where(function ($tie) {
                            $tie->whereColumn('fv_newer.version_number', '>', 'fv_latest.version_number')
                                ->orWhere(function ($eq) {
                                    $eq->whereColumn('fv_newer.version_number', 'fv_latest.version_number')
                                        ->whereColumn('fv_newer.id', '>', 'fv_latest.id');
                                });
                        });
                });
        });
    }

    /**
     * Scope: Pencarian FAQ terindeks (Prefix PK untuk kode FAQ-..., FULLTEXT untuk pertanyaan >=3 huruf,
     * dan index ttag.nama untuk kata kunci; fallback LIKE hanya untuk kata pendek <3 huruf).
     */
    public function scopeSearchKeyword($query, string $rawSearch, bool $includeTags = true)
    {
        $term = trim($rawSearch);
        if ($term === '') {
            return $query;
        }

        // 1. Jika pencarian berpola kode FAQ (mis. "FAQ-001"), pakai prefix PK index
        if (preg_match('/^faq(?:-[0-9]*)?$/i', $term)) {
            return $query->where('tfaqs.id', 'like', strtoupper($term) . '%');
        }

        // 2. Ekstrak token kata (>= 3 huruf) yang dapat memakai InnoDB FULLTEXT index
        $words = preg_split('/[^\p{L}\p{N}]+/u', $term, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $ftWords = array_values(array_filter($words, fn ($w) => mb_strlen($w) >= 3));

        if (!empty($ftWords) && in_array(\Illuminate\Support\Facades\DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $booleanQuery = implode(' ', array_map(fn ($w) => '+' . $w . '*', $ftWords));

            $ftIds = \Illuminate\Support\Facades\DB::table('tfaqs')
                ->whereRaw('MATCH(pertanyaan) AGAINST(? IN BOOLEAN MODE)', [$booleanQuery])
                ->pluck('id')
                ->all();

            $tagIds = [];
            if ($includeTags) {
                $tagIds = \Illuminate\Support\Facades\DB::table('tdetail_faqs as df')
                    ->join('ttag as t', 't.id', '=', 'df.tTag_id')
                    ->where('t.nama', 'like', '%' . $term . '%')
                    ->distinct()
                    ->pluck('df.tFaqs_id')
                    ->all();
            }

            $matchedIds = array_values(array_unique(array_merge($ftIds, $tagIds)));
            if (empty($matchedIds)) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereIn('tfaqs.id', $matchedIds);
        }

        // 3. Fallback untuk kata kunci sangat pendek (< 3 huruf seperti "TA", "KP", "S1")
        return $query->where(function ($q) use ($term, $includeTags) {
            $q->where('tfaqs.id', 'like', $term . '%')
              ->orWhere('tfaqs.pertanyaan', 'like', '%' . $term . '%');
            if ($includeTags) {
                $q->orWhereHas('tags', fn ($tq) => $tq->where('nama', 'like', '%' . $term . '%'));
            }
        });
    }

    /**
     * Hitung jumlah FAQ per status versi terbaru dalam 1 query GROUP BY terindeks (opsional filter kata kunci & unit).
     *
     * @param  string[]  $statuses
     * @return array<string, int>
     */
    public static function countLatestByStatus(array $statuses, ?string $tagName = null, ?int $direktoratId = null): array
    {
        $counts = array_fill_keys($statuses, 0);
        $hasTag = ($tagName !== null && $tagName !== '' && $tagName !== 'Semua');
        $hasDir = ($direktoratId !== null && $direktoratId > 0);

        $includesDraft = in_array('Draf', $statuses, true);

        $qb = \Illuminate\Support\Facades\DB::table('tfaqsversion as fv')
            ->join('tfaqs as f', 'f.id', '=', 'fv.tFaqs_id')
            ->whereIn('fv.status', $statuses);

        if ($includesDraft) {
            $qb->where('fv.is_latest', 1);
        } else {
            $qb->where('fv.status', '!=', 'Draf')
                ->whereNotExists(function ($newer) {
                    $newer->select(\Illuminate\Support\Facades\DB::raw(1))
                        ->from('tfaqsversion as fv_newer')
                        ->whereColumn('fv_newer.tFaqs_id', 'fv.tFaqs_id')
                        ->where('fv_newer.status', '!=', 'Draf')
                        ->where(function ($tie) {
                            $tie->whereColumn('fv_newer.version_number', '>', 'fv.version_number')
                                ->orWhere(function ($eq) {
                                    $eq->whereColumn('fv_newer.version_number', 'fv.version_number')
                                        ->whereColumn('fv_newer.id', '>', 'fv.id');
                                });
                        });
                });
        }

        if ($hasDir) {
            $qb->where('f.tDirektorat_id', $direktoratId);
        }

        if ($hasTag) {
            $qb->join('tdetail_faqs as df', 'df.tFaqs_id', '=', 'fv.tFaqs_id')
               ->join('ttag as t', 't.id', '=', 'df.tTag_id')
               ->where('t.nama', $tagName);
        }

        $qb->select('fv.status', \Illuminate\Support\Facades\DB::raw('COUNT(DISTINCT fv.tFaqs_id) as total'));

        $rows = $qb->groupBy('fv.status')->pluck('total', 'status');

        foreach ($rows as $st => $cnt) {
            if (array_key_exists($st, $counts)) {
                $counts[$st] = (int) $cnt;
            }
        }

        return $counts;
    }

    /** Apakah FAQ ini sedang memiliki versi tayang (Terbit) di portal publik */
    public function hasTerbitVersion(): bool
    {
        if ($this->relationLoaded('versions')) {
            return $this->versions->contains(fn ($v) => strtolower((string) $v->status) === 'terbit');
        }
        return $this->versions()->whereIn('status', ['Terbit', 'terbit'])->exists();
    }

    /** Apakah FAQ ini sudah pernah memiliki versi valid (Diterima atau Terbit) */
    public function hasApprovedOrTerbitVersion(): bool
    {
        if ($this->relationLoaded('versions')) {
            return $this->versions->contains(fn ($v) => in_array(strtolower((string) $v->status), ['diterima', 'terbit'], true));
        }
        return $this->versions()->whereIn('status', ['Diterima', 'Terbit', 'diterima', 'terbit'])->exists();
    }

    /** Versi terbaru yang diterima atau terbit */
    public function latestApprovedVersion()
    {
        return $this->hasOne(FaqVersion::class, 'tFaqs_id')
                    ->whereIn('status', ['Diterima', 'Terbit'])
                    ->latestOfMany('updated_at');
    }

    /**
     * Ambil angka urut terbesar dari ID FAQ berformat FAQ-XXXX di database (dengan lock baris saat berada di dalam transaksi).
     */
    public static function getMaxSequenceNumber(bool $lock = false): int
    {
        $query = \Illuminate\Support\Facades\DB::table('tfaqs')->select('id');
        if ($lock || \Illuminate\Support\Facades\DB::transactionLevel() > 0) {
            $query->lockForUpdate();
        }

        $ids = $query->pluck('id');
        $maxNumber = 0;

        foreach ($ids as $id) {
            if (preg_match('/^FAQ-(\d+)$/i', trim((string) $id), $matches)) {
                $num = (int) $matches[1];
                if ($num >= 1 && $num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        return $maxNumber;
    }

    /**
     * Format angka urut menjadi kode FAQ standar (minimal 4 digit: FAQ-0001, FAQ-10000, dst.).
     */
    public static function formatSequenceId(int $number): string
    {
        return sprintf('FAQ-%04d', max(1, $number));
    }

    /**
     * Generate ID FAQ otomatis berurutan yang aman terhadap transaksi konkuren.
     */
    public static function generateNextId(int $offset = 0, bool $lock = false): string
    {
        $safeOffset = max(0, $offset);
        $shouldLock = $lock || \Illuminate\Support\Facades\DB::transactionLevel() > 0;
        $nextNumber = self::getMaxSequenceNumber($shouldLock) + 1 + $safeOffset;

        while (true) {
            $candidate = self::formatSequenceId($nextNumber);
            $existsQ = \Illuminate\Support\Facades\DB::table('tfaqs')->where('id', $candidate);
            if ($shouldLock) {
                $existsQ->lockForUpdate();
            }
            if (!$existsQ->exists()) {
                return $candidate;
            }
            $nextNumber++;
        }
    }

    /**
     * Generate ID versi berikutnya untuk FAQ ini (contoh: FAQ-0001-V1, FAQ-0001-V2).
     * Nomor versi hanya naik dari versi terakhir yang sudah valid (Diterima / Terbit).
     */
    public function generateNextVersionId(): string
    {
        $validStatuses = ['diterima', 'terbit', 'approved', 'accepted', 'disetujui', 'active', 'publish'];
        $validVersionIds = $this->relationLoaded('versions')
            ? $this->versions
                ->filter(fn ($v) => in_array(strtolower((string) $v->status), $validStatuses, true))
                ->pluck('id')
            : $this->versions()
                ->whereIn('status', ['Diterima', 'Terbit', 'approved', 'accepted', 'disetujui', 'active', 'publish'])
                ->pluck('id');

        $maxVersion = 0;

        foreach ($validVersionIds as $vid) {
            if (preg_match('/-V(\d+)$/i', (string) $vid, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxVersion) {
                    $maxVersion = $num;
                }
            }
        }

        $nextVersion = $maxVersion + 1;
        return $this->id . '-V' . $nextVersion;
    }

    /** Tag-tag yang dimiliki FAQ ini */
    public function tags()
    {
        return $this->belongsToMany(
            Tag::class,
            'tdetail_faqs',
            'tFaqs_id',
            'tTag_id'
        );
    }

    /** Log pencarian terkait FAQ ini */
    public function logPencarian()
    {
        return $this->hasMany(LogMahasiswa::class, 'tFaqs_id');
    }
}
