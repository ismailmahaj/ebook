<?php
/**
 * Script pour vérifier et corriger les chemins d'images des ebooks
 * Usage: php check-ebook-images.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Ebook;

echo "🔍 Vérification des chemins d'images des ebooks...\n";
echo "===================================================\n\n";

try {
    $ebooks = Ebook::all();
    
    if ($ebooks->isEmpty()) {
        echo "❌ Aucun ebook trouvé dans la base de données.\n";
        echo "   Créez des ebooks via l'interface admin.\n";
        exit(0);
    }
    
    echo "📚 Nombre total d'ebooks: " . $ebooks->count() . "\n\n";
    
    $fixed = 0;
    $errors = 0;
    
    foreach ($ebooks as $ebook) {
        echo "Ebook ID: {$ebook->id}\n";
        echo "  Titre: {$ebook->title}\n";
        
        // Vérifier la valeur brute dans la base
        $rawCoverUrl = $ebook->getRawOriginal('cover_image_url');
        echo "  Cover URL (raw DB): " . ($rawCoverUrl ?: 'NULL') . "\n";
        
        // Vérifier la valeur après accessor
        try {
            $coverUrl = $ebook->cover_image_url;
            echo "  Cover URL (after accessor): " . ($coverUrl ?: 'NULL') . "\n";
        } catch (\Exception $e) {
            echo "  ❌ Erreur accessor: " . $e->getMessage() . "\n";
            $errors++;
            continue;
        }
        
        // Vérifier si l'image pointe vers placeholder ou est vide
        if (empty($rawCoverUrl) || 
            $rawCoverUrl === '/placeholder-book.jpg' || 
            $rawCoverUrl === 'placeholder-book.jpg' ||
            str_contains($rawCoverUrl, 'placeholder')) {
            echo "  ⚠️  URL placeholder ou vide détectée\n";
            
            // Chercher si l'image existe dans storage/app/public/covers
            $possibleFilenames = [
                "cover_{$ebook->id}_*.png",
                "cover_{$ebook->id}_*.jpg",
                "cover_{$ebook->id}_*.jpeg",
            ];
            
            $found = false;
            $coversPath = storage_path('app/public/covers');
            
            if (is_dir($coversPath)) {
                $files = glob($coversPath . "/cover_{$ebook->id}_*");
                if (!empty($files)) {
                    $imageFile = basename($files[0]);
                    echo "  ✅ Image trouvée: {$imageFile}\n";
                    
                    // Générer la bonne URL
                    $baseUrl = config('app.url', 'http://localhost:8000');
                    $newUrl = $baseUrl . '/storage/covers/' . $imageFile;
                    
                    echo "  🔧 Correction de l'URL: {$newUrl}\n";
                    $ebook->cover_image_url = '/storage/covers/' . $imageFile;
                    $ebook->save();
                    echo "  ✅ URL corrigée dans la base de données\n";
                    $fixed++;
                    $found = true;
                }
            }
            
            if (!$found) {
                echo "  ❌ Aucune image trouvée dans storage/app/public/covers pour cet ebook\n";
                $errors++;
            }
        } else {
            // Vérifier si l'URL est valide
            if (str_starts_with($rawCoverUrl, 'http://') || str_starts_with($rawCoverUrl, 'https://')) {
                // URL complète, vérifier si elle est accessible
                echo "  ✓ URL complète détectée\n";
            } elseif (str_starts_with($rawCoverUrl, '/storage')) {
                // Chemin relatif, c'est correct mais doit être transformé par l'accessor
                echo "  ✓ Chemin relatif détecté (/storage/...)\n";
            } else {
                echo "  ⚠️  Format d'URL inattendu\n";
            }
        }
        
        echo "\n";
    }
    
    echo "===================================================\n";
    echo "✅ Ebooks corrigés: {$fixed}\n";
    echo "❌ Ebooks avec erreurs: {$errors}\n";
    echo "\n";
    
    if ($fixed > 0) {
        echo "🎉 Les chemins d'images ont été corrigés !\n";
        echo "   Rechargez votre application web et mobile.\n";
    } else {
        echo "ℹ️  Aucune correction nécessaire ou aucune image trouvée.\n";
    }
    
} catch (\Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    echo "Fichier: " . $e->getFile() . ":" . $e->getLine() . "\n";
    exit(1);
}
