<?php

namespace App\Http\Controllers\Module1\Verification;

use App\Models\BorrowingVerification;
use App\Services\Module1\VerificationSubmissions;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Streams one verification document from the private disk. Callers authorise first. The headers
 * stop the browser from treating an upload as a web page (no sniffing, sandboxed, never cached).
 */
final class VerificationDocument
{
    public static function response(BorrowingVerification $verification, string $document): Response
    {
        abort_unless(array_key_exists($document, VerificationSubmissions::DOCUMENTS), Response::HTTP_NOT_FOUND);

        $path = $verification->{$document};
        $disk = Storage::disk(VerificationSubmissions::DISK);

        abort_unless($path && $disk->exists($path), Response::HTTP_NOT_FOUND);

        $name = str($document)->before('_document')->replace('_', '-').'-'.$verification->getKey().'.'.pathinfo($path, PATHINFO_EXTENSION);

        $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];

        // Images are sandboxed outright. Browsers' built-in PDF viewers refuse to run under a CSP sandbox,
        // so PDFs (already verified as PDF on upload) rely on nosniff and the browser's isolated viewer.
        if ($disk->mimeType($path) !== 'application/pdf') {
            $headers['Content-Security-Policy'] = "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox";
        }

        return $disk->response($path, $name, $headers);
    }
}
