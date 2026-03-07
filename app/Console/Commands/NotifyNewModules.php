<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Models\Module;
use App\Services\FonnteService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class NotifyNewModules extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'training:notify-new-modules';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Notify employees when new training modules are available for their department.';

    /**
     * Execute the console command.
     */
    public function handle(FonnteService $fonnteService)
    {
        $this->info('Checking for new modules to announce...');

        // Find modules created in the last 24 hours
        $newModules = Module::where('created_at', '>=', now()->subHours(24))->get();

        if ($newModules->isEmpty()) {
            $this->info('No new modules found in the last 24 hours.');
            return 0;
        }

        $this->info("Found {$newModules->count()} new module(s) to announce.");

        $totalSent = 0;

        foreach ($newModules as $module) {
            // Anti-spam: skip modules already notified
            $cacheKey = "module_notified_{$module->id}";
            if (Cache::has($cacheKey)) {
                $this->warn("Module '{$module->title}' already notified. Skipping.");
                continue;
            }

            // Find target employees based on department
            $query = Employee::query();

            if ($module->department) {
                // Notify employees in the same department
                $query->where('department', $module->department);
            }
            // If department is null, it's a general module — notify all employees

            $employees = $query->get();

            if ($employees->isEmpty()) {
                $this->warn("No employees found for module '{$module->title}' (dept: {$module->department}).");
                continue;
            }

            $this->info("Notifying {$employees->count()} employee(s) about '{$module->title}'...");

            foreach ($employees as $employee) {
                if (!$employee->whatsapp_no) {
                    continue;
                }

                $departmentInfo = $module->department
                    ? "🏢 Departemen: *{$module->department}*\n"
                    : "🌐 Modul ini tersedia untuk *semua departemen*\n";

                $message = "🆕 *Modul Training Baru Tersedia!*\n\n" .
                    "Halo *{$employee->name}*! 👋\n\n" .
                    "Ada modul pelatihan baru yang tersedia untuk Anda:\n\n" .
                    "📚 *\"{$module->title}\"*\n" .
                    $departmentInfo;

                if ($module->description) {
                    $shortDesc = \Illuminate\Support\Str::limit($module->description, 150);
                    $message .= "📝 {$shortDesc}\n";
                }

                $message .= "\nKetik *MULAI* untuk langsung memulai modul ini! 🚀";

                try {
                    $fonnteService->sendMessage($employee->whatsapp_no, $message);
                    $totalSent++;
                }
                catch (\Throwable $e) {
                    Log::error("Failed to notify {$employee->name}: " . $e->getMessage());
                    $this->error("Failed to notify {$employee->name}: {$e->getMessage()}");
                }
            }

            // Mark module as notified (cache for 48 hours to be safe)
            Cache::put($cacheKey, true, now()->addHours(48));
            $this->info("✅ Module '{$module->title}' notification complete.");
        }

        $this->info("Done! Total notifications sent: {$totalSent}.");
        return 0;
    }
}
