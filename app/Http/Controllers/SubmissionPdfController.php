<?php

namespace App\Http\Controllers;

use App\Models\ContactSubmission;
use App\Models\ContactSource;
use App\Services\StructuredSubmissionPdf;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissionPdfController extends Controller
{
    public function download(ContactSubmission $submission, StructuredSubmissionPdf $pdf): StreamedResponse
    {
        $source = ContactSource::query()->where('origin', $submission->website_origin)->first();
        abort_unless($source?->pdf_attachment_enabled, 404);
        $pdf->contents($submission, $source);

        $filename = preg_replace('/[^A-Za-z0-9_-]+/', '-', $submission->organization ?: $submission->form_title) ?: 'requirements';

        return Storage::disk('local')->download(
            $submission->pdf_path,
            trim($filename, '-').'.pdf',
            ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store'],
        );
    }
}
