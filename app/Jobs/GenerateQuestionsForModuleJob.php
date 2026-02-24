<?php

namespace App\Jobs;

use App\Models\Module;
use App\Models\Question;
use App\Services\GeminiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;

class GenerateQuestionsForModuleJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The ID of the module to generate questions for.
     *
     * @var int
     */
    public int $moduleId;

    /**
     * Create a new job instance.
     */
    public function __construct(int $moduleId)
    {
        $this->moduleId = $moduleId;
    }

    /**
     * Execute the job.
     */
    public function handle(GeminiService $geminiService): void
    {
        Log::info("Starting question generation job for module ID: {$this->moduleId}");

        $module = Module::with('contents')->find($this->moduleId);

        if (!$module) {
            Log::error("Module with ID {$this->moduleId} not found.");
            return;
        }

        // Collect material from:
        // 1. Module Description
        // 2. PDF File (if exists)
        // 3. All Module Contents that are of type 'text'
        $materials = [];
        
        if (!empty($module->description)) {
            $materials[] = "Module Overview:\n" . $module->description;
        }

        // --- PDF Extraction ---
        if (!empty($module->pdf_file)) {
            try {
                // Cek di disk 'local' (private) dan 'public' agar lebih aman
                $disk = Storage::disk('local')->exists($module->pdf_file) ? 'local' : 'public';
                
                if (Storage::disk($disk)->exists($module->pdf_file)) {
                    $pdfPath = Storage::disk($disk)->path($module->pdf_file);
                    $parser = new Parser();
                    $pdf = $parser->parseFile($pdfPath);
                    $pdfText = $pdf->getText();
                    
                    if (!empty(trim($pdfText))) {
                        $materials[] = "Materi dari PDF:\n" . $pdfText;
                        Log::info("Successfully extracted text from PDF for module ID: {$this->moduleId} using disk: {$disk}");
                    }
                } else {
                    Log::warning("PDF file not found in both local and public storage for module ID: {$this->moduleId}", [
                        'path' => $module->pdf_file
                    ]);
                }
            } catch (\Exception $e) {
                Log::error("Failed to extract text from PDF for module ID: {$this->moduleId}", [
                    'error' => $e->getMessage()
                ]);
            }
        }

        foreach ($module->contents as $content) {
            if ($content->content_type === 'text') {
                $materials[] = $content->body;
            }
        }

        if (empty($materials)) {
            Log::warning("Module ID {$this->moduleId} has no description or text content. Skipping question generation.");
            return;
        }

        $material = implode("\n\n---\n\n", $materials);

        try {
            $generatedQuestions = $geminiService->generateQuestionsFromText($material);

            if (empty($generatedQuestions)) {
                Log::warning("Gemini service returned no questions for module ID: {$this->moduleId}");
                // Optionally notify the user here
                return;
            }

            DB::transaction(function () use ($generatedQuestions) {
                // Delete all existing questions for this module
                Question::where('module_id', $this->moduleId)->delete();

                // Insert the new questions
                foreach ($generatedQuestions as $questionData) {
                    Question::create([
                        'module_id' => $this->moduleId,
                        'question_text' => $questionData['question_text'],
                        'option_a' => $questionData['option_a'],
                        'option_b' => $questionData['option_b'],
                        'option_c' => $questionData['option_c'],
                        'option_d' => $questionData['option_d'] ?? null,
                        'correct_answer' => strtolower($questionData['correct_answer']),
                        'explanation' => $questionData['explanation'] ?? null,
                        'points' => $questionData['points'] ?? 10,
                    ]);
                }
            });

            Log::info("Successfully generated and saved " . count($generatedQuestions) . " questions for module ID: {$this->moduleId}");

        } catch (\Exception $e) {
            Log::error("Failed to generate questions for module ID: {$this->moduleId}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }
}
