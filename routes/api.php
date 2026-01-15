<?php

use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminEbookController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Ebook\EbookController;
use App\Http\Controllers\Ebook\EbookStreamController;
use App\Http\Controllers\Ebook\EbookTextController;
use App\Http\Controllers\Library\LibraryController;
use App\Http\Controllers\Subscription\SubscriptionController;
use App\Http\Controllers\Subscription\StripeWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public routes
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

// Public ebook routes
// IMPORTANT: Les routes spécifiques doivent être définies AVANT les routes avec paramètres {id}
// Sinon Laravel pense que "featured", "search", etc. sont des IDs
Route::get('/ebooks', [EbookController::class, 'index']);
Route::get('/ebooks/search', [EbookController::class, 'search']);
Route::get('/ebooks/featured', [EbookController::class, 'featured']);
Route::get('/ebooks/new-releases', [EbookController::class, 'newReleases']); // Nouveautés
Route::get('/ebooks/category/{categoryId}', [EbookController::class, 'getByCategory']);
Route::get('/ebooks/{id}/preview', [EbookStreamController::class, 'streamPreview']); // Public preview
Route::get('/ebooks/{id}/text', [EbookTextController::class, 'getText']); // Texte pour lecture audio (public: description uniquement)
Route::get('/ebooks/{id}', [EbookController::class, 'show']); // Cette route doit être en DERNIER pour ne pas intercepter les routes spécifiques

// Public category routes
Route::get('/categories', function () {
    $categories = \App\Models\Category::latest()->get();
    return response()->json($categories);
});

// Test endpoint (temporaire pour diagnostic)
Route::get('/ebooks/test', function () {
    try {
        $ebooks = \App\Models\Ebook::where('is_active', true)
            ->select('id', 'title', 'author', 'description', 'cover_image_url', 'total_pages', 'preview_pages', 'is_featured')
            ->limit(10)
            ->get();
        
        // Formater manuellement sans accessor
        $formatted = $ebooks->map(function ($ebook) {
            $rawCoverUrl = $ebook->getRawOriginal('cover_image_url');
            $coverUrl = null;
            
            if ($rawCoverUrl) {
                if (str_starts_with($rawCoverUrl, 'http://') || str_starts_with($rawCoverUrl, 'https://')) {
                    $coverUrl = $rawCoverUrl;
                } else {
                    $baseUrl = request()->getSchemeAndHttpHost();
                    $coverUrl = $baseUrl . '/storage/' . ltrim($rawCoverUrl, '/storage/');
                }
            }
            
            return [
                'id' => $ebook->id,
                'title' => $ebook->title,
                'author' => $ebook->author,
                'description' => $ebook->description,
                'cover_image_url' => $coverUrl,
                'total_pages' => $ebook->total_pages ?? 0,
                'preview_pages' => $ebook->preview_pages ?? 0,
                'is_featured' => $ebook->is_featured ?? false,
            ];
        });
        
        return response()->json([
            'success' => true,
            'data' => $formatted,
            'count' => $ebooks->count(),
        ]);
    } catch (\Exception $e) {
        \Log::error('Test endpoint error', [
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
        ]);
        
        return response()->json([
            'success' => false,
            'error' => $e->getMessage(),
            'file' => $e->getFile() . ':' . $e->getLine(),
        ], 500);
    }
});

// Protected routes (require authentication)
Route::middleware('auth:sanctum')->group(function () {
    // Authentication
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::put('/auth/profile', [AuthController::class, 'updateProfile']);

    // Subscription management
    Route::prefix('subscription')->group(function () {
        Route::get('/status', [SubscriptionController::class, 'status']);
        Route::post('/create', [SubscriptionController::class, 'create']);
        Route::post('/cancel', [SubscriptionController::class, 'cancel']);
        Route::post('/resume', [SubscriptionController::class, 'resume']);
    });

    // Protected ebook routes (require active subscription)
    Route::middleware('subscribed')->group(function () {
        Route::get('/ebooks/{id}/stream', [EbookStreamController::class, 'stream']);
        Route::get('/ebooks/{id}/download', [EbookStreamController::class, 'download']); // Téléchargement PDF
        // Note: /ebooks/{id}/text est publique (peut être utilisé sans abonnement, retourne description)
        // Si on veut le texte complet du PDF, il faut l'extraire côté backend et créer une route protégée dédiée
        Route::get('/ebooks/{id}/read', [EbookController::class, 'read']);
    });

    // Library routes
    Route::prefix('library')->group(function () {
        Route::get('/favorites', [LibraryController::class, 'getFavorites']);
        Route::post('/favorites/{ebookId}', [LibraryController::class, 'addFavorite']);
        Route::delete('/favorites/{ebookId}', [LibraryController::class, 'removeFavorite']);
        Route::get('/reading-progress', [LibraryController::class, 'getReadingProgress']);
        Route::post('/reading-progress', [LibraryController::class, 'updateReadingProgress']);
        Route::get('/recent', [LibraryController::class, 'getRecent']);
    });

    // Admin routes (require admin role)
    Route::middleware('admin')->prefix('admin')->group(function () {
        // Dashboard
        Route::get('/dashboard/stats', [AdminDashboardController::class, 'stats']);

        // Ebook management
        Route::get('/ebooks', [AdminEbookController::class, 'index']);
        Route::get('/ebooks/{id}', [AdminEbookController::class, 'show']);
        Route::post('/ebooks', [AdminEbookController::class, 'store']);
        Route::match(['post', 'put', 'patch'], '/ebooks/{id}', [AdminEbookController::class, 'update']); // Accept POST/PUT/PATCH pour multipart/form-data
        Route::delete('/ebooks/{id}', [AdminEbookController::class, 'destroy']);
        Route::post('/ebooks/{id}/toggle-visibility', [AdminEbookController::class, 'toggleVisibility']);
        Route::get('/ebooks/{id}/stats', [AdminEbookController::class, 'stats']);

        // Category management
        Route::apiResource('categories', AdminCategoryController::class);
    });
});

// Webhook route (no authentication, signature verification only)
Route::post('/webhooks/stripe', [StripeWebhookController::class, 'handle'])
    ->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);
