<?php

namespace App\Jobs;

use App\Models\AiAnalysisSubmission;
use App\Models\AiConsultation;
use App\Support\FishoAnalysis;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class ProcessAiAnalysis implements ShouldQueue
{
    use Queueable;

    public int $timeout = 180;

    public int $tries = 1;

    public bool $failOnTimeout = true;

    public function __construct(public int $submissionId) {}

    public function handle(FishoAnalysis $analysis): void
    {
        $query = AiAnalysisSubmission::query()->whereKey($this->submissionId);
        if ((clone $query)->where('status', 'queued')->update(['status' => 'processing']) !== 1) {
            return;
        }
        $path = null;
        $file = null;
        try {
            $row = $query->first();
            if (! $row) {
                return;
            }
            $bytes = $row->image_payload;
            $file = tmpfile();
            if (! $file || ! is_string($bytes) || ! hash_equals($row->image_hash, hash('sha256', $bytes))
                || fwrite($file, $bytes) !== strlen($bytes) || ! fflush($file)) {
                throw new RuntimeException('Invalid staged image.');
            }
            unset($bytes, $row);
            $image = new UploadedFile(stream_get_meta_data($file)['uri'], 'fisho-image', null, null, true);
            $result = $analysis->analyze($image);
            if (! (clone $query)->where('status', 'processing')->exists()) {
                return;
            }
            $path = $analysis->upload($image);
            $committed = DB::transaction(function () use ($query, $path, $result) {
                $active = (clone $query)->where('status', 'processing')->lockForUpdate()->first(['id', 'user_id']);
                if (! $active) {
                    return false;
                }
                $consultation = AiConsultation::create(['user_id' => $active->user_id, 'image_path' => $path] + $result);
                $active->update(['consultation_id' => $consultation->id, 'status' => 'completed', 'image_payload' => null]);

                return true;
            });
            if ($committed) {
                $path = null;
            }
        } catch (Throwable $e) {
            Log::warning('Fisho worker could not complete analysis.', ['exception_type' => $e::class]);
            $this->failed($e);
        } finally {
            if (is_resource($file)) {
                fclose($file);
            }
            if ($path !== null) {
                $analysis->discardPhoto($path);
            }
        }
    }

    public function failed(?Throwable $exception): void
    {
        AiAnalysisSubmission::query()->whereKey($this->submissionId)->whereIn('status', ['queued', 'processing'])
            ->update(['status' => 'failed', 'image_payload' => null]);
    }
}