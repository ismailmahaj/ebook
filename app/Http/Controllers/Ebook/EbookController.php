<?php

namespace App\Http\Controllers\Ebook;

use App\Http\Controllers\Controller;
use App\Models\Ebook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EbookController extends Controller
{
    /**
     * Get all ebooks with pagination and filters.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            \Log::info('EbookController::index - Début de la requête', [
                'params' => $request->all(),
            ]);
            
            // Commencer avec une requête simple
            $query = Ebook::where('is_active', true);
            
            \Log::info('EbookController::index - Requête de base créée', [
                'count' => $query->count(),
            ]);
            
            // Charger les catégories séparément pour éviter les erreurs
            try {
                $query->with(['categories' => function ($q) {
                    $q->select('categories.id', 'categories.name', 'categories.slug');
                }]);
                \Log::info('EbookController::index - Relation categories chargée');
            } catch (\Exception $relationError) {
                \Log::warning('Failed to load categories relation', [
                    'error' => $relationError->getMessage(),
                    'file' => $relationError->getFile(),
                    'line' => $relationError->getLine(),
                ]);
                // Continuer sans la relation categories
            }

            // Search
            if ($request->has('search') && $request->search) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                      ->orWhere('author', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            }

            // Filter by category
            if ($request->has('category_id') && $request->category_id) {
                $query->whereHas('categories', function ($q) use ($request) {
                    $q->where('categories.id', $request->category_id);
                });
            }

            // Filter by featured
            if ($request->has('is_featured')) {
                $query->where('is_featured', $request->boolean('is_featured'));
            }

            // Sort
            $sortBy = $request->get('sort_by', 'created_at');
            $allowedSorts = ['created_at', 'title', 'author', 'published_at'];
            if (!in_array($sortBy, $allowedSorts)) {
                $sortBy = 'created_at';
            }
            
            $sortOrder = strtolower($request->get('sort_order', 'desc'));
            if (!in_array($sortOrder, ['asc', 'desc'])) {
                $sortOrder = 'desc';
            }
            
            $query->orderBy($sortBy, $sortOrder);

            \Log::info('EbookController::index - Avant pagination');
            
            $ebooks = $query->paginate($request->get('per_page', 20));
            
            \Log::info('EbookController::index - Pagination effectuée', [
                'total' => $ebooks->total(),
                'count' => $ebooks->count(),
            ]);

            // Si aucun ebook, retourner une réponse vide
            if ($ebooks->total() === 0) {
                \Log::info('EbookController::index - Aucun ebook trouvé');
                return response()->json([
                    'data' => [],
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 20,
                    'total' => 0,
                    'from' => null,
                    'to' => null,
                ]);
            }

            // Formater les données manuellement pour éviter les erreurs de sérialisation
            \Log::info('EbookController::index - Formatage des données');
            
            $formattedEbooks = $ebooks->getCollection()->map(function ($ebook) {
                try {
                    // Charger les catégories manuellement si la relation a échoué
                    if (!$ebook->relationLoaded('categories')) {
                        try {
                            $ebook->load(['categories' => function ($q) {
                                $q->select('categories.id', 'categories.name', 'categories.slug');
                            }]);
                        } catch (\Exception $e) {
                            // Si la relation échoue, définir un tableau vide
                            $ebook->setRelation('categories', collect([]));
                        }
                    }
                    
                    // S'assurer que cover_image_url est accessible
                    $coverUrl = null;
                    try {
                        $coverUrl = $ebook->cover_image_url;
                    } catch (\Exception $e) {
                        \Log::warning('Failed to get cover_image_url', [
                            'ebook_id' => $ebook->id,
                            'error' => $e->getMessage(),
                        ]);
                        // Utiliser la valeur brute de la base
                        $coverUrl = $ebook->getRawOriginal('cover_image_url') ?? null;
                    }
                    
                    return [
                        'id' => $ebook->id,
                        'title' => $ebook->title,
                        'slug' => $ebook->slug,
                        'author' => $ebook->author,
                        'description' => $ebook->description,
                        'cover_image_url' => $coverUrl,
                        'total_pages' => $ebook->total_pages ?? $ebook->pages ?? 0,
                        'preview_pages' => $ebook->preview_pages ?? $ebook->free_preview_pages ?? 0,
                        'is_featured' => $ebook->is_featured ?? false,
                        'is_active' => $ebook->is_active ?? true,
                        'category' => $ebook->categories->first() ? [
                            'id' => $ebook->categories->first()->id,
                            'name' => $ebook->categories->first()->name,
                            'slug' => $ebook->categories->first()->slug,
                        ] : null,
                        'categories' => $ebook->categories->map(function ($cat) {
                            return [
                                'id' => $cat->id,
                                'name' => $cat->name,
                                'slug' => $cat->slug,
                            ];
                        })->toArray(),
                        'created_at' => $ebook->created_at?->toIso8601String(),
                        'updated_at' => $ebook->updated_at?->toIso8601String(),
                    ];
                } catch (\Exception $e) {
                    \Log::error('Error formatting ebook', [
                        'ebook_id' => $ebook->id ?? null,
                        'error' => $e->getMessage(),
                    ]);
                    // Retourner un format minimal en cas d'erreur
                    return [
                        'id' => $ebook->id ?? 0,
                        'title' => $ebook->title ?? 'Titre inconnu',
                        'author' => $ebook->author ?? 'Auteur inconnu',
                        'cover_image_url' => null,
                        'categories' => [],
                    ];
                }
            });

            \Log::info('EbookController::index - Formatage terminé', [
                'formatted_count' => $formattedEbooks->count(),
            ]);

            return response()->json([
                'data' => $formattedEbooks->values()->toArray(),
                'current_page' => $ebooks->currentPage(),
                'last_page' => $ebooks->lastPage(),
                'per_page' => $ebooks->perPage(),
                'total' => $ebooks->total(),
                'from' => $ebooks->firstItem(),
                'to' => $ebooks->lastItem(),
            ]);
        } catch (\Exception $e) {
            \Log::error('Error fetching ebooks', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'request' => $request->all(),
            ]);

            return response()->json([
                'message' => 'Erreur lors de la récupération des ebooks.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get a single ebook.
     */
    public function show(string|int $id): JsonResponse
    {
        try {
            // Convertir l'ID en entier pour la recherche
            $ebookId = (int) $id;
            
            if ($ebookId <= 0) {
                return response()->json([
                    'message' => 'ID invalide.',
                ], 400);
            }
            
            $ebook = Ebook::with(['categories' => function ($q) {
                $q->select('categories.id', 'categories.name', 'categories.slug');
            }])->findOrFail($ebookId);
            
            $user = auth()->user();

            return response()->json([
                'ebook' => $ebook,
                'can_download' => $user?->hasActiveSubscription() ?? false,
            ]);
        } catch (\Exception $e) {
            \Log::error('Error fetching ebook', [
                'ebook_id' => $ebookId ?? $id ?? null,
                'raw_id' => $id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'message' => 'Ebook non trouvé.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 404);
        }
    }

    /**
     * Search ebooks.
     */
    public function search(Request $request): JsonResponse
    {
        try {
            $query = $request->get('q', '');
            
            if (empty($query)) {
                return response()->json([
                    'data' => [],
                    'total' => 0,
                ]);
            }
            
            $ebooks = Ebook::with(['categories' => function ($q) {
                $q->select('categories.id', 'categories.name', 'categories.slug');
            }])
                ->where('is_active', true)
                ->where(function ($q) use ($query) {
                    $q->where('title', 'like', "%{$query}%")
                      ->orWhere('author', 'like', "%{$query}%")
                      ->orWhere('description', 'like', "%{$query}%");
                })
                ->paginate(20);

            return response()->json($ebooks);
        } catch (\Exception $e) {
            \Log::error('Error searching ebooks', [
                'query' => $request->get('q'),
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'message' => 'Erreur lors de la recherche.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get featured ebooks.
     */
    public function featured(): JsonResponse
    {
        try {
            \Log::info('EbookController::featured - Début de la requête');
            
            // Commencer avec une requête simple
            $query = Ebook::where('is_active', true)
                ->where('is_featured', true)
                ->latest()
                ->take(12);
            
            \Log::info('EbookController::featured - Requête de base créée', [
                'count' => $query->count(),
            ]);
            
            // Charger les catégories séparément pour éviter les erreurs
            try {
                $query->with(['categories' => function ($q) {
                    $q->select('categories.id', 'categories.name', 'categories.slug');
                }]);
                \Log::info('EbookController::featured - Relation categories chargée');
            } catch (\Exception $relationError) {
                \Log::warning('Failed to load categories relation in featured', [
                    'error' => $relationError->getMessage(),
                    'file' => $relationError->getFile(),
                    'line' => $relationError->getLine(),
                ]);
            }
            
            $ebooks = $query->get();
            
            \Log::info('EbookController::featured - Ebooks récupérés', [
                'count' => $ebooks->count(),
            ]);
            
            // Si aucun ebook, retourner un tableau vide
            if ($ebooks->isEmpty()) {
                \Log::info('EbookController::featured - Aucun ebook featured trouvé');
                return response()->json([]);
            }

            // Formater les données manuellement pour éviter les erreurs de sérialisation
            $formattedEbooks = $ebooks->map(function ($ebook) {
                try {
                    // Charger les catégories manuellement si nécessaire
                    if (!$ebook->relationLoaded('categories')) {
                        try {
                            $ebook->load(['categories' => function ($q) {
                                $q->select('categories.id', 'categories.name', 'categories.slug');
                            }]);
                        } catch (\Exception $e) {
                            $ebook->setRelation('categories', collect([]));
                        }
                    }
                    
                    // S'assurer que cover_image_url est accessible
                    $coverUrl = null;
                    try {
                        $coverUrl = $ebook->cover_image_url;
                    } catch (\Exception $e) {
                        \Log::warning('Failed to get cover_image_url in featured', [
                            'ebook_id' => $ebook->id,
                            'error' => $e->getMessage(),
                        ]);
                        $coverUrl = $ebook->getRawOriginal('cover_image_url') ?? null;
                    }
                    
                    return [
                        'id' => $ebook->id,
                        'title' => $ebook->title,
                        'slug' => $ebook->slug,
                        'author' => $ebook->author,
                        'description' => $ebook->description,
                        'cover_image_url' => $coverUrl,
                        'total_pages' => $ebook->total_pages ?? $ebook->pages ?? 0,
                        'preview_pages' => $ebook->preview_pages ?? $ebook->free_preview_pages ?? 0,
                        'is_featured' => $ebook->is_featured ?? false,
                        'category' => $ebook->categories->first() ? [
                            'id' => $ebook->categories->first()->id,
                            'name' => $ebook->categories->first()->name,
                            'slug' => $ebook->categories->first()->slug,
                        ] : null,
                        'categories' => $ebook->categories->map(function ($cat) {
                            return [
                                'id' => $cat->id,
                                'name' => $cat->name,
                                'slug' => $cat->slug,
                            ];
                        })->toArray(),
                    ];
                } catch (\Exception $e) {
                    \Log::error('Error formatting featured ebook', [
                        'ebook_id' => $ebook->id ?? null,
                        'error' => $e->getMessage(),
                    ]);
                    return [
                        'id' => $ebook->id ?? 0,
                        'title' => $ebook->title ?? 'Titre inconnu',
                        'author' => $ebook->author ?? 'Auteur inconnu',
                        'cover_image_url' => null,
                        'categories' => [],
                    ];
                }
            });

            return response()->json($formattedEbooks->values()->toArray());
        } catch (\Exception $e) {
            \Log::error('Error fetching featured ebooks', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'Erreur lors de la récupération des ebooks mis en avant.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get new releases (nouveautés) - Last 30 days.
     */
    public function newReleases(): JsonResponse
    {
        try {
            \Log::info('EbookController::newReleases - Début de la requête');
            
            $query = Ebook::where('is_active', true)
                ->where('created_at', '>=', now()->subDays(30)) // Ebooks créés dans les 30 derniers jours
                ->latest('created_at')
                ->take(20);
            
            // Charger les catégories
            try {
                $query->with(['categories' => function ($q) {
                    $q->select('categories.id', 'categories.name', 'categories.slug');
                }]);
            } catch (\Exception $relationError) {
                \Log::warning('Failed to load categories relation in newReleases', [
                    'error' => $relationError->getMessage(),
                ]);
            }
            
            $ebooks = $query->get();
            
            if ($ebooks->isEmpty()) {
                return response()->json([]);
            }

            // Formater les données manuellement
            $formattedEbooks = $ebooks->map(function ($ebook) {
                try {
                    if (!$ebook->relationLoaded('categories')) {
                        try {
                            $ebook->load(['categories' => function ($q) {
                                $q->select('categories.id', 'categories.name', 'categories.slug');
                            }]);
                        } catch (\Exception $e) {
                            $ebook->setRelation('categories', collect([]));
                        }
                    }
                    
                    $coverUrl = null;
                    try {
                        $coverUrl = $ebook->cover_image_url;
                    } catch (\Exception $e) {
                        $coverUrl = $ebook->getRawOriginal('cover_image_url') ?? null;
                    }
                    
                    return [
                        'id' => $ebook->id,
                        'title' => $ebook->title,
                        'slug' => $ebook->slug,
                        'author' => $ebook->author,
                        'description' => $ebook->description,
                        'cover_image_url' => $coverUrl,
                        'total_pages' => $ebook->total_pages ?? 0,
                        'preview_pages' => $ebook->preview_pages ?? 0,
                        'is_featured' => $ebook->is_featured ?? false,
                        'created_at' => $ebook->created_at?->toIso8601String(),
                        'published_at' => $ebook->published_at?->toIso8601String(),
                        'categories' => $ebook->categories->map(function ($cat) {
                            return [
                                'id' => $cat->id,
                                'name' => $cat->name,
                                'slug' => $cat->slug,
                            ];
                        })->toArray(),
                    ];
                } catch (\Exception $e) {
                    \Log::error('Error formatting new release ebook', [
                        'ebook_id' => $ebook->id ?? null,
                        'error' => $e->getMessage(),
                    ]);
                    return null;
                }
            })->filter();

            return response()->json($formattedEbooks->values());
        } catch (\Exception $e) {
            \Log::error('Error fetching new releases', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'message' => 'Erreur lors de la récupération des nouveautés.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get ebooks by category.
     */
    public function getByCategory(int $categoryId): JsonResponse
    {
        try {
            $ebooks = Ebook::with(['categories' => function ($q) {
                $q->select('categories.id', 'categories.name', 'categories.slug');
            }])
                ->where('is_active', true)
                ->whereHas('categories', function ($q) use ($categoryId) {
                    $q->where('categories.id', $categoryId);
                })
                ->paginate(20);

            return response()->json($ebooks);
        } catch (\Exception $e) {
            \Log::error('Error fetching ebooks by category', [
                'category_id' => $categoryId,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'message' => 'Erreur lors de la récupération des ebooks par catégorie.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Download ebook (requires active subscription).
     */
    public function download(Request $request, int $id): JsonResponse
    {
        return response()->json([
            'message' => 'Téléchargement autorisé',
            'ebook_id' => $id,
            'user_id' => $request->user()->id,
        ]);
    }

    /**
     * Read ebook (requires active subscription).
     */
    public function read(Request $request, int $id): JsonResponse
    {
        return response()->json([
            'message' => 'Lecture autorisée',
            'ebook_id' => $id,
            'user_id' => $request->user()->id,
        ]);
    }
}
