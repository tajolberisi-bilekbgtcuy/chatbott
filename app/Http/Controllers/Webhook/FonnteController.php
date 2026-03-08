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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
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

            $messageId = $request->input('id');
            $sender = $request->input('sender');
            $message = trim((string)$request->input('message'));

            if (!$sender || !$message) {
                return response()->json(['status' => 'ignored'], 200);
            }

            // Prevent duplicate processing
            if ($messageId) {
                if (Cache::has("fonnte_msg_{$messageId}")) {
                    return response()->json(['status' => 'duplicate'], 200);
                }
                Cache::put("fonnte_msg_{$messageId}", true, now()->addMinutes(10));
            }

            $employee = Employee::where('whatsapp_no', $sender)->first();

            if ($employee) {
                $this->processEmployeeMessage($employee, $message);
            }
            else {
                $this->safeSend($sender,
                    "Mohon maaf, nomor Anda tidak terdaftar dalam sistem training kami. Silakan hubungi HRD."
                );
            }

            return response()->json(['status' => 'success'], 200);

        }
        catch (\Throwable $e) {

            Log::error('Webhook Error: ' . $e->getMessage());
            Log::error($e->getTraceAsString());

            return response()->json(['status' => 'error'], 200);
        }
    }

    protected function processEmployeeMessage(Employee $employee, string $message)
    {
        $messageUpper = strtoupper($message);

        // Handle Global Interactive Commands
        if (str_starts_with($messageUpper, '/')) {
            $this->handleSlashCommands($employee, $message);
            return;
        }

        $ongoingTraining = TrainingProgress::where('employee_id', $employee->id)
            ->where('status', 'ongoing')
            ->first();

        if ($ongoingTraining) {
            $this->handleOngoingTraining($ongoingTraining, $message);
        }
        elseif ($messageUpper === 'MULAI') {
            $this->startNewTraining($employee);
        }
        else {
            // Welcome message for new users or unrecognized commands
            $this->safeSend(
                $employee->whatsapp_no,
                "Halo *{$employee->name}*! 👋 Selamat datang di Pusat Pelatihan Chatbot.\n\n" .
                "Jika Anda baru pertama kali menggunakan sistem ini, silakan ketik *MULAI* untuk memulai modul pertama Anda.\n\n" .
                "Atau ketik */menu* untuk melihat daftar perintah bantuan lainnya."
            );
        }
    }

    protected function handleSlashCommands(Employee $employee, string $message)
    {
        $parts = preg_split('/\s+/', trim($message), 2);
        $command = strtoupper($parts[0]);
        $param = isset($parts[1]) ? trim($parts[1]) : '';

        switch ($command) {
            case '/MENU':
            case '/HELP':
                $this->safeSend(
                    $employee->whatsapp_no,
                    "🤖 *Daftar Perintah Bot Pelatihan*\n\n" .
                    "Berikut adalah perintah yang bisa Anda gunakan kapan saja:\n" .
                    "- *MULAI* : Memulai atau melanjutkan pelatihan.\n" .
                    "- */modul* : Melihat status modul yang belum selesai.\n" .
                    "- */profile* : Melihat informasi akun & skor Anda.\n" .
                    "- */ranking* : Melihat leaderboard top 10 karyawan.\n" .
                    "- */tanya <pertanyaan>* : Bertanya ke AI mengenai materi modul.\n" .
                    "- */sertifikat* : Mengunduh sertifikat modul yang telah diselesaikan.\n" .
                    "- */menu* : Menampilkan menu bantuan ini."
                );
                break;

            case '/PROFILE':
                $score = TrainingProgress::where('employee_id', $employee->id)->sum('score');
                $completedCount = TrainingProgress::where('employee_id', $employee->id)->where('status', 'completed')->count();

                $this->safeSend(
                    $employee->whatsapp_no,
                    "👤 *Profil Karyawan*\n\n" .
                    "Nama: {$employee->name}\n" .
                    "NIK: {$employee->employee_id_number}\n" .
                    "Departemen: {$employee->department}\n" .
                    "Modul Selesai: {$completedCount} Seri\n" .
                    "Total Skor Kuis: *{$score} Poin*\n\n" .
                    "Ketik *MULAI* untuk lanjut belajar!"
                );
                break;

            case '/MODUL':
                $ongoingTraining = TrainingProgress::where('employee_id', $employee->id)
                    ->where('status', 'ongoing')
                    ->first();

                if ($ongoingTraining && $ongoingTraining->module) {
                    $this->safeSend(
                        $employee->whatsapp_no,
                        "📚 *Status Modul Anda*\n\n" .
                        "Anda sedang mempelajari modul:\n" .
                        "*\"{$ongoingTraining->module->title}\"*\n" .
                        "(Langkah ke-{$ongoingTraining->current_step})\n\n" .
                        "Silakan ketik *LANJUT* atau balas *KUIS* jika Anda sudah di akhir materi."
                    );
                }
                else {
                    $completedModuleIds = TrainingProgress::where('employee_id', $employee->id)
                        ->where('status', 'completed')
                        ->pluck('current_module_id');

                    $pendingModules = Module::whereNotIn('id', $completedModuleIds)
                        ->where(function ($query) use ($employee) {
                        $query->where('department', $employee->department)
                            ->orWhereNull('department');
                    })
                        ->orderBy('order_priority')
                        ->get();

                    if ($pendingModules->count() > 0) {
                        $messageStr = "📚 *Status Modul Anda*\n\nTidak ada modul yang sedang dipelajari saat ini.\nAnda masih memiliki *{$pendingModules->count()}* modul tertunda untuk diselesaikan:\n\n";

                        $count = 1;
                        foreach ($pendingModules->take(5) as $mod) {
                            $deadlineInfo = "";
                            if ($mod->deadline) {
                                $isOverdue = \Carbon\Carbon::parse($mod->deadline)->isPast();
                                $deadlineStr = \Carbon\Carbon::parse($mod->deadline)->format('d M Y');
                                $deadlineInfo = $isOverdue ? "*(🚨 Kedaluwarsa: $deadlineStr)*" : "_(Batas Waktu: $deadlineStr)_";
                            }
                            $messageStr .= "{$count}. {$mod->title} {$deadlineInfo}\n";
                            $count++;
                        }

                        if ($pendingModules->count() > 5) {
                            $messageStr .= "...\n(Dan " . ($pendingModules->count() - 5) . " modul lainnya)\n";
                        }

                        $messageStr .= "\nSilakan ketik *MULAI* untuk lanjut ke modul berikutnya.";

                        $this->safeSend($employee->whatsapp_no, $messageStr);
                    }
                    else {
                        $this->safeSend(
                            $employee->whatsapp_no,
                            "📚 *Status Modul Anda*\n\n" .
                            "Luar biasa! Tidak ada modul yang sedang dipelajari dan Anda telah menyelesaikan semua kewajiban modul pelatihan Anda. 🎉"
                        );
                    }
                }
                break;

            case '/SERTIFICATE':
            case '/SERTIFIKAT':
                $completedTrainings = TrainingProgress::with('module')
                    ->where('employee_id', $employee->id)
                    ->where('status', 'completed')
                    ->get();

                if ($completedTrainings->isEmpty()) {
                    $this->safeSend(
                        $employee->whatsapp_no,
                        "🎓 *Sertifikat Anda*\n\n" .
                        "Anda belum menyelesaiakan modul pelatihan apapun. Silakan selesaikan modul terlebih dahulu untuk mendapatkan sertifikat."
                    );
                }
                else {
                    $messageStr = "🎓 *Sertifikat Anda*\n\nBerikut adalah tautan sertifikat dari modul yang telah Anda selesaikan:\n\n";
                    foreach ($completedTrainings as $index => $training) {
                        $num = $index + 1;
                        $title = $training->module ? $training->module->title : "Modul #{$training->current_module_id}";

                        if (!$training->certificate_path) {
                            try {
                                \App\Jobs\GenerateCertificateJob::dispatchSync($training->id);
                                // Re-fetch to guarantee we get the newly saved path from the Job
                                $training = TrainingProgress::find($training->id);
                            }
                            catch (\Exception $e) {
                                \Illuminate\Support\Facades\Log::error("Manual gen failed: " . $e->getMessage());
                            }
                        }

                        if ($training && $training->certificate_path) {
                            $publicUrl = rtrim(config('app.url'), '/') . '/storage/' . $training->certificate_path;
                            $messageStr .= "{$num}. *{$title}*\n{$publicUrl}\n\n";
                        }
                        else {
                            $messageStr .= "{$num}. *{$title}*\n[Sertifikat sedang diproses, ketik /sertifikat lagi nanti]\n\n";
                        }
                    }

                    $this->safeSend($employee->whatsapp_no, $messageStr);
                }
                break;

            case '/RANKING':
            case '/LEADERBOARD':
                $this->handleRankingCommand($employee);
                break;

            case '/ULANG':
                $this->handleUlangCommand($employee, $param);
                break;

            case '/ULASAN':
                $this->handleUlasanCommand($employee, $param);
                break;

            case '/TANYA':
                $this->handleTanyaCommand($employee, $param);
                break;

            default:
                $this->safeSend(
                    $employee->whatsapp_no,
                    "Perintah tidak dikenali. Ketik */menu* untuk melihat daftar perintah yang valid."
                );
                break;
        }
    }

    protected function startNewTraining(Employee $employee)
    {
        $completedModuleIds = TrainingProgress::where('employee_id', $employee->id)
            ->where('status', 'completed')
            ->pluck('current_module_id');

        // Fetch modules that are specifically for this employee's department, or general (null)
        $nextModule = Module::whereNotIn('id', $completedModuleIds)
            ->where(function ($query) use ($employee) {
            $query->where('department', $employee->department)
                ->orWhereNull('department');
        })
            // Only fetch modules where deadline is null OR deadline is in the future
            ->where(function ($query) {
            $query->whereNull('deadline')
                ->orWhere('deadline', '>=', now());
        })
            ->orderBy('order_priority')
            ->orderBy('id')
            ->first();

        if (!$nextModule) {

            // Check if there are modules remaining but overdue
            $overdueModulesCount = Module::whereNotIn('id', $completedModuleIds)
                ->where(function ($query) use ($employee) {
                $query->where('department', $employee->department)
                    ->orWhereNull('department');
            })
                ->whereNotNull('deadline')
                ->where('deadline', '<', now())
                ->count();

            if ($overdueModulesCount > 0) {
                $this->safeSend(
                    $employee->whatsapp_no,
                    "⚠️ *Informasi Modul*\n\nAnda tidak bisa mengklaim modul lagi karena modul yang tersisa telah melewati batas waktu (deadline). Silakan hubungi Admin HRD Anda."
                );
            }
            else {
                $this->safeSend(
                    $employee->whatsapp_no,
                    "Selamat! Anda telah menyelesaikan semua modul training."
                );
            }
            return;
        }

        $trainingProgress = TrainingProgress::create([
            'employee_id' => $employee->id,
            'current_module_id' => $nextModule->id,
            'status' => 'ongoing',
            'current_step' => 1,
            'score' => 0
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

        // Check if there's a PDF file on the module itself (the main file)
        if ($training->current_step === 1 && $module->pdf_file) {
            $localFilePath = \Illuminate\Support\Facades\Storage::disk('public')->path($module->pdf_file);
            $whatsappFilename = "Materi_" . str_replace(' ', '_', $module->title) . ".pdf";

            $this->safeSend(
                $training->employee->whatsapp_no,
                "📚 *MODUL: {$module->title}*\n\nBerikut adalah materi utama modul ini. Silakan unduh dan pelajari materi PDF di atas.\n\nKetik *LANJUT* jika sudah selesai membaca.",
                $localFilePath,
                $whatsappFilename
            );
            $training->increment('current_step');
            return;
        }

        // If employee has already reached the end of the content reading phase, forward the message to the Quiz Handler immediately
        if ($training->current_step > $totalSteps + ($module->pdf_file ? 1 : 0)) {
            $this->handleQuizPhase($training, $message);
            return;
        }

        // We are still in the content reading phase.
        // If not the first step (or if we just sent the main PDF), we expect 'LANJUT'
        $expectedStepStart = ($module->pdf_file ? 2 : 1);
        if ($training->current_step > $expectedStepStart && strtoupper($message) !== 'LANJUT') {
            $this->safeSend(
                $training->employee->whatsapp_no,
                "Ketik 'LANJUT' untuk melanjutkan materi."
            );
            return;
        }

        $contentIndex = $training->current_step - ($module->pdf_file ? 2 : 1);
        $content = $contents->get($contentIndex);

        if ($content) {
            $this->sendContent($training->employee, $content);
            $training->increment('current_step');
        }

        // If clicking next just pushed us past the final content step, invite to Quiz
        if ($training->current_step > $totalSteps + ($module->pdf_file ? 1 : 0)) {
            $this->safeSend(
                $training->employee->whatsapp_no,
                "Anda telah menyelesaikan materi. Balas *KUIS* untuk memulai kuis."
            );
        }
    }

    protected function handleQuizPhase(TrainingProgress $training, string $message)
    {
        $module = $training->module;
        if (!$module)
            return;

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

            // Dispatch certificate generation job
            GenerateCertificateJob::dispatch($training->id);

            $this->safeSend(
                $training->employee->whatsapp_no,
                "Selamat! Modul '{$module->title}' selesai.\nSkor Anda: {$training->score}\n\n" .
                "Bagaimana tanggapan Anda tentang modul ini? Kirimkan ulasan dengan format:\n" .
                "*/ulasan <1-5> <komentar>*, contoh: */ulasan 5 Sangat mudah dipahami*\n\n" .
                "Ketik *MULAI* jika ingin lanjut ke modul berikutnya."
            );

            return;
        }

        if ($answered->isEmpty() && strtoupper($message) !== 'KUIS' && !in_array(strtoupper($message), ['A', 'B', 'C', 'D'])) {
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

        if (!in_array(strtoupper($message), ['A', 'B', 'C', 'D'])) {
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
            'submitted_answer' => $message,
            'is_correct' => $isCorrect,
        ]);

        $feedback = $isCorrect ? "Jawaban Anda benar! ✅" : "Jawaban salah. ❌ Jawaban benar: {$nextQuestion->correct_answer}";

        if ($nextQuestion->explanation) {
            $feedback .= "\n\nPenjelasan: {$nextQuestion->explanation}";
        }

        if ($isCorrect) {
            $training->increment('score', $nextQuestion->points ?? 0);
        }

        $this->safeSend($training->employee->whatsapp_no, $feedback);

        $this->handleQuizPhase($training, 'KUIS');
    }

    protected function sendContent(Employee $employee, ModuleContent $content)
    {
        $message = "Materi: {$content->module->title}\n\n";
        $url = '';

        if ($content->content_type === 'text') {
            $message .= $content->body;
        }
        elseif (in_array($content->content_type, ['image', 'pdf', 'video'])) {
            $url = $content->body; // Assuming body contains the full URL
            $message .= "Silakan pelajari materi di atas.";
        }
        else {
            $message .= "Silakan buka: {$content->body}";
        }

        $message .= "\n\nKetik 'LANJUT' untuk lanjut.";

        $this->safeSend($employee->whatsapp_no, $message, $url);
    }

    protected function sendFormattedQuestion(Employee $employee, Question $question)
    {
        $message = "Kuis: {$question->module->title}\n\n";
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

    protected function handleTanyaCommand(Employee $employee, string $question)
    {
        if (empty($question)) {
            $this->safeSend(
                $employee->whatsapp_no,
                "❌ Format salah.\nKetik pertanyaan Anda setelah perintah.\nContoh: */tanya Apa yang dimaksud dengan keselamatan kerja?*"
            );
            return;
        }

        $ongoingTraining = TrainingProgress::with('module')
            ->where('employee_id', $employee->id)
            ->where('status', 'ongoing')
            ->first();

        if (!$ongoingTraining || !$ongoingTraining->module) {
            $this->safeSend(
                $employee->whatsapp_no,
                "❌ Anda harus sedang mempelajari sebuah modul (status *ongoing*) untuk bisa bertanya kepada AI."
            );
            return;
        }

        $cacheKey = "tanya_limit_{$employee->id}";
        $askCount = Cache::increment($cacheKey);

        if ($askCount === 1) {
            Cache::put($cacheKey, 1, now()->addHour());
        }
        elseif ($askCount > 5) {
            $this->safeSend(
                $employee->whatsapp_no,
                "⏳ Batas pertanyaan AI Anda telah tercapai (maksimal 5 kali per jam). Silakan coba lagi nanti."
            );
            return;
        }

        try {
            $this->safeSend($employee->whatsapp_no, "🤖 *Sedang memproses...* Saya membaca materi modul Anda untuk menjawab pertanyaan.");

            $contents = $ongoingTraining->module->contents()->orderBy('step_order')->get();
            $textParts = [];
            $textParts[] = "Judul Modul: " . $ongoingTraining->module->title;
            $textParts[] = "Deskripsi: " . $ongoingTraining->module->description;

            foreach ($contents as $content) {
                if ($content->content_type === 'text') {
                    $textParts[] = "Bab: " . $content->title . "\nIsi: " . $content->body;
                }
            }

            $materialContext = implode("\n\n---\n\n", $textParts);

            $gemini = app(\App\Services\GeminiService::class);
            $answer = $gemini->answerQuestion($question, $materialContext);

            $this->safeSend($employee->whatsapp_no, "🤖 *AI Menjawab:*\n\n" . $answer);

        }
        catch (\Exception $e) {
            Log::error('handleTanyaCommand Error: ' . $e->getMessage());
            $this->safeSend(
                $employee->whatsapp_no,
                "Mohon maaf, terjadi kesalahan sistem saat memproses pertanyaan Anda."
            );
        }
    }

    protected function handleUlangCommand(Employee $employee, string $param)
    {
        $completedTrainings = TrainingProgress::with('module')
            ->where('employee_id', $employee->id)
            ->where('status', 'completed')
            ->get();

        if ($completedTrainings->isEmpty()) {
            $this->safeSend(
                $employee->whatsapp_no,
                "Anda belum menyelesaikan modul apapun yang bisa diulang."
            );
            return;
        }

        // List menu condition
        if (empty($param)) {
            $messageStr = "🔄 *Daftar Modul Selesai (Remidi)*\n\nSilakan pilih modul yang ingin Anda pelajari ulang:\n\n";
            foreach ($completedTrainings as $index => $training) {
                $num = $index + 1;
                $title = $training->module ? $training->module->title : "Modul #{$training->current_module_id}";
                $score = $training->score;

                $messageStr .= "{$num}. *{$title}* (Skor: {$score})\n";
                $messageStr .= "👉 Ketik: */ulang {$training->module->id}*\n\n";
            }
            $messageStr .= "Catatan: Mengulang modul akan mengatur ulang skor saat ini (skor terbaik tetap tersimpan dalam sistem).";

            $this->safeSend($employee->whatsapp_no, $messageStr);
            return;
        }

        // Process module reset
        $moduleId = preg_replace('/[^0-9]/', '', $param);
        if (empty($moduleId)) {
            $this->safeSend($employee->whatsapp_no, "❌ ID Modul tidak valid.");
            return;
        }

        $trainingToUlang = TrainingProgress::where('employee_id', $employee->id)
            ->where('current_module_id', $moduleId)
            ->where('status', 'completed')
            ->first();

        if (!$trainingToUlang) {
            $this->safeSend($employee->whatsapp_no, "❌ Modul tidak ditemukan atau belum diselesaikan.");
            return;
        }

        // Handle attempt tracking and reset properties
        $currentAttempt = $trainingToUlang->attempt_count ?? 1;
        $currentBest = max((int)$trainingToUlang->best_score, (int)$trainingToUlang->score);

        $trainingToUlang->update([
            'status' => 'ongoing',
            'current_step' => 1,
            'score' => 0,
            'best_score' => $currentBest,
            'attempt_count' => $currentAttempt + 1,
        ]);

        $this->safeSend(
            $employee->whatsapp_no,
            "🔄 Membuka ulang modul *{$trainingToUlang->module->title}*... (Percobaan ke-" . ($currentAttempt + 1) . ").\n\nKetik *LANJUT* untuk mulai."
        );
    }

    protected function handleUlasanCommand(Employee $employee, string $param)
    {
        $parts = preg_split('/\s+/', trim($param), 2);

        $rating = $parts[0] ?? '';
        $comment = $parts[1] ?? '';

        if (!is_numeric($rating) || $rating < 1 || $rating > 5) {
            $this->safeSend($employee->whatsapp_no, "❌ Format salah.\nKetik perintah dengan format: `/ulasan <1-5> <komentar>`\nContoh: */ulasan 5 Modul ini sangat jelas*");
            return;
        }

        $latestTraining = TrainingProgress::where('employee_id', $employee->id)
            ->where('status', 'completed')
            ->orderBy('completed_at', 'desc')
            ->first();

        if (!$latestTraining) {
            $this->safeSend($employee->whatsapp_no, "❌ Anda belum menyelesaikan modul apapun untuk diulas.");
            return;
        }

        $existingFeedback = \App\Models\ModuleFeedback::where('employee_id', $employee->id)
            ->where('module_id', $latestTraining->current_module_id)
            ->first();

        if ($existingFeedback) {
            $this->safeSend($employee->whatsapp_no, "Anda sudah memberikan ulasan untuk modul *{$latestTraining->module->title}*.");
            return;
        }

        \App\Models\ModuleFeedback::create([
            'employee_id' => $employee->id,
            'module_id' => $latestTraining->current_module_id,
            'rating' => (int)$rating,
            'comment' => trim($comment)
        ]);

        $this->safeSend($employee->whatsapp_no, "Terima kasih! 🙏 Ulasan Anda (⭐️ {$rating}/5) untuk modul *" . $latestTraining->module->title . "* berhasil disimpan.");
    }

    protected function handleRankingCommand(Employee $employee)
    {
        // Global leaderboard: top 10 by total score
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

        if ($leaderboard->isEmpty()) {
            $this->safeSend(
                $employee->whatsapp_no,
                "🏆 *Leaderboard*\n\nBelum ada data ranking. Jadilah yang pertama menyelesaikan modul!"
            );
            return;
        }

        $medals = ['🥇', '🥈', '🥉'];
        $message = "🏆 *Leaderboard Top 10 Karyawan*\n";
        $message .= "━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

        foreach ($leaderboard as $index => $entry) {
            $rank = $index + 1;
            $icon = $medals[$index] ?? "*{$rank}.*";
            $isYou = ($entry->id === $employee->id) ? ' ← Anda' : '';
            $message .= "{$icon} *{$entry->name}*{$isYou}\n";
            $message .= "    📊 {$entry->total_score} poin | 📚 {$entry->modules_completed} modul\n\n";
        }

        // Find current employee's rank if not in top 10
        $employeeInTop = $leaderboard->firstWhere('id', $employee->id);

        if (!$employeeInTop) {
            $myRank = DB::table(
                DB::raw('(SELECT employee_id, SUM(score) as total_score FROM training_progress WHERE status = "completed" GROUP BY employee_id ORDER BY total_score DESC) as ranked')
            )
                ->select(DB::raw('COUNT(*) + 1 as rank'))
                ->where('total_score', '>', function ($query) use ($employee) {
                $query->select(DB::raw('COALESCE(SUM(score), 0)'))
                    ->from('training_progress')
                    ->where('employee_id', $employee->id)
                    ->where('status', 'completed');
            })
                ->first();

            $myScore = TrainingProgress::where('employee_id', $employee->id)
                ->where('status', 'completed')
                ->sum('score');

            $myModules = TrainingProgress::where('employee_id', $employee->id)
                ->where('status', 'completed')
                ->count();

            $message .= "━━━━━━━━━━━━━━━━━━━━━━━━\n";
            $message .= "📍 *Posisi Anda: #{$myRank->rank}*\n";
            $message .= "    📊 {$myScore} poin | 📚 {$myModules} modul\n";
        }

        $message .= "\nTerus belajar untuk naik peringkat! 💪";

        $this->safeSend($employee->whatsapp_no, $message);
    }

    protected function safeSend(string $to, string $message, string $fileOrUrl = '', string $filename = '')
    {
        try {
            $this->fonnteService->sendMessage($to, $message, $fileOrUrl, $filename);
        }
        catch (\Throwable $e) {
            Log::error('SendMessage Error: ' . $e->getMessage());
        }
    }
}
