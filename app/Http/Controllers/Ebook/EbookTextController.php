<?php

namespace App\Http\Controllers\Ebook;

use App\Http\Controllers\Controller;
use App\Models\Ebook;
use App\Services\EbookStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;

class EbookTextController extends Controller
{
    public function __construct(
        protected EbookStorageService $storageService
    ) {}

    /**
     * Get text content from PDF for audio reading.
     * 
     * Extracts text from PDF file. For users with subscription, extracts full text.
     * For non-subscribed users, returns description only.
     */
    public function getText(Request $request, int $id): JsonResponse
    {
        try {
            $ebook = Ebook::findOrFail($id);

            // Check if user has active subscription for full text
            $user = $request->user();
            $hasSubscription = $user && $user->canAccessPremiumContent();
            
            // TEMPORAIRE : Pour tester l'extraction, permettre même sans abonnement
            // En production, mettre à false ou enlever cette ligne
            $allowExtractionForTest = true; // Mettre à false en production pour bloquer les non-abonnés

            $text = '';
            $note = '';

            // Essayer d'extraire le texte du PDF si un PDF existe
            Log::info('Ebook text request processing', [
                'ebook_id' => $id,
                'has_pdf' => !empty($ebook->pdf_file_path),
                'pdf_path' => $ebook->pdf_file_path,
                'has_subscription' => $hasSubscription,
                'user_id' => $user?->id,
            ]);

            if ($ebook->pdf_file_path) {
                try {
                    // Vérifier si le texte est en cache
                    $cacheKey = "ebook_text_{$ebook->id}";
                    $cachedText = Cache::get($cacheKey);
                    
                    // Vérifier si le cache contient vraiment du texte extrait (long) ou juste la description
                    // Si le cache contient moins de 200 caractères, c'est probablement la description
                    if ($cachedText && strlen($cachedText) > 200) {
                        Log::info('Ebook text found in cache (valid long text)', [
                            'ebook_id' => $id,
                            'text_length' => strlen($cachedText),
                            'has_subscription' => $hasSubscription,
                            'cache_preview' => substr($cachedText, 0, 200),
                        ]);
                        
                        // Utiliser le texte en cache si abonné ou mode test, sinon description
                        if ($hasSubscription || $allowExtractionForTest) {
                            $text = $cachedText;
                            $note = 'Texte complet chargé depuis le cache.';
                        } else {
                            // Utilisateur non abonné : retourner description uniquement
                            $text = $this->getFallbackText($ebook);
                            $note = 'Description uniquement. Abonnez-vous pour accéder au texte complet du PDF.';
                        }
                    } else {
                        // Pas de cache valide, ou cache contient description (trop court), extraire le texte du PDF
                        if ($cachedText && strlen($cachedText) < 200) {
                            Log::warning('Cache contains short text (probably description), clearing and re-extracting', [
                                'ebook_id' => $id,
                                'cache_length' => strlen($cachedText),
                                'cache_preview' => substr($cachedText, 0, 200),
                            ]);
                            // Vider le cache invalide (trop court, probablement description)
                            Cache::forget($cacheKey);
                        }
                        
                        Log::info('No valid cache or cache too short, attempting PDF text extraction', [
                            'ebook_id' => $id,
                            'cache_exists' => !empty($cachedText),
                            'cache_length' => strlen($cachedText ?? ''),
                            'has_subscription' => $hasSubscription,
                            'allow_extraction_for_test' => $allowExtractionForTest,
                        ]);

                        $extractedText = $this->extractTextFromPdf($ebook->pdf_file_path);
                        
                        Log::info('PDF text extraction result', [
                            'ebook_id' => $id,
                            'extracted_length' => strlen($extractedText ?? ''),
                            'extracted_preview' => substr($extractedText ?? '', 0, 500),
                            'has_subscription' => $hasSubscription,
                            'allow_extraction_for_test' => $allowExtractionForTest,
                        ]);
                        
                        if ($extractedText && strlen($extractedText) > 200) {
                            // Texte extrait avec succès (plus de 200 caractères)
                            // Mettre en cache le texte extrait (24h) - TOUJOURS mettre en cache même si pas abonné
                            Cache::put($cacheKey, $extractedText, now()->addHours(24));
                            
                            Log::info('Ebook text extracted and cached successfully', [
                                'ebook_id' => $id,
                                'text_length' => strlen($extractedText),
                                'has_subscription' => $hasSubscription,
                                'allow_extraction_for_test' => $allowExtractionForTest,
                            ]);
                            
                            // Si on a un abonnement OU mode test activé, retourner le texte complet extrait
                            // Sinon, retourner seulement la description
                            if ($hasSubscription || $allowExtractionForTest) {
                                $text = $extractedText;
                                $note = 'Texte complet extrait du PDF.';
                            } else {
                                // Utilisateur non abonné et mode test désactivé : retourner description uniquement
                                $text = $this->getFallbackText($ebook);
                                $note = 'Description uniquement. Abonnez-vous pour accéder au texte complet du PDF.';
                            }
                        } else {
                            // Extraction échouée ou texte trop court : utiliser description
                            $text = $this->getFallbackText($ebook);
                            $note = 'Impossible d\'extraire le texte du PDF (' . strlen($extractedText ?? '') . ' caractères extraits). ' . 
                                (($hasSubscription || $allowExtractionForTest)
                                    ? 'Description utilisée en fallback.' 
                                    : 'Description uniquement. Abonnez-vous pour accéder au texte complet.');
                            
                            Log::warning('PDF text extraction failed or too short', [
                                'ebook_id' => $id,
                                'extracted_length' => strlen($extractedText ?? ''),
                                'extracted_text_preview' => substr($extractedText ?? '', 0, 500),
                                'has_subscription' => $hasSubscription,
                                'allow_extraction_for_test' => $allowExtractionForTest,
                                'pdf_path' => $ebook->pdf_file_path,
                            ]);
                        }
                    }
                } catch (\Throwable $e) {
                    Log::error('PDF text extraction exception', [
                        'ebook_id' => $id,
                        'error' => $e->getMessage(),
                        'error_class' => get_class($e),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                        'trace' => $e->getTraceAsString(),
                        'has_subscription' => $hasSubscription,
                    ]);
                    $text = $this->getFallbackText($ebook);
                    $note = 'Erreur lors de l\'extraction du texte PDF: ' . $e->getMessage() . '. ' . 
                        ($hasSubscription 
                            ? 'Description utilisée en fallback.' 
                            : 'Description uniquement. Abonnez-vous pour accéder au texte complet.');
                }
            } else {
                // Pas de PDF : description uniquement
                Log::info('No PDF file path configured for ebook', ['ebook_id' => $id]);
                $text = $this->getFallbackText($ebook);
                $note = $hasSubscription 
                    ? 'Description utilisée (PDF non configuré).' 
                    : 'Description uniquement. Abonnez-vous pour accéder au texte complet du PDF.';
            }

            Log::info('Ebook text request', [
                'ebook_id' => $id,
                'user_id' => $user?->id,
                'has_subscription' => $hasSubscription,
                'text_length' => strlen($text),
                'has_pdf' => !empty($ebook->pdf_file_path),
            ]);

            return response()->json([
                'ebook_id' => $ebook->id,
                'title' => $ebook->title,
                'author' => $ebook->author,
                'text' => $text,
                'text_length' => strlen($text),
                'has_full_access' => $hasSubscription && !empty($ebook->pdf_file_path),
                'note' => $note,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            Log::error('Ebook not found for text extraction', ['ebook_id' => $id]);
            return response()->json([
                'message' => 'Ebook non trouvé.',
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error getting ebook text', [
                'ebook_id' => $id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'message' => 'Erreur lors de la récupération du texte.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get fallback text (description + metadata) when PDF extraction is not available
     */
    protected function getFallbackText(Ebook $ebook): string
    {
        $text = $ebook->description ?? '';
        
        if (strlen($text) < 100) {
            $text = sprintf(
                "%s. Par %s. %s",
                $ebook->title ?? 'Sans titre',
                $ebook->author ?? 'Auteur inconnu',
                $ebook->description ?? 'Aucune description disponible.'
            );
        }
        
        return $text;
    }

    /**
     * Extract text from PDF file using smalot/pdfparser.
     * 
     * Extracts all text from the PDF file for audio reading.
     * Text is cached to avoid re-extraction on every request.
     */
    protected function extractTextFromPdf(string $pdfPath): string
    {
        try {
            Log::info('Starting PDF text extraction', ['pdf_path' => $pdfPath]);

            // Vérifier si le fichier existe
            if (!Storage::disk('local')->exists($pdfPath)) {
                Log::warning('PDF file not found for text extraction', ['pdf_path' => $pdfPath]);
                return '';
            }

            $fullPath = Storage::disk('local')->path($pdfPath);
            Log::info('PDF full path resolved', ['full_path' => $fullPath]);

            if (!file_exists($fullPath)) {
                Log::warning('PDF file does not exist at path', ['full_path' => $fullPath]);
                return '';
            }

            if (!is_readable($fullPath)) {
                Log::warning('PDF file is not readable', [
                    'full_path' => $fullPath,
                    'permissions' => substr(sprintf('%o', fileperms($fullPath)), -4),
                ]);
                return '';
            }

            $fileSize = filesize($fullPath);
            Log::info('PDF file exists and is readable', [
                'full_path' => $fullPath,
                'file_size' => $fileSize,
            ]);

            // Vérifier si smalot/pdfparser est installé
            if (!class_exists('\Smalot\PdfParser\Parser')) {
                Log::error('smalot/pdfparser class not found. Run: composer require smalot/pdfparser');
                return '';
            }

            Log::info('smalot/pdfparser class found, attempting extraction');

            // Extraire le texte du PDF
            $parser = new \Smalot\PdfParser\Parser();
            
            try {
                $pdf = $parser->parseFile($fullPath);
                Log::info('PDF parsed successfully, extracting text');
            } catch (\Exception $parseException) {
                Log::error('Failed to parse PDF file', [
                    'error' => $parseException->getMessage(),
                    'file' => $parseException->getFile(),
                    'line' => $parseException->getLine(),
                    'trace' => $parseException->getTraceAsString(),
                ]);
                return '';
            }

            try {
                $text = $pdf->getText();
                Log::info('Text extracted from PDF', ['text_length' => strlen($text ?? '')]);
            } catch (\Exception $textException) {
                Log::error('Failed to get text from parsed PDF', [
                    'error' => $textException->getMessage(),
                    'file' => $textException->getFile(),
                    'line' => $textException->getLine(),
                ]);
                return '';
            }

            // Nettoyer le texte
            if ($text && strlen($text) > 0) {
                $originalLength = strlen($text);
                
                // Supprimer les espaces multiples
                $text = preg_replace('/\s+/', ' ', $text);
                // Supprimer les sauts de ligne multiples
                $text = preg_replace('/\n{3,}/', "\n\n", $text);
                // Nettoyer les caractères spéciaux qui peuvent gêner la lecture
                $text = trim($text);
                
                Log::info('Text cleaned', [
                    'original_length' => $originalLength,
                    'cleaned_length' => strlen($text),
                ]);
            }

            if (empty($text) || strlen($text) < 50) {
                Log::warning('Extracted text is too short or empty', [
                    'pdf_path' => $pdfPath,
                    'text_length' => strlen($text ?? ''),
                    'text_preview' => substr($text ?? '', 0, 200),
                ]);
                return '';
            }

            Log::info('PDF text extracted successfully', [
                'pdf_path' => $pdfPath,
                'text_length' => strlen($text),
                'text_preview' => substr($text, 0, 200) . '...',
            ]);

            return $text;
        } catch (\Throwable $e) {
            Log::error('PDF text extraction failed with exception', [
                'pdf_path' => $pdfPath,
                'error' => $e->getMessage(),
                'error_class' => get_class($e),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);
            return '';
        }
    }
}
