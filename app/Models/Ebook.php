<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Ebook extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'title',
        'slug',
        'author',
        'description',
        'isbn',
        'cover_image_url',
        'pdf_file_path',
        'pdf_file_size',
        'total_pages',
        'preview_pages',
        'published_at',
        'is_featured',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($ebook) {
            if (empty($ebook->slug)) {
                $ebook->slug = Str::slug($ebook->title);
            }
        });

        static::updating(function ($ebook) {
            if ($ebook->isDirty('title') && empty($ebook->slug)) {
                $ebook->slug = Str::slug($ebook->title);
            }
        });
    }

    /**
     * Get the categories for the ebook.
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'ebook_category');
    }

    /**
     * Get the views for the ebook.
     */
    public function views(): HasMany
    {
        return $this->hasMany(EbookView::class);
    }

    /**
     * Get the favorites for the ebook.
     */
    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    /**
     * Get the reading progress for the ebook.
     */
    public function readingProgress(): HasMany
    {
        return $this->hasMany(ReadingProgress::class);
    }

    /**
     * Get the total number of views.
     */
    public function getTotalViewsAttribute(): int
    {
        return $this->views()->count();
    }

    /**
     * Get the total number of unique views.
     */
    public function getUniqueViewsAttribute(): int
    {
        return $this->views()->distinct('user_id', 'ip_address')->count();
    }

    /**
     * Scope a query to only include active ebooks.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include featured ebooks.
     */
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    /**
     * Scope a query to only include published ebooks.
     */
    public function scopePublished($query)
    {
        return $query->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * Get the cover image URL attribute with automatic correction.
     * This accessor receives the raw value from the database column 'cover_image_url'.
     * It automatically converts relative paths to full URLs using the current request host.
     * 
     * IMPORTANT: This accessor is called automatically when serializing the model to JSON.
     * It must never throw an exception or the entire response will fail with 500.
     */
    public function getCoverImageUrlAttribute($value)
    {
        try {
            // Si aucune valeur stockée, retourner null
            if (empty($value)) {
                return null;
            }

            // Si l'URL commence déjà par http:// ou https://, la retourner telle quelle
            if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
                return $value;
            }

            // Obtenir l'URL de base de manière sécurisée
            // Utiliser l'host de la requête actuelle pour que les images soient accessibles depuis l'app mobile
            $baseUrl = null;
            
            try {
                // Vérifier si on est dans un contexte HTTP (pas console/queue)
                if (!app()->runningInConsole() && function_exists('request') && request()) {
                    $scheme = request()->getScheme(); // http ou https
                    $host = request()->getHost(); // localhost, 172.20.10.3, etc.
                    $port = request()->getPort(); // 8000, null, etc.
                    
                    // En développement local, forcer le port 8000 pour localhost
                    if (in_array($host, ['localhost', '127.0.0.1']) && (!$port || $port == 80 || $port == 443)) {
                        $port = 8000;
                    }
                    
                    // Construire l'URL avec le port si nécessaire (pour le développement local)
                    if ($port && !in_array($port, [80, 443])) {
                        $baseUrl = "{$scheme}://{$host}:{$port}";
                    } else {
                        $baseUrl = "{$scheme}://{$host}";
                    }
                }
            } catch (\Exception $e) {
                // Si request() n'est pas disponible (console, queue, etc.), utiliser null
                \Log::debug('Failed to get request host in cover_image_url accessor', [
                    'error' => $e->getMessage(),
                ]);
                $baseUrl = null;
            }

            // Fallback vers config/app.url si l'URL de la requête n'est pas disponible
            if (!$baseUrl) {
                $appUrl = config('app.url', 'http://localhost:8000');
                // S'assurer que localhost a toujours le port 8000 en développement
                if (str_contains($appUrl, 'localhost') && !str_contains($appUrl, ':8000')) {
                    $appUrl = str_replace('http://localhost', 'http://localhost:8000', $appUrl);
                    $appUrl = str_replace('http://127.0.0.1', 'http://127.0.0.1:8000', $appUrl);
                }
                // Si APP_URL ne contient pas de port et c'est localhost, ajouter :8000
                if (str_contains($appUrl, 'localhost') && !preg_match('/localhost:\d+/', $appUrl)) {
                    $appUrl = str_replace('http://localhost', 'http://localhost:8000', $appUrl);
                }
                if (str_contains($appUrl, '127.0.0.1') && !preg_match('/127.0.0.1:\d+/', $appUrl)) {
                    $appUrl = str_replace('http://127.0.0.1', 'http://127.0.0.1:8000', $appUrl);
                }
                $baseUrl = $appUrl;
            }
            
            // Vérification finale : s'assurer que localhost a toujours le port 8000 en développement
            if (str_contains($baseUrl, 'localhost') && !str_contains($baseUrl, ':8000') && !str_contains($baseUrl, ':80') && !str_contains($baseUrl, ':443')) {
                $baseUrl = str_replace('http://localhost', 'http://localhost:8000', $baseUrl);
            }
            if (str_contains($baseUrl, '127.0.0.1') && !str_contains($baseUrl, ':8000') && !str_contains($baseUrl, ':80') && !str_contains($baseUrl, ':443')) {
                $baseUrl = str_replace('http://127.0.0.1', 'http://127.0.0.1:8000', $baseUrl);
            }

            // Si c'est un chemin relatif commençant par /storage, le rendre absolu
            if (str_starts_with($value, '/storage')) {
                return $baseUrl . $value;
            }

            // Si c'est un chemin relatif sans slash initial, ajouter /storage/
            if (!str_starts_with($value, '/')) {
                // Si ça commence par 'covers/' ou 'storage/', construire le chemin correctement
                if (str_starts_with($value, 'covers/')) {
                    return $baseUrl . '/storage/' . $value;
                }
                return $baseUrl . '/storage/' . $value;
            }

            // Par défaut : assumer que c'est un chemin de storage
            return $baseUrl . '/storage/' . ltrim($value, '/');
        } catch (\Exception $e) {
            // CRITIQUE: Ne jamais laisser une exception remonter depuis un accessor
            // Sinon, toute la sérialisation JSON échoue avec une erreur 500
            \Log::error('Error in cover_image_url accessor', [
                'raw_value' => $value ?? null,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            
            // Retourner null en cas d'erreur pour éviter de faire planter la réponse
            return null;
        }
    }
}
