<?php

namespace App\Http\Controllers\SPPG;

use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\Distribution;
use App\Models\Menu;
use App\Models\MenuSchedule;
use App\Models\School;
use App\Models\SchoolFeedback;
use App\Models\StudentReview;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends BaseSppgController
{
    public function index(): View
    {
        $sppgId = $this->getSppgId();
        $today = today();

        $todaySchedule = MenuSchedule::with('menu')
            ->where('sppg_id', $sppgId)
            ->whereDate('date', $today)
            ->active()
            ->first()
            ?? MenuSchedule::with('menu')->whereDate('date', $today)->active()->first()
            ?? MenuSchedule::with('menu')->active()->latest('date')->first();

        $todayMenu = $todaySchedule?->menu ?? Menu::where('is_active', true)->first();

        $announcement = Announcement::where('sppg_id', $sppgId)
            ->latest('created_at')
            ->first()
            ?? Announcement::latest('created_at')->first();

        $distributions = $this->getDistributionsList($sppgId);
        $schools = $this->formatDistributions($distributions);
        $activities = $this->getFormattedActivities($sppgId);
        $kpis = $this->buildKpis($distributions, $sppgId);

        return view('sppg.dashboard', compact(
            'todaySchedule',
            'todayMenu',
            'announcement',
            'schools',
            'activities',
            'kpis'
        ));
    }

    /**
     * Sinkronisasi data ringkasan dashboard SPPG secara langsung dari database.
     */
    public function sync(): JsonResponse
    {
        $sppgId = $this->getSppgId();
        $distributions = $this->getDistributionsList($sppgId);

        return response()->json([
            'status' => 'success',
            'message' => 'Data distribusi dan aktivitas berhasil disinkronkan dari database.',
            'kpis' => $this->buildKpis($distributions, $sppgId),
            'schools' => $this->formatDistributions($distributions),
            'activities' => $this->getFormattedActivities($sppgId),
        ]);
    }

    /**
     * Memperbarui status pengiriman distribusi sekolah (menunggu -> dikirim -> terkirim).
     */
    public function updateDistributionStatus(Request $request, int $id): JsonResponse
    {
        $distribution = Distribution::with('school')->find($id);

        if (! $distribution) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data distribusi sekolah tidak ditemukan.',
            ], 404);
        }

        $requestedStatus = $request->input('status');
        if ($requestedStatus) {
            $dbStatus = match ($requestedStatus) {
                'terkirim', 'delivered' => 'delivered',
                'dikirim', 'in_transit' => 'in_transit',
                default => 'pending',
            };
        } else {
            $dbStatus = match ($distribution->status) {
                'pending' => 'in_transit',
                'in_transit' => 'delivered',
                default => 'delivered',
            };
        }

        $distribution->update(['status' => $dbStatus]);

        $schoolName = $distribution->school?->name ?? 'Sekolah Mitra';
        $uiStatus = match ($dbStatus) {
            'delivered' => 'terkirim',
            'in_transit' => 'dikirim',
            default => 'menunggu',
        };
        $statusLabel = match ($uiStatus) {
            'terkirim' => 'Terkirim',
            'dikirim' => 'Sedang Dikirim',
            default => 'Menunggu',
        };

        ActivityLog::create([
            'sppg_id' => $distribution->sppg_id ?: $this->getSppgId(),
            'title' => "Status distribusi diperbarui • {$schoolName}",
            'description' => "{$distribution->portion_count} porsi berstatus {$statusLabel}",
            'status' => $dbStatus === 'delivered' ? 'Delivered' : ($dbStatus === 'in_transit' ? 'In Transit' : 'Pending'),
            'created_at' => now(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => "Status distribusi {$schoolName} diperbarui menjadi {$statusLabel}.",
            'distribution_status' => $uiStatus,
            'activities' => $this->getFormattedActivities($this->getSppgId()),
        ]);
    }

    /**
     * @return Collection<int, Distribution>
     */
    private function getDistributionsList(?int $sppgId = null)
    {
        $baseQuery = fn () => Distribution::with('school')
            ->when($sppgId, fn ($q) => $q->where('sppg_id', $sppgId));

        $distributions = $baseQuery()
            ->whereDate('date', today())
            ->get();

        if ($distributions->isEmpty() && $sppgId) {
            $distributions = Distribution::with('school')
                ->whereDate('date', today())
                ->get();
        }

        if ($distributions->isEmpty()) {
            $latestDate = Distribution::when($sppgId, fn ($q) => $q->where('sppg_id', $sppgId))->max('date')
                ?? Distribution::max('date');
            if ($latestDate) {
                $distributions = Distribution::with('school')
                    ->whereDate('date', $latestDate)
                    ->get();
            }
        }

        return $distributions;
    }

    /**
     * @param  Collection<int, Distribution>  $distributions
     * @return array<string, int|string>
     */
    private function buildKpis($distributions, int $sppgId = 1): array
    {
        $totalPortions = (int) $distributions->sum('portion_count');
        $deliveredPortions = (int) $distributions->where('status', 'delivered')->sum('portion_count');

        $yesterdayPortions = (int) Distribution::when($sppgId, fn ($q) => $q->where('sppg_id', $sppgId))
            ->whereDate('date', today()->subDay())
            ->sum('portion_count');
        $portionDeltaPct = $yesterdayPortions > 0
            ? round((($totalPortions - $yesterdayPortions) / $yesterdayPortions) * 100, 1)
            : 0.0;

        $activeSchools = School::where('sppg_id', $sppgId)->where('status', 'active')->count();
        $totalSchools = School::where('sppg_id', $sppgId)->count();
        if ($totalSchools === 0) {
            $activeSchools = School::where('status', 'active')->count();
            $totalSchools = School::count();
        }
        $schoolCoveragePct = $totalSchools > 0 ? (int) round(($activeSchools / $totalSchools) * 100) : 0;

        $schoolLevels = School::when($totalSchools > 0 && School::where('sppg_id', $sppgId)->exists(), fn ($q) => $q->where('sppg_id', $sppgId))
            ->where('status', 'active')
            ->distinct()
            ->pluck('education_level')
            ->filter()
            ->implode(' & ');

        $verifiedMenusToday = MenuSchedule::where('sppg_id', $sppgId)
            ->whereDate('date', today())
            ->active()
            ->count();
        $verifiedMenus = $verifiedMenusToday > 0
            ? $verifiedMenusToday
            : Menu::where('is_active', true)->count();

        $lowStudentReviews = StudentReview::where('rating', '<=', 3)->count();
        $unrespondedSchoolFeedbacks = SchoolFeedback::where('status', 'needs_evaluation')
            ->where(function ($q) {
                $q->whereNull('kitchen_response')->orWhere('kitchen_response', '');
            })
            ->count();
        $pendingEvaluations = $lowStudentReviews + $unrespondedSchoolFeedbacks;

        return [
            'total_portions' => $totalPortions,
            'delivered_portions' => $deliveredPortions,
            'portion_delta_pct' => $portionDeltaPct,
            'yesterday_portions' => $yesterdayPortions,
            'active_schools' => $activeSchools,
            'school_coverage_pct' => $schoolCoveragePct,
            'school_levels' => $schoolLevels ?: 'Sekolah Mitra',
            'verified_menus' => $verifiedMenus,
            'total_menus' => Menu::count(),
            'pending_evaluations' => $pendingEvaluations,
        ];
    }

    /**
     * @param  Collection<int, Distribution>  $distributions
     * @return array<int, array<string, mixed>>
     */
    private function formatDistributions($distributions): array
    {
        return $distributions->map(function (Distribution $dist): array {
            $school = $dist->school;
            $etaStart = $dist->eta_start ? Carbon::parse($dist->eta_start)->format('H:i') : '09:00';
            $etaEnd = $dist->eta_end ? Carbon::parse($dist->eta_end)->format('H:i') : '09:30';
            $status = match ($dist->status) {
                'delivered' => 'terkirim',
                'in_transit' => 'dikirim',
                default => 'menunggu',
            };

            return [
                'id' => $dist->id,
                'school_id' => $dist->school_id,
                'name' => $school?->name ?? 'Sekolah Mitra',
                'npsn' => $school?->npsn ?? '-',
                'pic' => $school?->pic_name ?? 'Koordinator UKS',
                'area' => trim(($school?->city ?? 'Kota Denpasar').' / '.($school?->district ?? 'Denpasar')),
                'qty' => (int) $dist->portion_count,
                'eta' => "{$etaStart} - {$etaEnd} WITA",
                'status' => $status,
            ];
        })->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getFormattedActivities(int $sppgId): array
    {
        $logs = ActivityLog::where('sppg_id', $sppgId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        if ($logs->isEmpty()) {
            $logs = ActivityLog::orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(6)
                ->get();
        }

        return $logs->map(function (ActivityLog $log): array {
            $statusLower = strtolower((string) $log->status);
            $icon = 'task_alt';
            $tone = 'ico-green';
            $pill = ['pill-green', 'Terkirim'];

            if (str_contains($statusLower, 'transit') || str_contains($statusLower, 'proses') || str_contains($statusLower, 'dikirim')) {
                $icon = 'directions_run';
                $tone = 'ico-blue';
                $pill = ['pill-blue', 'Diproses'];
            } elseif (str_contains($statusLower, 'eval') || str_contains($statusLower, 'review')) {
                $icon = 'rate_review';
                $tone = 'ico-orange';
                $pill = ['pill-orange', 'Evaluasi Diterima'];
            } elseif (str_contains($statusLower, 'pending') || str_contains($statusLower, 'tunggu')) {
                $icon = 'schedule';
                $tone = 'ico-orange';
                $pill = ['pill-gray', 'Menunggu'];
            }

            $timeFormatted = 'Hari ini, 09:00 WITA';
            if ($log->created_at) {
                $cDate = Carbon::parse($log->created_at);
                $timeFormatted = ($cDate->isToday() ? 'Hari ini, ' : $cDate->translatedFormat('d M, ')).$cDate->format('H:i').' WITA';
            }

            return [
                'id' => $log->id,
                'icon' => $icon,
                'tone' => $tone,
                'title' => $log->title,
                'desc' => $log->description ?? '',
                'time' => $timeFormatted,
                'pill' => $pill,
            ];
        })->values()->all();
    }
}
