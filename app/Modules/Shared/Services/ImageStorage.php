<?php

declare(strict_types=1);

namespace App\Modules\Shared\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class ImageStorage
{
    public function store(UploadedFile $file, string $directory, ?string $replacing = null): string
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        $filename = Str::random(32).'.'.$extension;
        $path = $file->storeAs($directory, $filename, 'public');

        if ($replacing !== null && $replacing !== $path) {
            $this->delete($replacing);
        }

        return (string) $path;
    }

    public function delete(?string $path): void
    {
        if ($path !== null && $path !== '') {
            Storage::disk('public')->delete($path);
        }
    }
}
