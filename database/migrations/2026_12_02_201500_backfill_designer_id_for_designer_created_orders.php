<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $designerIds = DB::table('users')
            ->where('role', 'designer')
            ->pluck('id')
            ->all();

        if (empty($designerIds)) {
            return;
        }

        // 1. Backfill unassigned design jobs created directly by a designer user
        $jobsCreatedByDesigners = DB::table('design_jobs')
            ->join('orders', 'design_jobs.order_id', '=', 'orders.id')
            ->whereNull('design_jobs.designer_id')
            ->whereIn('orders.user_id', $designerIds)
            ->select('design_jobs.id', 'orders.user_id')
            ->get();

        foreach ($jobsCreatedByDesigners as $row) {
            DB::table('design_jobs')
                ->where('id', $row->id)
                ->update(['designer_id' => $row->user_id]);
        }

        // 2. Backfill any remaining unassigned design jobs where a designer already uploaded an asset
        $jobsWithDesignerUploads = DB::table('design_jobs')
            ->join('design_assets', 'design_assets.design_job_id', '=', 'design_jobs.id')
            ->whereNull('design_jobs.designer_id')
            ->whereIn('design_assets.uploaded_by', $designerIds)
            ->select('design_jobs.id', 'design_assets.uploaded_by')
            ->orderByDesc('design_assets.id')
            ->get()
            ->unique('id');

        foreach ($jobsWithDesignerUploads as $row) {
            DB::table('design_jobs')
                ->where('id', $row->id)
                ->update(['designer_id' => $row->uploaded_by]);
        }
    }

    public function down(): void
    {
        // Non-destructive data backfill; nothing to roll back safely.
    }
};
