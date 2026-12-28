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

    /**
     * Hasil evaluasi alergi terakhir terhadap siswa tertentu (non-persisted).
     *
     * @var array{
     *     has_allergy_conflict: bool,
     *     has_allergy_warning: bool,
     *     student_has_allergies: bool,
     *     conflict_allergens: array<int, string>,
     *     contains_allergens: array<int, string>,
     *     free_from_allergens: array<int, string>,
     *     allergy_status: string,
     *     allergy_warning_message: ?string
     * }|null
     */
    protected ?array $evaluatedAllergyStatus = null;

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

    public function containsAllergens(): BelongsToMany
    {
        return $this->allergens()->wherePivot('type', 'contains');
    }

    public function freeFromAllergens(): BelongsToMany
    {
        return $this->allergens()->wherePivot('type', 'free_from');
    }

    /**
     * Mengevaluasi kecocokan alergen menu terhadap profil alergi siswa.
     *
     * @return array{
     *     has_allergy_conflict: bool,
     *     has_allergy_warning: bool,
     *     student_has_allergies: bool,
     *     conflict_allergens: array<int, string>,
     *     contains_allergens: array<int, string>,
     *     free_from_allergens: array<int, string>,
     *     allergy_status: string,
     *     allergy_warning_message: ?string
     * }
     */
    public function evaluateAllergyForStudent(?Student $student): array
    {
        $this->loadMissing('allergens');

        $containsAllergens = [];
        $freeFromAllergens = [];

        foreach ($this->allergens as $allergen) {
            $type = $allergen->pivot?->type;
            if ($type === 'free_from') {
                $freeFromAllergens[] = $allergen->name;
            } elseif ($type === 'contains') {
                $containsAllergens[] = $allergen->name;
            }
        }

        $containsAllergens = array_values(array_unique($containsAllergens));
        $freeFromAllergens = array_values(array_unique($freeFromAllergens));

        $studentAllergies = $student
            ? ($student->relationLoaded('allergies') ? $student->allergies : $student->allergies()->get())
            : collect();

        $studentHasAllergies = $studentAllergies->isNotEmpty();
        $studentAllergenIds = $studentAllergies->pluck('id')->all();
        $studentAllergenNamesLower = $studentAllergies
            ->map(fn (Allergen $allergen): string => mb_strtolower(trim((string) $allergen->name)))
            ->filter()
            ->all();

        $conflictAllergens = [];
        if ($studentHasAllergies) {
            foreach ($this->allergens as $allergen) {
                if ($allergen->pivot?->type !== 'contains') {
                    continue;
                }

                $nameLower = mb_strtolower(trim((string) $allergen->name));
                if (
                    in_array($allergen->id, $studentAllergenIds, true)
                    || in_array($nameLower, $studentAllergenNamesLower, true)
                ) {
                    $conflictAllergens[] = $allergen->name;
                }
            }
        }

        $conflictAllergens = array_values(array_unique($conflictAllergens));
        $hasConflict = ! empty($conflictAllergens);

        $allergyStatus = $hasConflict
            ? 'warning'
            : ($studentHasAllergies ? 'safe' : 'neutral');

        $warningMessage = $hasConflict
            ? 'Peringatan Alergi: Mengandung '.implode(', ', $conflictAllergens).'.'
            : null;

        $this->evaluatedAllergyStatus = [
            'has_allergy_conflict' => $hasConflict,
            'has_allergy_warning' => $hasConflict,
            'student_has_allergies' => $studentHasAllergies,
            'conflict_allergens' => $conflictAllergens,
            'contains_allergens' => $containsAllergens,
            'free_from_allergens' => $freeFromAllergens,
            'allergy_status' => $allergyStatus,
            'allergy_warning_message' => $warningMessage,
        ];

        return $this->evaluatedAllergyStatus;
    }

    public function getHasAllergyConflictAttribute(): bool
    {
        return (bool) ($this->evaluatedAllergyStatus['has_allergy_conflict'] ?? false);
    }

    public function getHasAllergyWarningAttribute(): bool
    {
        return (bool) ($this->evaluatedAllergyStatus['has_allergy_warning'] ?? false);
    }

    public function getStudentHasAllergiesAttribute(): bool
    {
        return (bool) ($this->evaluatedAllergyStatus['student_has_allergies'] ?? false);
    }

    /**
     * @return array<int, string>
     */
    public function getConflictAllergensAttribute(): array
    {
        return $this->evaluatedAllergyStatus['conflict_allergens'] ?? [];
    }

    /**
     * @return array<int, string>
     */
    public function getContainsAllergensAttribute(): array
    {
        if ($this->evaluatedAllergyStatus !== null) {
            return $this->evaluatedAllergyStatus['contains_allergens'];
        }

        $this->loadMissing('allergens');

        return $this->allergens
            ->filter(fn (Allergen $allergen): bool => $allergen->pivot?->type === 'contains')
            ->pluck('name')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public function getFreeFromAllergensAttribute(): array
    {
        if ($this->evaluatedAllergyStatus !== null) {
            return $this->evaluatedAllergyStatus['free_from_allergens'];
        }

        $this->loadMissing('allergens');

        return $this->allergens
            ->filter(fn (Allergen $allergen): bool => $allergen->pivot?->type === 'free_from')
            ->pluck('name')
            ->unique()
            ->values()
            ->all();
    }

    public function getAllergyStatusAttribute(): string
    {
        return $this->evaluatedAllergyStatus['allergy_status'] ?? 'neutral';
    }

    public function getAllergyWarningMessageAttribute(): ?string
    {
        return $this->evaluatedAllergyStatus['allergy_warning_message'] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    public function getAllergyEvaluationAttribute(): array
    {
        return $this->evaluatedAllergyStatus ?? $this->evaluateAllergyForStudent(null);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = parent::toArray();

        if ($this->evaluatedAllergyStatus !== null) {
            return array_merge($data, $this->evaluatedAllergyStatus);
        }

        return $data;
    }
}
