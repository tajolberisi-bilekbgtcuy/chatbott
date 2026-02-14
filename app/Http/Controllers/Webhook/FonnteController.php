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

class FonnteController extends Controller
{
    protected FonnteService $fonnteService;

    public function __construct(FonnteService $fonnteService)
    {
        $this->fonnteService = $fonnteService;
    }

    public function handle(Request $request)
    {
        Log::info('Fonnte Webhook:', $request->all());

        $sender = $request->input('sender');
        $message = trim($request->input('message'));

        if (!$sender || !$message) {
            return response()->json(['status' => 'error', 'message' => 'Missing sender or message']);
        }

        $employee = Employee::where('whatsapp_no', $sender)->first();

        if ($employee) {
            $this->processEmployeeMessage($employee, $message);
        } else {
            $reply = "Mohon maaf, nomor Anda tidak terdaftar dalam sistem training kami. Silakan hubungi HRD.";
            $this->fonnteService->sendMessage($sender, $reply);
        }

        return response()->json(['status' => 'success']);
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
            $reply = "Halo {$employee->name}! Selamat datang di sistem training. Balas dengan kata 'MULAI' untuk memulai training Anda.";
            $this->fonnteService->sendMessage($employee->whatsapp_no, $reply);
        }
    }

    protected function startNewTraining(Employee $employee)
    {
        $completedModuleIds = TrainingProgress::where('employee_id', $employee->id)
            ->where('status', 'completed')
            ->pluck('current_module_id');

        $nextModule = Module::whereNotIn('id', $completedModuleIds)->orderBy('id', 'asc')->first();

        if (!$nextModule) {
            $this->fonnteService->sendMessage($employee->whatsapp_no, "Selamat! Anda telah menyelesaikan semua modul training.");
            return;
        }

        $trainingProgress = TrainingProgress::create([
            'employee_id' => $employee->id,
            'current_module_id' => $nextModule->id,
            'status' => 'ongoing',
            'current_step' => 1,
        ]);

        $this->handleOngoingTraining($trainingProgress, 'MULAI'); // Pass 'MULAI' to trigger first content
    }

    protected function handleOngoingTraining(TrainingProgress $training, string $message)
    {
        $module = $training->module;
        $contents = $module->contents()->orderBy('step_order', 'asc')->get();
        $totalContentSteps = $contents->count();

        // Phase 1: Reading Module Content
        if ($training->current_step <= $totalContentSteps) {
            // On first step, any message (like "MULAI") triggers the content. Otherwise, requires "LANJUT".
            if ($training->current_step > 1 && strtoupper($message) !== 'LANJUT') {
                $this->fonnteService->sendMessage($training->employee->whatsapp_no, "Ketik 'LANJUT' untuk melanjutkan materi.");
                return;
            }

            $currentContent = $contents->get($training->current_step - 1);
            $this->sendContent($training->employee, $currentContent);

            $training->increment('current_step');

            if ($training->current_step > $totalContentSteps) {
                $reply = "Anda telah menyelesaikan materi untuk modul ini. Balas 'KUIS' untuk memulai kuis.";
                $this->fonnteService->sendMessage($training->employee->whatsapp_no, $reply);
            }

        } // Phase 2: Doing the Quiz
        else {
            $this->handleQuizPhase($training, $message);
        }
    }
    
    protected function handleQuizPhase(TrainingProgress $training, string $message)
    {
        $module = $training->module;
        $questions = $module->questions()->orderBy('id', 'asc')->get();
        $answeredQuestionIds = $training->employee->quizLogs()->whereIn('question_id', $questions->pluck('id'))->pluck('question_id');
        
        $nextQuestion = $questions->whereNotIn('id', $answeredQuestionIds)->first();

        if (!$nextQuestion) {
             // All questions answered, complete the module
            $training->update(['status' => 'completed', 'completed_at' => now()]);
            $this->fonnteService->sendMessage($training->employee->whatsapp_no, "Selamat, Anda telah menyelesaikan kuis untuk modul '{$module->name}'!\nKetik 'MULAI' untuk lanjut ke modul berikutnya.");
            return;
        }

        // If it's the start of the quiz, the message should be 'KUIS'
        if ($answeredQuestionIds->isEmpty() && strtoupper($message) !== 'KUIS') {
            $this->fonnteService->sendMessage($training->employee->whatsapp_no, "Balas 'KUIS' untuk memulai kuis.");
            return;
        }
        
        // If the user sent 'KUIS', just send the first question.
        if (strtoupper($message) === 'KUIS') {
            $this->sendFormattedQuestion($training->employee, $nextQuestion);
            return;
        }

        // Otherwise, process the message as an answer to the current question.
        $currentQuestion = $nextQuestion; // The next unanswered question is the current one.
        
        if (!in_array(strtoupper($message), ['A', 'B', 'C', 'D'])) {
            $this->fonnteService->sendMessage($training->employee->whatsapp_no, "Format jawaban tidak valid. Harap balas dengan huruf A, B, C, atau D.");
            return;
        }

        $isCorrect = (strtoupper($message) === strtoupper($currentQuestion->correct_answer));

        QuizLog::create([
            'employee_id' => $training->employee->id,
            'question_id' => $currentQuestion->id,
            'answer' => $message,
            'is_correct' => $isCorrect,
        ]);

        if ($isCorrect) {
            $training->increment('score', $currentQuestion->points);
            $this->fonnteService->sendMessage($training->employee->whatsapp_no, "Jawaban Anda benar!");
        } else {
            $feedback = $currentQuestion->explanation ?: "Jawaban yang benar adalah: {$currentQuestion->correct_answer}";
            $this->fonnteService->sendMessage($training->employee->whatsapp_no, "Jawaban Anda salah. {$feedback}");
        }

        // Find and send the very next question
        $answeredQuestionIds->push($currentQuestion->id);
        $finalNextQuestion = $questions->whereNotIn('id', $answeredQuestionIds)->first();

        if ($finalNextQuestion) {
            $this->sendFormattedQuestion($training->employee, $finalNextQuestion);
        } else {
            // This is the last question, complete the module.
            $training->update(['status' => 'completed', 'completed_at' => now()]);
            $this->fonnteService->sendMessage($training->employee->whatsapp_no, "Selamat, Anda telah menyelesaikan kuis untuk modul '{$module->name}'!\nSkor Anda: {$training->score}\n\nKetik 'MULAI' untuk lanjut ke modul berikutnya.");
        }
    }

    protected function sendContent(Employee $employee, ModuleContent $content)
    {
        $message = "Materi: {$content->module->name}\n\n";
        
        if ($content->content_type === 'text') {
            $message .= $content->body;
        } else {
            // For image, video, pdf, the body is the URL
            $message .= "Silakan buka tautan berikut: " . $content->body;
        }
        
        $message .= "\n\nKetik 'LANJUT' untuk ke materi selanjutnya.";
        $this->fonnteService->sendMessage($employee->whatsapp_no, $message);
    }
    
    protected function sendFormattedQuestion(Employee $employee, Question $question)
    {
        $options = [
            "A. {$question->option_a}",
            "B. {$question->option_b}",
            "C. {$question->option_c}",
        ];
        if ($question->option_d) {
            $options[] = "D. {$question->option_d}";
        }

        $questionText = "Kuis: {$question->module->name}\n\n";
        $questionText .= "Pertanyaan:\n{$question->question_text}\n\n";
        $questionText .= implode("\n", $options);
        $questionText .= "\n\nBalas dengan huruf jawaban Anda (A, B, C, atau D).";

        $this->fonnteService->sendMessage($employee->whatsapp_no, $questionText);
    }
}
