<?php

namespace App\Console\Commands;

use App\Models\ContactSubmission;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanExpiredSubmissionPdfs extends Command
{
    protected $signature = 'contact-submissions:clean-pdfs';

    protected $description = 'Delete generated contact submission PDFs older than one hour';

    public function handle(): int
    {
        $disk = Storage::disk('local');
        $cutoff = now()->subHour()->getTimestamp();
        $expired = collect($disk->allFiles('contact-submissions'))
            ->filter(fn (string $path): bool => strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'pdf'
                && $disk->lastModified($path) < $cutoff)
            ->values();

        $deleted = 0;
        foreach ($expired as $path) {
            if ($disk->delete($path)) {
                ContactSubmission::query()->where('pdf_path', $path)->update(['pdf_path' => null]);
                $deleted++;
            }
        }

        $this->info("Deleted {$deleted} expired submission PDF(s).");

        return self::SUCCESS;
    }
}
