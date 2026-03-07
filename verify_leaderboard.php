<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Models\Employee;
use App\Models\TrainingProgress;

echo "=== Phase 2 Leaderboard Verification ===\n\n";

$empCount = Employee::count();
$completedCount = TrainingProgress::where('status', 'completed')->count();
echo "Employees: {$empCount}\n";
echo "Completed trainings: {$completedCount}\n\n";

// Test 1: Leaderboard query
echo "--- Test 1: Leaderboard Query ---\n";
try {
    $leaderboard = DB::table('training_progress')
        ->join('employees', 'training_progress.employee_id', '=', 'employees.id')
        ->where('training_progress.status', 'completed')
        ->select(
        'employees.id',
        'employees.name',
        'employees.department',
        DB::raw('SUM(training_progress.score) as total_score'),
        DB::raw('COUNT(training_progress.id) as modules_completed')
    )
        ->groupBy('employees.id', 'employees.name', 'employees.department')
        ->orderByDesc('total_score')
        ->limit(10)
        ->get();
    echo "OK! Results: " . $leaderboard->count() . "\n";
    foreach ($leaderboard as $e) {
        echo "  {$e->name}: {$e->total_score} pts (type of id: " . gettype($e->id) . ")\n";
    }
    if ($leaderboard->isEmpty())
        echo "  (empty - expected, no completed trainings)\n";
}
catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

// Test 2: Widget query
echo "\n--- Test 2: Widget Query ---\n";
try {
    $widget = Employee::query()
        ->select(
        'employees.*',
        DB::raw('COALESCE(SUM(training_progress.score), 0) as total_score'),
        DB::raw('COUNT(CASE WHEN training_progress.status = "completed" THEN 1 END) as modules_completed')
    )
        ->leftJoin('training_progress', function ($join) {
        $join->on('employees.id', '=', 'training_progress.employee_id')
            ->where('training_progress.status', '=', 'completed');
    })
        ->groupBy('employees.id')
        ->orderByDesc('total_score')
        ->get();
    echo "OK! Results: " . $widget->count() . "\n";
    foreach ($widget as $e) {
        echo "  {$e->name}: {$e->total_score} pts, {$e->modules_completed} modules\n";
    }
}
catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

// Test 3: Rank sub-query
echo "\n--- Test 3: Rank Sub-Query ---\n";
$first = Employee::first();
if ($first) {
    try {
        $myRank = DB::table(
            DB::raw('(SELECT employee_id, SUM(score) as total_score FROM training_progress WHERE status = "completed" GROUP BY employee_id ORDER BY total_score DESC) as ranked')
        )
            ->select(DB::raw('COUNT(*) + 1 as `rank`'))
            ->where('total_score', '>', function ($query) use ($first) {
            $query->select(DB::raw('COALESCE(SUM(score), 0)'))
                ->from('training_progress')
                ->where('employee_id', $first->id)
                ->where('status', 'completed');
        })
            ->first();
        echo "OK! {$first->name} rank: #{$myRank->rank}\n";
    }
    catch (\Exception $e) {
        echo "ERROR: " . $e->getMessage() . "\n";
    }
}

echo "\n=== All tests done ===\n";
