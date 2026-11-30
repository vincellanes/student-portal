<?php
declare(strict_types=1);

namespace App\Services;

/** Validates uploaded reviewer PDFs: extension, MIME (finfo), signature, size, structure. */
final class PdfValidator
{
    /** @return string|null error message, or null when the file is an acceptable PDF */
    public static function check(string $tmpPath, string $originalName, int $size, int $maxBytes): ?string
    {
        if ($size <= 0 || !is_file($tmpPath)) {
            return 'The uploaded file is empty.';
        }
        if ($size > $maxBytes) {
            return 'The file exceeds the maximum size of ' . round($maxBytes / 1048576, 1) . ' MB.';
        }
        if (strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) !== 'pdf') {
            return 'Only .pdf files are accepted.';
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);
        if ($mime !== 'application/pdf') {
            return 'The file content is not a PDF document.';
        }
        $fh = fopen($tmpPath, 'rb');
        if ($fh === false) {
            return 'The uploaded file could not be read.';
        }
        $head = (string) fread($fh, 1024);
        fseek($fh, max(0, filesize($tmpPath) - 2048));
        $tail = (string) fread($fh, 2048);
        fclose($fh);
        // Signature must be at the very start (rejects polyglots with a prefix such as MZ executables).
        if (!str_starts_with($head, '%PDF-')) {
            return 'The file does not have a valid PDF signature.';
        }
        if (!str_contains($tail, '%%EOF')) {
            return 'The PDF appears to be truncated or malformed.';
        }
        return null;
    }

    /** Safe display filename (no paths, control characters or quotes). */
    public static function safeName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[^\p{L}\p{N} ._()-]+/u', '_', $name) ?? 'reviewer.pdf';
        $name = trim($name, ' .');
        return mb_substr($name === '' ? 'reviewer.pdf' : $name, 0, 200);
    }
}
