<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class MenuSchedule extends Model
{
    use HasFactory;

    public const int MAX_ACTIVE_MENUS_PER_DAY = 3;

    protected $table = 'menu_schedules';

    public $timestamps = false;

    protected $fillable = [
        'menu_id',
        'sppg_id',
        'date',
        'cycle',
        'cutoff_time',
        'is_active',
        'is_default',
    ];

    protected $casts = [
        'date' => 'date',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $schedule): void {
            $isActive = $schedule->is_active ?? true;

            if (! $isActive) {
                return;
            }

            $activeCount = static::query()
                ->where('sppg_id', $schedule->sppg_id)
                ->whereDate('date', $schedule->date)
                ->where('is_active', true)
                ->when($schedule->exists, fn (Builder $query) => $query->where('id', '!=', $schedule->id))
                ->count();

            if ($activeCount >= self::MAX_ACTIVE_MENUS_PER_DAY) {
                throw ValidationException::withMessages([
                    'menu_id' => ['Maksimal hanya '.self::MAX_ACTIVE_MENUS_PER_DAY.' menu aktif yang dapat dijadwalkan pada tanggal yang sama.'],
                ]);
            }
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeDefault(Builder $query): Builder
    {
        return $query->where('is_default', true);
    }

    public function cutoffDateTime(): Carbon
    {
        $cutoff = trim((string) ($this->cutoff_time ?: '20:00:00'));

        return Carbon::parse($this->date)
            ->startOfDay()
            ->subDay()
            ->setTimeFromTimeString($cutoff);
    }

    public function isCutoffPassed(?Carbon $now = null): bool
    {
        $current = $now ?? now();

        return $current->gte($this->cutoffDateTime());
    }

    public function scopeToday($query)
    {
        return $query->whereDate('date', today());
    }

    public function scopeTargetDate($query, $date)
    {
        return $query->whereDate('date', $date);
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'menu_id');
    }

    public function sppgUnit(): BelongsTo
    {
        return $this->belongsTo(SppgUnit::class, 'sppg_id');
    }

    public function selections(): HasMany
    {
        return $this->hasMany(MenuSelection::class, 'schedule_id');
    }
}
