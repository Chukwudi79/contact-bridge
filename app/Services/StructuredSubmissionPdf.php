<?php

namespace App\Services;

use App\Models\ContactSubmission;
use App\Models\ContactSource;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class StructuredSubmissionPdf
{
    public function contents(ContactSubmission $submission, ?ContactSource $source = null): string
    {
        abort_if($submission->structured_payload === null, 404);

        $disk = Storage::disk('local');
        $path = $submission->pdf_path ?: 'contact-submissions/'.$submission->id.'.pdf';

        if ($disk->exists($path)) {
            return $disk->get($path);
        }

        $logoDataUri = null;
        if ($source?->email_logo_path) {
            $brandDisk = Storage::disk('public');
            if ($brandDisk->exists($source->email_logo_path)) {
                $mimeType = $brandDisk->mimeType($source->email_logo_path);
                if (in_array($mimeType, ['image/png', 'image/jpeg'], true)) {
                    $logoDataUri = 'data:'.$mimeType.';base64,'.base64_encode($brandDisk->get($source->email_logo_path));
                }
            }
        }

        $contents = Pdf::loadView('pdf.structured-submission', [
            'submission' => $submission,
            'logoDataUri' => $logoDataUri,
        ])
            ->setPaper('a4', 'portrait')
            ->output();

        $disk->put($path, $contents);
        $submission->update(['pdf_path' => $path]);

        return $contents;
    }
}
