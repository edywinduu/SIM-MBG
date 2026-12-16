<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    use HasFactory;

    protected $table = 'menus';

    public const DEFAULT_IMAGE_URL = 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=800&q=80';

    public $timestamps = false;

    // Kolom-kolom yang diizinkan untuk mass-assignment
    protected $fillable = [
        'name',
        'description',
        'category',
        'calories',
        'carbs',
        'protein',
        'fat',
        'fiber',
        'image',
        'is_active',
    ];

    // Accessor: Mengubah string lauk di 'description' menjadi array siap pakai
    public function getItemsAttribute(): array
    {
        if (empty($this->description)) {
            return [];
        }

        return array_map('trim', explode(',', $this->description));
    }

    /**
     * Accessor: Mengembalikan URL gambar menu (mendukung URL eksternal maupun path di storage public).
     */
    public function getImageUrlAttribute(): string
    {
        $image = trim((string) ($this->image ?? ''));

        if ($image === '') {
            return self::DEFAULT_IMAGE_URL;
        }

        if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://') || str_starts_with($image, '/')) {
            return $image;
        }

        $normalized = ltrim($image, '/');
        if (str_starts_with($normalized, 'storage/') || str_starts_with($normalized, 'assets/')) {
            return asset($normalized);
        }

        return asset('storage/'.$normalized);
    }

    /**
     * Accessor: Menghitung persentase makronutrisi (Protein, Karbohidrat, Lemak)
     * berdasarkan proporsi gram nutrisi di tabel menus.
     *
     * @return array{protein: int, carbs: int, fat: int}
     */
    public function getMacroPercentagesAttribute(): array
    {
        $protein = (float) ($this->protein ?? 0);
        $carbs = (float) ($this->carbs ?? 0);
        $fat = (float) ($this->fat ?? 0);
        $total = $protein + $carbs + $fat;

        if ($total <= 0) {
            return [
                'protein' => 0,
                'carbs' => 0,
                'fat' => 0,
            ];
        }

        $proteinPct = (int) round(($protein / $total) * 100);
        $carbsPct = (int) round(($carbs / $total) * 100);
        $fatPct = max(0, 100 - $proteinPct - $carbsPct);

        return [
            'protein' => $proteinPct,
            'carbs' => $carbsPct,
            'fat' => $fatPct,
        ];
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(MenuSchedule::class, 'menu_id');
    }

    public function selections(): HasMany
    {
        return $this->hasMany(MenuSelection::class, 'menu_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(StudentReview::class, 'menu_id');
    }

    public function allergens(): BelongsToMany
    {
        return $this->belongsToMany(Allergen::class, 'menu_allergens', 'menu_id', 'allergen_id')
            ->withPivot('type');
    }
}
