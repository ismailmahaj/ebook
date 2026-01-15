<?php

/**
 * Script pour vider le cache de texte extrait des PDFs
 * 
 * Usage: php CLEAR_TEXT_CACHE.php [ebook_id]
 *        php CLEAR_TEXT_CACHE.php  (vide tout le cache)
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Cache;

$ebookId = $argv[1] ?? null;

if ($ebookId) {
    // Vider le cache pour un ebook spécifique
    $cacheKey = "ebook_text_{$ebookId}";
    $cached = Cache::get($cacheKey);
    
    if ($cached) {
        Cache::forget($cacheKey);
        echo "✅ Cache vidé pour l'ebook ID {$ebookId}\n";
        echo "   Texte en cache: " . strlen($cached) . " caractères\n";
    } else {
        echo "ℹ️  Aucun cache trouvé pour l'ebook ID {$ebookId}\n";
    }
} else {
    // Vider tous les caches de texte d'ebooks
    echo "Vidage de tous les caches de texte d'ebooks...\n";
    
    // Note: Laravel Cache ne fournit pas de méthode native pour lister toutes les clés
    // Il faut utiliser Redis directement ou supprimer le cache complet
    // Pour simplifier, on utilise cache:clear
    echo "💡 Utilisez: php artisan cache:clear\n";
    echo "   Ou videz manuellement le cache Redis/Fichier\n";
}
