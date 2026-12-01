<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Throwable;

class ActivityLog extends Model
{
    protected $table = 'tactivity_logs';
    public $timestamps = false;

    protected $fillable = [
        'id_actor',
        'actor_nama',
        'actor_role',
        'modul',
        'aksi',
        'aktivitas',
        'target_type',
        'target_id',
        'detail',
        'status_label',
        'badge_tone',
        'created_at',
    ];

    protected $casts = [
        'id_actor'   => 'integer',
        'created_at' => 'datetime',
    ];

    public const MODUL_LABELS = [
        'faq'      => 'FAQ',
        'pengguna' => 'Pengguna & Akses',
        'unit'     => 'Unit / Fakultas',
        'sistem'   => 'Pengaturan Sistem',
    ];

    public function actor()
    {
        return $this->belongsTo(User::class, 'id_actor');
    }

    /**
     * Catat jejak aktivitas sistem secara aman tanpa menggagalkan transaksi/aksi utama.
     */
    public static function record(
        string $modul,
        string $aksi,
        string $aktivitas,
        ?string $detail = null,
        ?string $targetType = null,
        ?string $targetId = null,
        ?string $statusLabel = null,
        string $badgeTone = 'neutral',
        ?int $actorId = null,
        ?string $actorNama = null,
        ?string $actorRole = null
    ): ?self {
        try {
            $user = null;
            if ($actorId === null && Auth::check()) {
                $user = Auth::user();
                $user->loadMissing('role');
                $actorId = (int) $user->id;
            } elseif ($actorId !== null && ($actorNama === null || $actorRole === null)) {
                $user = User::with('role')->find($actorId);
            }

            $resolvedName = $actorNama ?? $user?->nama ?? ($actorId ? 'Pengguna KMS' : 'Sistem KMS');
            $resolvedRole = $actorRole ?? $user?->getRoleName() ?? ($actorId ? 'Pengguna' : 'Sistem');

            return self::create([
                'id_actor'     => $actorId,
                'actor_nama'   => mb_substr(trim($resolvedName), 0, 100),
                'actor_role'   => mb_substr(trim($resolvedRole), 0, 50),
                'modul'        => mb_substr(trim($modul), 0, 30),
                'aksi'         => mb_substr(trim($aksi), 0, 40),
                'aktivitas'    => mb_substr(trim($aktivitas), 0, 120),
                'target_type'  => $targetType !== null ? mb_substr(trim($targetType), 0, 40) : null,
                'target_id'    => $targetId !== null ? mb_substr(trim($targetId), 0, 50) : null,
                'detail'       => $detail,
                'status_label' => $statusLabel !== null ? mb_substr(trim($statusLabel), 0, 60) : null,
                'badge_tone'   => mb_substr(trim($badgeTone), 0, 20),
                'created_at'   => now(),
            ]);
        } catch (Throwable $e) {
            return null;
        }
    }

    public function getModulLabelAttribute(): string
    {
        return self::MODUL_LABELS[$this->modul] ?? ucfirst((string) $this->modul);
    }

    public function getBadgeClassAttribute(): string
    {
        return match ($this->badge_tone) {
            'terbit'   => 'badge-status-terbit',
            'validasi' => 'badge-status-validasi',
            'selesai'  => 'badge-status-selesai',
            'revisi'   => 'badge-status-revisi',
            'danger'   => 'badge-status-danger',
            default    => 'badge-status-neutral',
        };
    }
}
