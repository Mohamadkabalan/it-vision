<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores public form uploads on Voyager's storage disk, in the same
 * "<directory>/<MonthYear>/<random>.<ext>" layout Voyager uses, so the admin
 * panel can link to them.
 */
class FileContent
{
    /** File types accepted for uploads (validated against the file contents). */
    public const ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];

    /**
     * Store the file and return its path relative to the disk root.
     *
     * The extension comes from the detected MIME type, never from the client's
     * file name, so a file named "cv.php" cannot be stored as PHP.
     */
    public function store(UploadedFile $file, string $directory): string
    {
        $extension = strtolower((string) $file->extension());
        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new \InvalidArgumentException("Refusing to store a file of type [{$extension}].");
        }

        $disk = Storage::disk($this->disk());
        $path = trim($directory, '/').'/'.date('FY').'/';

        do {
            $filename = Str::random(20).'.'.$extension;
        } while ($disk->exists($path.$filename));

        $file->storeAs($path, $filename, $this->disk());

        return $path.$filename;
    }

    protected function disk(): string
    {
        return config('voyager.storage.disk', 'public');
    }
}
