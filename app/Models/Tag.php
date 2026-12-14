<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tag extends Model
{
    protected $table = 'ttag';

    protected $fillable = ['nama', 'tDirektorat_id'];

    /** Unit / Direktorat pembuat kata kunci */
    public function direktorat()
    {
        return $this->belongsTo(Direktorat::class, 'tDirektorat_id');
    }

    /** FAQ yang memiliki tag ini */
    public function faqs()
    {
        return $this->belongsToMany(
            Faq::class,
            'tdetail_faqs',
            'tTag_id',
            'tFaqs_id'
        );
    }

    /**
     * Validator Admik & Super Admin dapat mengubah/menghapus semua kata kunci;
     * staf unit hanya dapat mengubah/menghapus kata kunci yang dibuat oleh unitnya sendiri.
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
            return \Illuminate\Support\Facades\Schema::hasColumn('ttag', 'tDirektorat_id');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function ensureUnitOwnershipColumn(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            if (\Illuminate\Support\Facades\Cache::store('file')->get('kms_schema_ttag_unit_v1')) {
                return;
            }
            if (\Illuminate\Support\Facades\Schema::hasTable('ttag') && !\Illuminate\Support\Facades\Schema::hasColumn('ttag', 'tDirektorat_id')) {
                \Illuminate\Support\Facades\Schema::table('ttag', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->integer('tDirektorat_id')->nullable();
                });
                \Illuminate\Support\Facades\DB::table('ttag')->whereNull('tDirektorat_id')->update([
                    'tDirektorat_id' => Direktorat::pusatId(),
                ]);
            }
            \Illuminate\Support\Facades\Cache::store('file')->forever('kms_schema_ttag_unit_v1', true);
        } catch (\Throwable $e) {
            // Abaikan bila tabel belum siap
        }
    }
}
