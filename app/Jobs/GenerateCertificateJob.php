<?php

namespace App\Jobs;

use App\Models\TrainingProgress;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Spatie\Browsershot\Browsershot;

class GenerateCertificateJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The ID of the TrainingProgress record to generate a certificate for.
     *
     * @var int
     */
    public int $trainingProgressId;

    /**
     * Create a new job instance.
     */
    public function __construct(int $trainingProgressId)
    {
        $this->trainingProgressId = $trainingProgressId;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info("Starting certificate generation job for TrainingProgress ID: {$this->trainingProgressId}");

        $trainingProgress = TrainingProgress::with(['employee', 'module'])
            ->find($this->trainingProgressId);

        if (!$trainingProgress) {
            Log::error("TrainingProgress with ID {$this->trainingProgressId} not found for certificate generation.");
            return;
        }

        // Gather data for the certificate
        $employeeName = $trainingProgress->employee->name;
        $moduleTitle = $trainingProgress->module->title;
        $score = $trainingProgress->score;
        $completionDate = $trainingProgress->completed_at->format('d F Y');

        // Render the Blade view to HTML
        $html = view('certificates.template', compact(
            'employeeName', 'moduleTitle', 'score', 'completionDate'
        ))->render();

        $filename = "certificate-{$trainingProgress->employee->id}-{$trainingProgress->module->id}-" . time() . ".pdf";
        $path = 'certificates/' . $filename;

        try {
            // Ensure the directory exists
            Storage::makeDirectory('certificates');

            // Generate PDF using Browsershot
            Browsershot::html($html)
                ->showBackground()
                ->format('A4')
                ->landscape() // Assuming landscape format for certificates
                ->save(Storage::path($path));

            // Update the TrainingProgress record with the certificate path
            $trainingProgress->update(['certificate_path' => $path]);

            Log::info("Certificate successfully generated and saved at: {$path} for TrainingProgress ID: {$this->trainingProgressId}");

        } catch (\Exception $e) {
            Log::error("Failed to generate certificate for TrainingProgress ID: {$this->trainingProgressId}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }
}
