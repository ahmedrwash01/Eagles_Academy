<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExpenseReceiptStorage
{
    public function store(UploadedFile $file): string
    {
        $stored = $file->store('expense-receipts', 'local');

        return is_string($stored) ? $stored : '';
    }

    public function delete(?string $path): void
    {
        if ($path !== null && $path !== '' && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    public function stream(string $path): StreamedResponse
    {
        if (! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path);
    }
}
