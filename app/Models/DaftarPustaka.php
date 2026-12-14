<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DaftarPustaka extends Model
{
    protected $table = 'tdaftarpustaka';
    public $timestamps = false;

    protected $fillable = [
        'judul',
        'tDirektorat_id',
        'link',
        'upload',
    ];

    /** Unit / Direktorat pembuat sumber pustaka */
    public function direktorat()
    {
        return $this->belongsTo(Direktorat::class, 'tDirektorat_id');
    }

    /** Versi FAQ yang menggunakan pustaka ini */
    public function faqVersions()
    {
        return $this->hasMany(FaqVersion::class, 'tDaftarPustakas_id');
    }

    /**
     * Scope ringkas tanpa menarik isi biner MEDIUMBLOB ke memori PHP (hanya flag 1/NULL pada kolom upload).
     */
    public function scopeSummary($query)
    {
        $cols = ['tdaftarpustaka.id', 'tdaftarpustaka.link'];
        try {
            if (\Illuminate\Support\Facades\Schema::hasColumn('tdaftarpustaka', 'judul')) {
                $cols[] = 'tdaftarpustaka.judul';
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('tdaftarpustaka', 'tDirektorat_id')) {
                $cols[] = 'tdaftarpustaka.tDirektorat_id';
            }
        } catch (\Throwable $e) {
            $cols[] = 'tdaftarpustaka.judul';
        }

        return $query->select($cols)
            ->selectRaw('CASE WHEN tdaftarpustaka.upload IS NOT NULL AND LENGTH(tdaftarpustaka.upload) > 0 THEN 1 ELSE NULL END as upload');
    }

    /**
     * Validator Admik & Super Admin dapat mengubah/menghapus semua sumber pustaka;
     * staf unit hanya dapat mengubah/menghapus sumber pustaka yang dibuat oleh unitnya sendiri.
     */
    public function canBeModifiedBy(?User $user): bool
    {
        if (!$user) {
            return false;
        }
        if ($user->isAdmin() || $user->isValidatorAdmik()) {
            return true;
        }
        $ownerDirId = (int) ($this->tDirektorat_id ?: Direktorat::pusatId());
        return $ownerDirId === $user->getEffectiveDirektoratId();
    }

    public static function hasUnitColumn(): bool
    {
        try {
            return \Illuminate\Support\Facades\Schema::hasColumn('tdaftarpustaka', 'tDirektorat_id');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** Judul sumber pustaka yang ditampilkan pada tabel & pilihan */
    public function getJudulTampilAttribute(): string
    {
        if (!empty($this->judul)) {
            return (string) $this->judul;
        }
        return (string) ($this->link ?: ('Sumber Pustaka ' . $this->id));
    }

    /** Apakah pustaka ini merupakan file dokumen yang diunggah (memiliki isi BLOB) */
    public function isUploadedFile(): bool
    {
        return !empty($this->upload);
    }

    /** Normalisasi tautan eksternal: tambahkan https:// bila user tidak mengetikkan skema */
    public static function normalizeLink(?string $raw): ?string
    {
        $val = trim((string) $raw);
        if ($val === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $val)) {
            return $val;
        }
        if (str_contains($val, '.') && !str_contains($val, ' ')) {
            return 'https://' . ltrim($val, '/');
        }
        return $val;
    }

    /** URL siap buka untuk dokumen (BLOB route) maupun tautan eksternal */
    public function getResolvedUrlAttribute(): string
    {
        if (!empty($this->upload)) {
            return route('pustaka.lihat', $this->id);
        }
        $normalized = self::normalizeLink($this->link);
        if ($normalized && filter_var($normalized, FILTER_VALIDATE_URL)) {
            return $normalized;
        }
        return '';
    }

    /** Seluruh sumber pustaka otomatis bersifat Publik (dapat dilihat mahasiswa) */
    public function isPublic(): bool
    {
        return true;
    }

    /** Label tipe standar (Publik) */
    public function getVisibilityLabelAttribute(): string
    {
        return 'Publik';
    }

    /**
     * Pastikan tabel tdaftarpustaka memiliki kolom judul, tDirektorat_id, dan link VARCHAR(500),
     * serta menghapus kolom type lama jika masih ada.
     */
    public static function ensurePublicPrivateEnum(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            if (\Illuminate\Support\Facades\Cache::store('file')->get('kms_schema_daftarpustaka_v3')) {
                return;
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('tdaftarpustaka')) {
                if (!\Illuminate\Support\Facades\Schema::hasColumn('tdaftarpustaka', 'judul')) {
                    \Illuminate\Support\Facades\Schema::table('tdaftarpustaka', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->string('judul', 100)->nullable();
                    });
                    \Illuminate\Support\Facades\DB::statement("UPDATE tdaftarpustaka SET judul = link WHERE judul IS NULL OR judul = ''");
                }

                if (!\Illuminate\Support\Facades\Schema::hasColumn('tdaftarpustaka', 'tDirektorat_id')) {
                    \Illuminate\Support\Facades\Schema::table('tdaftarpustaka', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->integer('tDirektorat_id')->nullable();
                    });
                    \Illuminate\Support\Facades\DB::table('tdaftarpustaka')->whereNull('tDirektorat_id')->update([
                        'tDirektorat_id' => Direktorat::pusatId(),
                    ]);
                }

                if (in_array(\Illuminate\Support\Facades\DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                    $linkCol = \Illuminate\Support\Facades\DB::selectOne("SHOW COLUMNS FROM tdaftarpustaka LIKE 'link'");
                    if ($linkCol && isset($linkCol->Type) && !str_contains(strtolower((string) $linkCol->Type), '500')) {
                        \Illuminate\Support\Facades\DB::statement("ALTER TABLE tdaftarpustaka MODIFY link VARCHAR(500) NULL");
                    }

                    $col = \Illuminate\Support\Facades\DB::selectOne("SHOW COLUMNS FROM tdaftarpustaka LIKE 'type'");
                    if ($col) {
                        \Illuminate\Support\Facades\DB::statement("ALTER TABLE tdaftarpustaka DROP COLUMN type");
                    }
                }
            }

            \Illuminate\Support\Facades\Cache::store('file')->forever('kms_schema_daftarpustaka_v3', true);
        } catch (\Throwable $e) {
            // Abaikan jika tabel belum ada
        }
    }
}
