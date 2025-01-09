<?php

use Illuminate\Support\Facades\Artisan;
use App\Models\ScheduleItem;


// Test Command: Check pending jobs
Artisan::command('jobs:pending', function () {
    $pendingJobs = ScheduleItem::where('status', 'pending')->count();
    $this->info("There are {$pendingJobs} pending schedule items.");
})->purpose('Count pending jobs in the schedule items table');

// Test Command: Start the optimized queue worker
Artisan::command('queue:start-optimized-worker', function () {
    $this->call('queue:optimized-worker');
})->purpose('Start the optimized queue worker');
