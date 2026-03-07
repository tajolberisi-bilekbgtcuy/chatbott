<?php

namespace App\Console\Commands;

use App\Models\TrainingProgress;
use App\Services\FonnteService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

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

        $sent = 0;
        $skipped = 0;

        foreach ($delinquentProgresses as $progress) {
            $employee = $progress->employee;
            $module = $progress->module;

            if (!$employee || !$employee->whatsapp_no) {
                $this->warn("Skipping reminder for employee ID: {$progress->employee_id} due to missing data.");
                $skipped++;
                continue;
            }

            // Anti-spam: skip if already reminded in last 24 hours
            $cacheKey = "reminder_sent_{$employee->id}_{$progress->id}";
            if (Cache::has($cacheKey)) {
                $this->warn("Skipping {$employee->name} — already reminded within 24 hours.");
                $skipped++;
                continue;
            }

            $daysSinceUpdate = Carbon::parse($progress->updated_at)->diffInDays(now());

            $message = "⏰ *Pengingat Training*\n\n" .
                "Halo *{$employee->name}*! 👋\n\n" .
                "Kami melihat Anda belum melanjutkan training untuk modul:\n" .
                "📚 *\"{$module->title}\"*\n" .
                "📍 Terakhir aktif pada langkah ke-{$progress->current_step}\n" .
                "⏳ Sudah *{$daysSinceUpdate} hari* sejak aktivitas terakhir.\n\n" .
                "Yuk, lanjutkan training Anda! Ketik *LANJUT* atau *KUIS* untuk melanjutkan. 💪";

            $fonnteService->sendMessage($employee->whatsapp_no, $message);

            // Mark as reminded for 24 hours
            Cache::put($cacheKey, true, now()->addHours(24));

            $this->info("✅ Reminder sent to {$employee->name} for module '{$module->title}'.");
            $sent++;
        }

        $this->info("Done! Sent: {$sent}, Skipped: {$skipped}.");
        return 0;
    }
}
