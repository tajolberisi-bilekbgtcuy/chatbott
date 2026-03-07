<?php

use App\Http\Controllers\Webhook\FonnteController;
use Illuminate\Support\Facades\Route;

Route::match (['get', 'post'], '/webhook/fonnte', [FonnteController::class , 'handle']);

Route::get('/', function () {
    return view('welcome');
});

// Route for certificate preview (for development/testing)
Route::get('/certificate/preview', function () {
    return view('certificates.template', [
    'employeeName' => 'John Doe',
    'moduleTitle' => 'Dasar-Dasar Chatbot Training',
    'score' => 95,
    'completionDate' => '2026-02-14',
    ]);
});

Route::get('/test/fonnte', function () {
    $sender = request('sender', '6283143295974');

    $emp = App\Models\Employee::where('whatsapp_no', $sender)->first();
    if (!$emp) {
        $cleanSender = ltrim($sender, '0');
        $cleanSender = preg_replace('/^62/', '', $cleanSender);
        $emp = App\Models\Employee::where('whatsapp_no', 'LIKE', "%{$cleanSender}")->first();
    }

    $modulesCount = \App\Models\Module::count();
    $progressCount = \App\Models\TrainingProgress::where('employee_id', $emp ? $emp->id : 0)->count();
    $ongoing = \App\Models\TrainingProgress::where('employee_id', $emp ? $emp->id : 0)->where('status', 'ongoing')->first();

    $completedModuleIds = \App\Models\TrainingProgress::where('employee_id', $emp ? $emp->id : 0)
        ->where('status', 'completed')
        ->pluck('current_module_id');

    $availableModules = \App\Models\Module::whereNotIn('id', $completedModuleIds)
        ->where(function ($query) use ($emp) {
            if ($emp) {
                $query->where('department', $emp->department)
                    ->orWhereNull('department');
            }
        }
        )
            ->count();

        return [
        'sender' => $sender,
        'found_employee' => $emp ? $emp->name : null,
        'department' => $emp ? $emp->department : null,
        'modules_count' => $modulesCount,
        'available_for_this_employee' => $availableModules,
        'progress_count' => $progressCount,
        'ongoing' => $ongoing ? $ongoing->toArray() : null,
        ];    });
