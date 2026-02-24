<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Module;
use App\Models\ModuleContent;
use App\Models\Question;
use App\Models\QuizLog;
use App\Models\TrainingProgress;
use App\Services\FonnteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Jobs\GenerateCertificateJob;

class FonnteController extends Controller
{
    protected FonnteService $fonnteService;

    public function __construct(FonnteService $fonnteService)
    {
        $this->fonnteService = $fonnteService;
    }

    public function handle(Request $request)
    {
        try {

            Log::info('Fonnte Webhook:', $request->all());

            $sender  = $request->input('sender');
            $message = trim((string) $request->input('message'));

            if (!$sender || !$message) {
                return response()->json(['status' => 'ignored'], 200);
            }

            $employee = Employee::where('whatsapp_no', $sender)->first();

            if ($employee) {
                $this->processEmployeeMessage($employee, $message);
            } else {
                $this->safeSend($sender, 
                    "Mohon maaf, nomor Anda tidak terdaftar dalam sistem training kami. Silakan hubungi HRD."
                );
            }

            return response()->json(['status' => 'success'], 200);

        } catch (\Throwable $e) {

            Log::error('Webhook Error: '.$e->getMessage());
            Log::error($e->getTraceAsString());

            return response()->json(['status' => 'error'], 200);
        }
    }

    protected function processEmployeeMessage(Employee $employee, string $message)
    {
        $ongoingTraining = TrainingProgress::where('employee_id', $employee->id)
            ->where('status', 'ongoing')
            ->first();

        if ($ongoingTraining) {
            $this->handleOngoingTraining($ongoingTraining, $message);
        } elseif (strtoupper($message) === 'MULAI') {
            $this->startNewTraining($employee);
        } else {
            $this->safeSend(
                $employee->whatsapp_no,
                "Halo {$employee->name}! Balas dengan kata 'MULAI' untuk memulai training Anda."
            );
        }
    }

    protected function startNewTraining(Employee $employee)
    {
        $completedModuleIds = TrainingProgress::where('employee_id', $employee->id)
            ->where('status', 'completed')
            ->pluck('current_module_id');

        $nextModule = Module::whereNotIn('id', $completedModuleIds)
            ->orderBy('id')
            ->first();

        if (!$nextModule) {
            $this->safeSend(
                $employee->whatsapp_no,
                "Selamat! Anda telah menyelesaikan semua modul training."
            );
            return;
        }

        $trainingProgress = TrainingProgress::create([
            'employee_id'       => $employee->id,
            'current_module_id' => $nextModule->id,
            'status'            => 'ongoing',
            'current_step'      => 1,
            'score'             => 0
        ]);

        $this->handleOngoingTraining($trainingProgress, 'MULAI');
    }

    protected function handleOngoingTraining(TrainingProgress $training, string $message)
    {
        $module = $training->module;

        if (!$module) {
            return;
        }

        $contents = $module->contents()->orderBy('step_order')->get();
        $totalSteps = $contents->count();

        if ($training->current_step <= $totalSteps) {

            if ($training->current_step > 1 && strtoupper($message) !== 'LANJUT') {
                $this->safeSend(
                    $training->employee->whatsapp_no,
                    "Ketik 'LANJUT' untuk melanjutkan materi."
                );
                return;
            }

            $content = $contents->get($training->current_step - 1);

            if ($content) {
                $this->sendContent($training->employee, $content);
                $training->increment('current_step');
            }

            if ($training->current_step > $totalSteps) {
                $this->safeSend(
                    $training->employee->whatsapp_no,
                    "Anda telah menyelesaikan materi. Balas 'KUIS' untuk memulai kuis."
                );
            }

        } else {
            $this->handleQuizPhase($training, $message);
        }
    }

    protected function handleQuizPhase(TrainingProgress $training, string $message)
    {
        $module = $training->module;
        if (!$module) return;

        $questions = $module->questions()->orderBy('id')->get();

        $answered = QuizLog::where('employee_id', $training->employee->id)
            ->whereIn('question_id', $questions->pluck('id'))
            ->pluck('question_id');

        $nextQuestion = $questions->whereNotIn('id', $answered)->first();

        if (!$nextQuestion) {

            $training->update([
                'status' => 'completed',
                'completed_at' => now()
            ]);

            // Optional (aktifkan kalau queue sudah siap)
            // GenerateCertificateJob::dispatch($training->id);

            $this->safeSend(
                $training->employee->whatsapp_no,
                "Selamat! Modul '{$module->name}' selesai.\nSkor Anda: {$training->score}\n\nKetik 'MULAI' untuk modul berikutnya."
            );

            return;
        }

        if ($answered->isEmpty() && strtoupper($message) !== 'KUIS') {
            $this->safeSend(
                $training->employee->whatsapp_no,
                "Balas 'KUIS' untuk memulai kuis."
            );
            return;
        }

        if (strtoupper($message) === 'KUIS') {
            $this->sendFormattedQuestion($training->employee, $nextQuestion);
            return;
        }

        if (!in_array(strtoupper($message), ['A','B','C','D'])) {
            $this->safeSend(
                $training->employee->whatsapp_no,
                "Jawaban tidak valid. Balas A, B, C, atau D."
            );
            return;
        }

        $isCorrect = strtoupper($message) === strtoupper($nextQuestion->correct_answer);

        QuizLog::create([
            'employee_id' => $training->employee->id,
            'question_id' => $nextQuestion->id,
            'answer'      => $message,
            'is_correct'  => $isCorrect,
        ]);

        if ($isCorrect) {
            $training->increment('score', $nextQuestion->points ?? 0);
            $this->safeSend($training->employee->whatsapp_no, "Jawaban Anda benar!");
        } else {
            $this->safeSend(
                $training->employee->whatsapp_no,
                "Jawaban salah. Jawaban benar: {$nextQuestion->correct_answer}"
            );
        }

        $this->handleQuizPhase($training, 'KUIS');
    }

    protected function sendContent(Employee $employee, ModuleContent $content)
    {
        $message = "Materi: {$content->module->name}\n\n";

        if ($content->content_type === 'text') {
            $message .= $content->body;
        } else {
            $message .= "Silakan buka: {$content->body}";
        }

        $message .= "\n\nKetik 'LANJUT' untuk lanjut.";

        $this->safeSend($employee->whatsapp_no, $message);
    }

    protected function sendFormattedQuestion(Employee $employee, Question $question)
    {
        $message = "Kuis: {$question->module->name}\n\n";
        $message .= "{$question->question_text}\n\n";
        $message .= "A. {$question->option_a}\n";
        $message .= "B. {$question->option_b}\n";
        $message .= "C. {$question->option_c}\n";

        if ($question->option_d) {
            $message .= "D. {$question->option_d}\n";
        }

        $message .= "\nBalas A, B, C, atau D.";

        $this->safeSend($employee->whatsapp_no, $message);
    }

    protected function safeSend(string $to, string $message)
    {
        try {
            $this->fonnteService->sendMessage($to, $message);
        } catch (\Throwable $e) {
            Log::error('SendMessage Error: '.$e->getMessage());
        }
    }
}
