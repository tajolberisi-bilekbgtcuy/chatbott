<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SendDeadlineReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-deadline-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim reminder WhatsApp untuk modul yang mendekati deadline (H-3 dan H-1)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info("Checking for modules nearing deadline...");

        $now = \Carbon\Carbon::now();
        $targetDates = [
            'H-3' => $now->copy()->addDays(3)->toDateString(),
            'H-1' => $now->copy()->addDays(1)->toDateString(),
        ];

        $modules = \App\Models\Module::whereNotNull('deadline')->get();

        foreach ($modules as $module) {
            $deadlineDate = \Carbon\Carbon::parse($module->deadline)->toDateString();

            $reminderType = null;
            if ($deadlineDate === $targetDates['H-3']) {
                $reminderType = 'H-3 (3 Hari Lagi)';
            }
            elseif ($deadlineDate === $targetDates['H-1']) {
                $reminderType = 'H-1 (BESOK Terakhir)';
            }

            if ($reminderType) {
                // Find employees who SHOULD take this module but haven't completed it
                $completedEmployeeIds = \App\Models\TrainingProgress::where('current_module_id', $module->id)
                    ->where('status', 'completed')
                    ->pluck('employee_id');

                $targetEmployees = \App\Models\Employee::whereNotIn('id', $completedEmployeeIds);
                if ($module->department) {
                    $targetEmployees->where('department', $module->department);
                }

                $employeesToNotify = $targetEmployees->get();

                if ($employeesToNotify->count() > 0) {
                    $this->info("Sending {$reminderType} reminder for Module: {$module->title} to {$employeesToNotify->count()} employees");

                    foreach ($employeesToNotify as $employee) {
                        $message = "⚠️ *PENGINGAT DEADLINE MODUL* ⚠️\n\n" .
                            "Halo {$employee->name},\n" .
                            "Modul Pelatihan *\"{$module->title}\"* akan kedaluwarsa dalam *{$reminderType}*.\n\n" .
                            "Batas waktu: " . \Carbon\Carbon::parse($module->deadline)->format('d M Y H:i') . "\n\n" .
                            "Segera buka menu `/modul` dan ketik *MULAI* untuk menyelesaikan materi sebelum terlambat!";

                        // Send WA Message via Fonnte service
                        try {
                            app(\App\Services\FonnteService::class)->sendMessage($employee->whatsapp_no, $message);
                        }
                        catch (\Exception $e) {
                            \Illuminate\Support\Facades\Log::error("Failed sending reminder to {$employee->whatsapp_no}: " . $e->getMessage());
                        }
                    }
                }
            }
        }

        $this->info("Deadline reminders check complete.");
    }
}
