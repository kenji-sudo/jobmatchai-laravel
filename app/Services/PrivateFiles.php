<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

/**
 * Original resume documents and profile photos (port of PrivateResumeStore / PrivateProfilePhotos).
 * Files are encrypted with the application key and stored on the private "local" disk, outside the public
 * web root. They are only ever served to their owner through an authenticated route.
 */
class PrivateFiles
{
    public const PHOTO_MAX_BYTES = 2 * 1024 * 1024;
    public const RESUME_MAX_BYTES = 30 * 1024 * 1024;

    private function key(string $owner): string
    {
        return str_replace('-', '', strtolower($owner));
    }

    private function photoPath(string $owner): string
    {
        return 'private-profile-photos/'.$this->key($owner).'.protected';
    }

    private function resumePath(string $owner): string
    {
        return 'private-resumes/'.$this->key($owner).'.protected';
    }

    public function hasPhoto(string $owner): bool
    {
        return Storage::disk('local')->exists($this->photoPath($owner));
    }

    public function savePhoto(string $owner, UploadedFile $photo): bool
    {
        if ($photo->getSize() <= 0 || $photo->getSize() > self::PHOTO_MAX_BYTES) {
            return false;
        }
        $bytes = (string) file_get_contents($photo->getRealPath());
        if (strlen($bytes) > self::PHOTO_MAX_BYTES || self::photoType($bytes) === null) {
            return false;
        }
        Storage::disk('local')->put($this->photoPath($owner), Crypt::encryptString(base64_encode($bytes)));

        return true;
    }

    /** @return array{0:string,1:string}|null bytes and content type */
    public function readPhoto(string $owner): ?array
    {
        try {
            $bytes = base64_decode(Crypt::decryptString(Storage::disk('local')->get($this->photoPath($owner))), true);
        } catch (\Throwable) {
            return null;
        }
        $type = $bytes === false ? null : self::photoType($bytes);

        return $type ? [$bytes, $type] : null;
    }

    public function removePhoto(string $owner): void
    {
        Storage::disk('local')->delete($this->photoPath($owner));
    }

    /** PNG or JPEG, checked by content (not by the file name). */
    public static function photoType(string $b): ?string
    {
        if (strlen($b) >= 33 && str_starts_with($b, "\x89PNG\r\n\x1a\n") && substr($b, 12, 4) === 'IHDR') {
            return 'image/png';
        }
        if (strlen($b) >= 12 && str_starts_with($b, "\xFF\xD8\xFF") && substr($b, -2) === "\xFF\xD9") {
            return 'image/jpeg';
        }

        return null;
    }

    public function hasResume(string $owner): bool
    {
        return Storage::disk('local')->exists($this->resumePath($owner));
    }

    public function saveResume(string $owner, UploadedFile $file): void
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['pdf', 'docx'], true) || $file->getSize() <= 0 || $file->getSize() > self::RESUME_MAX_BYTES) {
            throw new \RuntimeException('Invalid resume archive request.');
        }
        $name = basename($file->getClientOriginalName());
        if (mb_strlen($name) > 150) {
            $name = 'resume.'.$ext;
        }
        $payload = json_encode(['name' => $name, 'type' => $ext === 'pdf' ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'bytes' => base64_encode((string) file_get_contents($file->getRealPath()))]);
        Storage::disk('local')->put($this->resumePath($owner), Crypt::encryptString($payload));
    }

    /** @return array{name:string,type:string,bytes:string}|null */
    public function getResume(string $owner): ?array
    {
        if (! $this->hasResume($owner)) {
            return null;
        }
        try {
            $item = json_decode(Crypt::decryptString(Storage::disk('local')->get($this->resumePath($owner))), true);

            return ['name' => $item['name'], 'type' => $item['type'], 'bytes' => base64_decode($item['bytes'])];
        } catch (\Throwable) {
            return null;
        }
    }

    public function removeResume(string $owner): void
    {
        Storage::disk('local')->delete($this->resumePath($owner));
    }
}
