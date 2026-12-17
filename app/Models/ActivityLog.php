<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class ActivityLog extends Model
{
    use HasFactory;

    protected $table = 'activity_logs';

    public $timestamps = false;

    protected $fillable = [
        'sppg_id',
        'user_id',
        'title',
        'description',
        'status',
        'created_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (ActivityLog $log): void {
            if ($log->user_id === null && Auth::check()) {
                $log->user_id = Auth::id();
            }
        });
    }

    /**
     * Get the SPPG unit associated with the activity log.
     */
    public function sppgUnit(): BelongsTo
    {
        return $this->belongsTo(SppgUnit::class, 'sppg_id');
    }

    /**
     * Get the user who performed the logged action.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Accessor: Label pelaku perubahan (Admin, SPPG, Siswa) untuk ditampilkan di feed aktivitas.
     */
    public function getActorLabelAttribute(): ?string
    {
        if ($this->user) {
            $name = trim((string) ($this->user->full_name ?: $this->user->username));
            $role = strtolower((string) ($this->user->role ?? ''));

            return match ($role) {
                'admin' => $name !== '' ? "Admin ({$name})" : 'Admin',
                'sppg', 'guru' => $this->sppgUnit
                    ? "{$this->sppgUnit->code}".($name !== '' ? " ({$name})" : '')
                    : ($name !== '' ? "SPPG ({$name})" : 'SPPG'),
                'student', 'siswa' => $name !== '' ? "Siswa ({$name})" : 'Siswa',
                default => $name !== '' ? $name : $this->sppgUnit?->code,
            };
        }

        // Fallback untuk log lama sebelum kolom user_id tersedia
        $combined = strtolower(trim(($this->title ?? '').' '.($this->description ?? '')));
        if (str_contains($combined, 'oleh admin') || str_contains($combined, 'akun pengguna') || str_contains($combined, 'data siswa') || str_contains($combined, 'siswa baru ditambahkan') || str_contains($combined, 'sekolah ') || str_contains($combined, 'unit sppg')) {
            return 'Admin';
        }

        if (str_contains($combined, 'aktivasi akun siswa')) {
            return 'Siswa';
        }

        return $this->sppgUnit?->code;
    }
}
