<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EbookStorageService
{
    /**
     * Store PDF file securely.
     */
    public function storePdf(UploadedFile $file, int $ebookId): string
    {
        $filename = 'ebook_' . $ebookId . '_' . time() . '.' . $file->getClientOriginalExtension();
        $directory = 'private/ebooks/' . $ebookId;
        $path = $directory . '/' . $filename;

        // Ensure directory exists
        Storage::disk('local')->makeDirectory($directory);

        Storage::disk('local')->putFileAs(
            $directory,
            $file,
            $filename
        );

        return $path;
    }

    /**
     * Store cover image.
     */
    public function storeCoverImage(UploadedFile $file, int $ebookId): string
    {
        $filename = 'cover_' . $ebookId . '_' . time() . '.' . $file->getClientOriginalExtension();
        
        // Ensure directory exists
        Storage::disk('public')->makeDirectory('covers');

        Storage::disk('public')->putFileAs(
            'covers',
            $file,
            $filename
        );

        // Return relative path for storage - l'accessor du modèle génèrera l'URL complète
        // Cela permet d'utiliser l'IP correcte (localhost ou 172.20.10.3) selon la requête
        return '/storage/covers/' . $filename;
    }

    /**
     * Delete PDF file.
     */
    public function deletePdf(string $filePath): bool
    {
        if (Storage::disk('local')->exists($filePath)) {
            return Storage::disk('local')->delete($filePath);
        }

        return false;
    }

    /**
     * Delete cover image.
     */
    public function deleteCoverImage(string $imageUrl): bool
    {
        // Extract path from URL
        $path = str_replace(Storage::disk('public')->url(''), '', $imageUrl);
        
        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->delete($path);
        }

        return false;
    }

    /**
     * Get PDF file path for streaming.
     */
    public function getPdfPath(string $filePath): string
    {
        return Storage::disk('local')->path($filePath);
    }

    /**
     * Check if PDF file exists.
     */
    public function pdfExists(string $filePath): bool
    {
        return Storage::disk('local')->exists($filePath);
    }

    /**
     * Get file size.
     */
    public function getFileSize(string $filePath): int
    {
        return Storage::disk('local')->size($filePath);
    }
}
