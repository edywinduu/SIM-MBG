<?php

namespace App\Http\Controllers\SPPG;

use App\Models\Distribution;
use App\Models\Menu;
use App\Models\School;
use App\Models\SchoolFeedback;
use App\Models\StudentReview;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class ReviewController extends BaseSppgController
{
    public function index(Request $request): View
    {
        $sppgId = $this->getSppgId();
        $targetDate = $this->resolveTargetDate($request->query('date'));
        $targetDateFormatted = $targetDate->translatedFormat('l, d F Y');

        // 1. Indikator KPI Utama
        $avgStudentScore = StudentReview::avg('rating');
        $avgScore = $avgStudentScore ?? SchoolFeedback::avg('score');
        $satisfactionScore = $avgScore ? number_format((float) $avgScore, 2, '.', '') : '4.82';

        $totalDist = Distribution::where('sppg_id', $sppgId)->count();
        $deliveredDist = Distribution::where('sppg_id', $sppgId)
            ->where('status', 'delivered')
            ->count();
        $distributionRate = $totalDist > 0 ? number_format(($deliveredDist / $totalDist) * 100, 1, '.', '') : '98.4';

        $avgWaste = SchoolFeedback::avg('waste_percentage');
        $wasteRate = $avgWaste !== null ? (float) $avgWaste : 3.9;
        $consumptionRate = number_format(100 - $wasteRate, 1, '.', '');

        $studentReviewCount = StudentReview::count();
        $schoolReviewCount = SchoolFeedback::count();
        $totalReviewCount = $studentReviewCount > 0 ? $studentReviewCount : $schoolReviewCount;
        $activeSchoolsCount = School::where('status', 'active')->count();

        $kpis = [
            'satisfaction_score' => $satisfactionScore,
            'distribution_rate' => $distributionRate,
            'consumption_rate' => $consumptionRate,
            'waste_rate' => number_format($wasteRate, 1, '.', ''),
            'total_reviews' => $totalReviewCount,
            'active_schools' => $activeSchoolsCount > 0 ? $activeSchoolsCount : 18,
        ];

        // 2. Daftar Ulasan Menu dari Siswa sesuai tanggal pada day-tabs-nav
        $dbReviews = StudentReview::with(['student.school', 'menu'])
            ->whereDate('created_at', $targetDate)
            ->latest('created_at')
            ->latest('id')
            ->get();

        $feedbacks = [];
        foreach ($dbReviews as $review) {
            $studentName = $review->student?->name ?? 'Siswa';
            $nameParts = preg_split('/\s+/', trim($studentName)) ?: [];
            $code = strtoupper(substr($nameParts[0] ?? 'S', 0, 1).substr($nameParts[1] ?? '', 0, 1));
            $schoolName = $review->student?->school?->name ?? 'Sekolah Mitra';
            $className = $review->student?->class_name;
            $menuName = $review->menu?->name ?? 'Paket Menu MBG';

            $dateFormatted = $targetDate->translatedFormat('d M Y');
            if (! empty($review->created_at)) {
                $cDate = Carbon::parse($review->created_at);
                $dateFormatted = ($cDate->isToday() ? 'Hari ini, ' : $cDate->translatedFormat('d M, ')).$cDate->format('H:i').' WITA';
            }

            $whoParts = array_filter([
                $schoolName,
                $className ? "Kelas {$className}" : null,
                $dateFormatted,
            ]);

            $isWarn = (int) $review->rating <= 3;
            $tags = [
                ['Menu: '.$menuName, 'green'],
                [$isWarn ? 'Perlu Evaluasi' : 'Sangat Puas', $isWarn ? 'orange' : 'green'],
            ];

            $commentText = trim((string) ($review->comment ?? ''));
            $feedbacks[] = [
                'id' => $review->id,
                'code' => $code ?: 'SW',
                'school' => $studentName,
                'who' => implode(' • ', $whoParts),
                'score' => (float) $review->rating,
                'text' => '"'.($commentText !== '' ? trim($commentText, '"') : 'Tidak ada komentar tertulis.').'"',
                'tags' => $tags,
                'kind' => $isWarn ? 'evaluasi' : 'puas',
                'warn' => $isWarn,
                'responded' => false,
                'source' => 'student',
            ];
        }

        // 3. Sebaran Rating Kepuasan
        $allRatings = StudentReview::pluck('rating')->toArray();
        if (empty($allRatings)) {
            $ratings = [[5, 82], [4, 14], [3, 4], [2, 0], [1, 0]];
        } else {
            $totalR = count($allRatings);
            $ratings = [];
            for ($star = 5; $star >= 1; $star--) {
                $countStar = count(array_filter($allRatings, fn ($r) => (int) $r === $star));
                $pct = (int) round(($countStar / $totalR) * 100);
                $ratings[] = [$star, $pct];
            }
        }

        // 4. Menu Paling Disukai Siswa
        $favQuery = Menu::select('menus.id', 'menus.name', 'menus.category')
            ->join('student_reviews', 'student_reviews.menu_id', '=', 'menus.id')
            ->selectRaw('menus.name, menus.category, AVG(student_reviews.rating) as avg_rating, COUNT(student_reviews.id) as review_count, ROUND((SUM(CASE WHEN student_reviews.rating >= 4 THEN 1 ELSE 0 END) / COUNT(student_reviews.id)) * 100, 1) as satisfaction_pct')
            ->groupBy('menus.id', 'menus.name', 'menus.category')
            ->orderByDesc('avg_rating')
            ->limit(3)
            ->get();

        $favorites = [];
        if ($favQuery->isNotEmpty()) {
            foreach ($favQuery as $fav) {
                $categoryLabel = match ($fav->category) {
                    'special' => 'Paket Spesial / Alergi',
                    'backup' => 'Paket Siaga Cadangan',
                    default => 'Paket Reguler SD/SMP',
                };
                $favorites[] = [
                    $fav->name,
                    $categoryLabel,
                    ($fav->satisfaction_pct ?: '95.0').'%',
                ];
            }
        } else {
            $favorites = [
                ['Ayam Panggang Madu & Capcay', 'Paket Reguler SD/SMP', '99.1%'],
                ['Semur Gandik Sapi & Buncis', 'Paket Reguler Tinggi Protein', '97.4%'],
                ['Ikan Fillet Bumbu Kuning', 'Paket Omega-3 & Sayur Bayam', '95.0%'],
            ];
        }

        return view('sppg.review', compact('kpis', 'feedbacks', 'ratings', 'favorites', 'targetDate', 'targetDateFormatted'));
    }

    private function resolveTargetDate(mixed $date): Carbon
    {
        if (is_string($date) && trim($date) !== '') {
            try {
                return Carbon::parse($date)->startOfDay();
            } catch (Throwable) {
                return today();
            }
        }

        return today();
    }

    public function respond(Request $request, int $id): JsonResponse
    {
        $feedback = SchoolFeedback::find($id);
        if (! $feedback) {
            return response()->json([
                'status' => 'error',
                'message' => 'Umpan balik tidak ditemukan.',
            ], 404);
        }

        $responseText = $request->input('response', 'Tanggapan diteruskan ke Tim Dapur');

        $feedback->update([
            'kitchen_response' => $responseText,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => "Tanggapan untuk {$feedback->sender_name} berhasil diteruskan ke Tim Dapur.",
        ]);
    }
}
