<?php

namespace App\Console\Commands;

use App\Models\SppgUnit;
use App\Services\DefaultMenuAssignmentService;
use Carbon\Carbon;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('sppg:assign-default-menus {--date= : Tanggal target (YYYY-MM-DD)}')]
#[Description('Menetapkan menu default SPPG untuk siswa yang belum memilih setelah batas waktu cut-off')]
class AssignDefaultMenusCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(DefaultMenuAssignmentService $assignmentService): int
    {
        $dateOption = $this->option('date');

        if (is_string($dateOption) && trim($dateOption) !== '') {
            $targetDate = Carbon::parse($dateOption)->startOfDay();
            $totalAssigned = 0;

            foreach (SppgUnit::pluck('id') as $sppgId) {
                $totalAssigned += $assignmentService->assignForSppgAndDate((int) $sppgId, $targetDate);
            }

            $this->info("Berhasil menetapkan menu default untuk {$totalAssigned} siswa pada {$targetDate->toDateString()}.");

            return self::SUCCESS;
        }

        $totalAssigned = $assignmentService->assignAllDue();
        $this->info("Berhasil menetapkan menu default untuk {$totalAssigned} siswa.");

        return self::SUCCESS;
    }
}
