<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;


class OptimizedQueueWorker extends Command
{
    protected $signature = 'queue:optimized-worker';
    protected $description = 'Run an optimized queue worker that dynamically adjusts sleep time based on job availability.';

    public function handle()
{
    try {
        Log::info("OptimizedQueueWorker started.");

        while (true) {
            Log::info("Worker loop started.");

            $availableJobs = DB::table('jobs')
                ->where('available_at', '<=', now()->timestamp)
                ->orderBy('available_at')
                ->get();

            if ($availableJobs->isNotEmpty()) {
                Log::info("Processing available jobs: " . $availableJobs->count());
                foreach ($availableJobs as $job) {
                    $this->call('queue:work', ['--once' => true]);
                    Log::info("Processed job ID: " . $job->id);
                }
                continue;
            }

            $nextJob = DB::table('jobs')
                ->where('available_at', '>', now()->timestamp)
                ->orderBy('available_at')
                ->first();

            if ($nextJob) {
                $delay = $nextJob->available_at - now()->timestamp;
                Log::info("Next job available in {$delay} seconds.");
                if ($delay > 0) {
                    sleep($delay);
                }
            } else {
                Log::info("No jobs available. Sleeping for 30 seconds...");
                sleep(30);
            }
        }
    } catch (\Throwable $e) {
        Log::error("Error in OptimizedQueueWorker: " . $e->getMessage());
    }
}
}
