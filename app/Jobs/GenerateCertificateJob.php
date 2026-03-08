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
    public function handle(\App\Services\FonnteService $fonnteService): void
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
        $completionDate = $trainingProgress->completed_at ?\Carbon\Carbon::parse($trainingProgress->completed_at)->format('d F Y') : now()->format('d F Y');

        // Render the Blade view to HTML
        $html = view('certificates.template', compact(
            'employeeName', 'moduleTitle', 'score', 'completionDate'
        ))->render();

        $filename = "certificate-{$trainingProgress->employee->id}-{$trainingProgress->module->id}-" . time() . ".pdf";
        $path = 'certificates/' . $filename;

        try {
            // Ensure the directory exists in the public disk
            $disk = Storage::disk('public');
            $disk->makeDirectory('certificates');
            $fullPath = $disk->path($path);

            // Generate PDF using Browsershot
            Browsershot::html($html)
                ->showBackground()
                ->format('A4')
                ->landscape() // Assuming landscape format for certificates
                ->save($fullPath);

            // Update the TrainingProgress record with the certificate path
            $trainingProgress->update(['certificate_path' => $path]);

            Log::info("Certificate successfully generated and saved at: {$path} for TrainingProgress ID: {$this->trainingProgressId}");

            // Get Physical Path for Upload to Fonnte
            $localFilePath = Storage::disk('public')->path($path);
            $whatsappFilename = "Sertifikat-" . str_replace(' ', '_', $employeeName) . "-" . str_replace(' ', '_', $moduleTitle) . ".pdf";

            // Send via Fonnte using the local file path
            $fonnteService->sendMessage(
                $trainingProgress->employee->whatsapp_no,
                "Halo {$employeeName}! Selamat, Anda telah lulus modul '{$moduleTitle}'.\n\nBerikut adalah sertifikat kelulusan Anda.",
                $localFilePath,
                $whatsappFilename
            );

            Log::info("Certificate file uploaded and sent to: {$trainingProgress->employee->whatsapp_no}");

        }
        catch (\Exception $e) {
            Log::error("Failed to generate certificate for TrainingProgress ID: {$this->trainingProgressId}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }
}
