<?php

namespace App\Jobs;

use App\Models\ScheduleItem;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RunScheduleJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $schedule_id;

    public function __construct($schedule_id)
    {
        $this->schedule_id = $schedule_id;
    }

    public function handle()
    {
        $scheduleItems = ScheduleItem::where('schedule_id', $this->schedule_id)
            ->where('status', 'pending')
            ->orderBy('execute_at')
            ->get();

        foreach ($scheduleItems as $item) {
            $delay = now()->diffInSeconds($item->execute_at, false);
            $delay = max(0, $delay); // Ensure delay is non-negative

            Log::info("Dispatching job for schedule item {$item->id} with delay {$delay} seconds.");

            // Dispatch the job
            ExecuteScheduleItemJob::dispatch($item)->delay($delay);

            // Retrieve the job ID from the database
            $jobId = DB::table('jobs')
                ->where('payload', 'like', '%' . $item->id . '%') // Match the payload with the schedule item ID
                ->orderBy('id', 'desc')
                ->value('id');

            if ($jobId) {
                $item->update(['job_id' => $jobId]);
                Log::info("Job ID {$jobId} assigned to schedule item {$item->id}.");
            } else {
                Log::warning("Failed to retrieve job ID for schedule item {$item->id}.");
            }
        }
    }
}
