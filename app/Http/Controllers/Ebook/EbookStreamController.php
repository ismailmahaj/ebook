<?php

namespace App\Http\Controllers\Ebook;

use App\Http\Controllers\Controller;
use App\Models\Ebook;
use App\Services\EbookStorageService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EbookStreamController extends Controller
{
    public function __construct(
        protected EbookStorageService $storageService
    ) {}

    /**
     * Stream PDF file securely (full version - requires subscription).
     */
    public function stream(Request $request, int $id): BinaryFileResponse|StreamedResponse|Response
    {
        $ebook = Ebook::findOrFail($id);

        // Check if user has active subscription
        $user = $request->user();
        if (!$user || !$user->canAccessPremiumContent()) {
            return response()->json([
                'message' => 'Un abonnement actif est requis pour accéder à cette ressource.',
            ], 403);
        }

        // Check if file exists
        if (!$this->storageService->pdfExists($ebook->pdf_file_path)) {
            return response()->json([
                'message' => 'Fichier PDF non trouvé.',
            ], 404);
        }

        $filePath = $this->storageService->getPdfPath($ebook->pdf_file_path);
        $fileName = Str::slug($ebook->title) . '.pdf';

        // Log the view
        $this->logView($ebook, $user);

        return response()->file($filePath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $fileName . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /**
     * Stream preview PDF (first X pages - public access, no authentication required).
     */
    public function streamPreview(int $id): BinaryFileResponse|StreamedResponse|Response
    {
        try {
            $ebook = Ebook::findOrFail($id);

            \Log::info('Preview PDF request', [
                'ebook_id' => $id,
                'pdf_file_path' => $ebook->pdf_file_path,
            ]);

            // Check if preview file exists
            $previewPath = 'private/ebooks/' . $ebook->id . '/preview.pdf';
            
            if (!$this->storageService->pdfExists($previewPath)) {
                // If preview doesn't exist, use the full PDF (in production, generate preview)
                // For now, we'll use the full PDF as preview
                if (!$ebook->pdf_file_path) {
                    \Log::error('PDF file path is null', ['ebook_id' => $id]);
                    return response()->json([
                        'message' => 'Fichier PDF non configuré pour cet ebook.',
                    ], 404);
                }

                if (!$this->storageService->pdfExists($ebook->pdf_file_path)) {
                    \Log::error('PDF file does not exist', [
                        'ebook_id' => $id,
                        'pdf_file_path' => $ebook->pdf_file_path,
                    ]);
                    return response()->json([
                        'message' => 'Fichier PDF non trouvé.',
                    ], 404);
                }
                
                $filePath = $this->storageService->getPdfPath($ebook->pdf_file_path);
            } else {
                $filePath = $this->storageService->getPdfPath($previewPath);
            }

            \Log::info('PDF file path resolved', [
                'ebook_id' => $id,
                'file_path' => $filePath,
                'file_exists' => file_exists($filePath),
            ]);

            if (!file_exists($filePath)) {
                \Log::error('PDF file path does not exist on filesystem', [
                    'ebook_id' => $id,
                    'file_path' => $filePath,
                ]);
                return response()->json([
                    'message' => 'Fichier PDF non trouvé sur le serveur.',
                ], 404);
            }

            if (!is_readable($filePath)) {
                \Log::error('PDF file is not readable', [
                    'ebook_id' => $id,
                    'file_path' => $filePath,
                    'permissions' => substr(sprintf('%o', fileperms($filePath)), -4),
                ]);
                return response()->json([
                    'message' => 'Fichier PDF non accessible.',
                ], 403);
            }

            $fileName = Str::slug($ebook->title) . '_preview.pdf';

            return response()->file($filePath, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $fileName . '"',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'public, max-age=3600',
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            \Log::error('Ebook not found', ['ebook_id' => $id]);
            return response()->json([
                'message' => 'Ebook non trouvé.',
            ], 404);
        } catch (\Exception $e) {
            \Log::error('Preview PDF error', [
                'ebook_id' => $id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'Erreur lors du chargement du PDF.',
                'error' => config('app.debug') ? $e->getMessage() : null,
                'file' => config('app.debug') ? $e->getFile() . ':' . $e->getLine() : null,
            ], 500);
        }
    }

    /**
     * Stream full PDF as preview (temporary - should generate preview file).
     */
    protected function streamFullAsPreview(Ebook $ebook): BinaryFileResponse|StreamedResponse|Response
    {
        if (!$this->storageService->pdfExists($ebook->pdf_file_path)) {
            return response()->json([
                'message' => 'Fichier PDF non trouvé.',
            ], 404);
        }

        $filePath = $this->storageService->getPdfPath($ebook->pdf_file_path);
        $fileName = Str::slug($ebook->title) . '_preview.pdf';

        return response()->file($filePath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $fileName . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /**
     * Download PDF file (full version - requires subscription).
     * Returns the PDF file for download (not streaming for viewing).
     */
    public function download(Request $request, int $id): BinaryFileResponse|StreamedResponse|Response
    {
        try {
            $ebook = Ebook::findOrFail($id);

            // Check if user has active subscription
            $user = $request->user();
            if (!$user || !$user->canAccessPremiumContent()) {
                return response()->json([
                    'message' => 'Un abonnement actif est requis pour télécharger cet ebook.',
                ], 403);
            }

            // Check if file exists
            if (!$this->storageService->pdfExists($ebook->pdf_file_path)) {
                return response()->json([
                    'message' => 'Fichier PDF non trouvé.',
                ], 404);
            }

            $filePath = $this->storageService->getPdfPath($ebook->pdf_file_path);
            $fileName = Str::slug($ebook->title) . '.pdf';

            // Log the download
            Log::info('Ebook download', [
                'ebook_id' => $id,
                'user_id' => $user->id,
                'file_name' => $fileName,
            ]);

            // Return file for download (attachment instead of inline)
            return response()->download($filePath, $fileName, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            Log::error('Ebook not found for download', ['ebook_id' => $id]);
            return response()->json([
                'message' => 'Ebook non trouvé.',
            ], 404);
        } catch (\Exception $e) {
            Log::error('Ebook download error', [
                'ebook_id' => $id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'message' => 'Erreur lors du téléchargement du PDF.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Log ebook view.
     */
    protected function logView(Ebook $ebook, $user): void
    {
        $ebook->views()->create([
            'user_id' => $user?->id,
            'ip_address' => request()->ip(),
            'viewed_at' => now(),
        ]);
    }
}
