<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\SppgUnit;

abstract class BaseAdminController extends Controller
{
    /**
     * Mencatat log aktivitas admin apabila tersedia unit SPPG yang valid.
     */
    protected function recordActivity(?int $sppgId, string $title, string $description, string $status = 'Terverifikasi'): void
    {
        $resolvedSppgId = $sppgId ?: SppgUnit::query()->value('id');

        if (! $resolvedSppgId) {
            return;
        }

        ActivityLog::create([
            'sppg_id' => $resolvedSppgId,
            'title' => $title,
            'description' => $description,
            'status' => $status,
            'created_at' => now(),
        ]);
    }
}
