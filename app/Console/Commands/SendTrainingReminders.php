<?php

namespace App\Console\Commands;

use App\Models\TrainingProgress;
use App\Services\FonnteService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class SendTrainingReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'training:send-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send reminders to employees who have not completed their ongoing training.';

    /**
     * Execute the console command.
     */
    public function handle(FonnteService $fonnteService)
    {
        $this->info('Checking for employees to remind...');

        // Define the threshold, e.g., 3 days ago.
        $threshold = Carbon::now()->subDays(3);

        // Find ongoing trainings that have not been updated since the threshold.
        $delinquentProgresses = TrainingProgress::with(['employee', 'module'])
            ->where('status', 'ongoing')
            ->where('updated_at', '<', $threshold)
            ->get();

        if ($delinquentProgresses->isEmpty()) {
            $this->info('No employees to remind. All are up-to-date.');
            return 0;
        }

        $this->info("Found {$delinquentProgresses->count()} employee(s) to remind.");

        foreach ($delinquentProgresses as $progress) {
            $employee = $progress->employee;
            $module = $progress->module;

            if (!$employee || !$employee->whatsapp_no) {
                $this->warn("Skipping reminder for employee ID: {$progress->employee_id} due to missing data.");
                continue;
            }

            $message = "Halo {$employee->name}, kami melihat Anda belum menyelesaikan training untuk modul '{$module->title}'.\n\nYuk, selesaikan trainingmu dengan melanjutkan percakapan ini!";

            $fonnteService->sendMessage($employee->whatsapp_no, $message);

            $this->info("Reminder sent to {$employee->name} for module '{$module->title}'.");
        }

        $this->info('All reminders have been sent successfully.');
        return 0;
    }
}
