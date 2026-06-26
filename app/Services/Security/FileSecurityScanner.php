<?php

namespace App\Services\Security;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class FileSecurityScanner
{
    public function scan(UploadedFile $file): string
    {
        $path = $file->getRealPath();

        if ($path === false || ! is_file($path)) {
            throw ValidationException::withMessages([
                'attachment' => 'File upload tidak dapat dibaca untuk security scan.',
            ]);
        }

        $contents = file_get_contents($path, false, null, 0, 1024 * 1024);

        if (is_string($contents) && str_contains($contents, 'EICAR-STANDARD-ANTIVIRUS-TEST-FILE')) {
            throw ValidationException::withMessages([
                'attachment' => 'File ditolak oleh security scan.',
            ]);
        }

        return 'clean';
    }
}
