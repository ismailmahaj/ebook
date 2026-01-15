<?php
/**
 * Script pour corriger TOUS les chemins d'images des ebooks
 * Usage: php fix-all-ebook-images.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Ebook;
use Illuminate\Support\Facades\Storage;

echo "🔧 Correction des chemins d'images de tous les ebooks...\n";
echo "========================================================\n\n";

try {
    $ebooks = Ebook::all();
    
    if ($ebooks->isEmpty()) {
        echo "❌ Aucun ebook trouvé dans la base de données.\n";
        exit(0);
    }
    
    echo "📚 Nombre total d'ebooks: " . $ebooks->count() . "\n\n";
    
    $fixed = 0;
    $notFound = 0;
    $alreadyCorrect = 0;
    
    $coversPath = storage_path('app/public/covers');
    
    if (!is_dir($coversPath)) {
        echo "❌ Le dossier {$coversPath} n'existe pas !\n";
        echo "   Créez-le avec: mkdir -p {$coversPath}\n";
        exit(1);
    }
    
    // Lister tous les fichiers d'images dans covers/
    $allImages = glob($coversPath . '/cover_*.{png,jpg,jpeg}', GLOB_BRACE);
    
    echo "📁 Images trouvées dans covers/: " . count($allImages) . "\n\n";
    
    foreach ($ebooks as $ebook) {
        echo "Ebook ID: {$ebook->id} - {$ebook->title}\n";
        
        $rawCoverUrl = $ebook->getRawOriginal('cover_image_url');
        echo "  URL actuelle (raw): " . ($rawCoverUrl ?: 'NULL') . "\n";
        
        // Vérifier si l'URL est vide, null ou placeholder
        if (empty($rawCoverUrl) || 
            $rawCoverUrl === '/placeholder-book.jpg' || 
            $rawCoverUrl === 'placeholder-book.jpg' ||
            str_contains($rawCoverUrl, 'placeholder')) {
            
            echo "  ⚠️  URL vide ou placeholder détectée\n";
            
            // Chercher une image correspondante
            $foundImage = null;
            
            // Chercher cover_{ebook_id}_*
            foreach ($allImages as $imagePath) {
                $basename = basename($imagePath);
                if (preg_match('/^cover_' . $ebook->id . '_/', $basename)) {
                    $foundImage = $basename;
                    break;
                }
            }
            
            // Si pas trouvé, chercher cover_1_* (première image trouvée)
            if (!$foundImage && $ebook->id == 1 && !empty($allImages)) {
                $foundImage = basename($allImages[0]);
                echo "  ℹ️  Utilisation de la première image trouvée: {$foundImage}\n";
            }
            
            if ($foundImage) {
                $newPath = '/storage/covers/' . $foundImage;
                echo "  ✅ Image trouvée: {$foundImage}\n";
                echo "  🔧 Correction du chemin: {$newPath}\n";
                
                $ebook->cover_image_url = $newPath;
                $ebook->save();
                
                // Vérifier que l'accessor génère bien l'URL complète
                $generatedUrl = $ebook->cover_image_url;
                echo "  ✅ URL générée (accessor): {$generatedUrl}\n";
                
                $fixed++;
            } else {
                echo "  ❌ Aucune image trouvée pour cet ebook\n";
                $notFound++;
            }
        } else {
            // Vérifier si l'URL est déjà correcte (commence par /storage ou http)
            if (str_starts_with($rawCoverUrl, '/storage') || 
                str_starts_with($rawCoverUrl, 'http://') || 
                str_starts_with($rawCoverUrl, 'https://')) {
                echo "  ✓ URL déjà correcte\n";
                
                // Si c'est une URL complète avec localhost sans port, la corriger
                if (str_starts_with($rawCoverUrl, 'http://localhost/storage') && 
                    !str_contains($rawCoverUrl, ':8000')) {
                    echo "  ⚠️  URL complète sans port détectée, conversion en chemin relatif\n";
                    $relativePath = str_replace('http://localhost', '', $rawCoverUrl);
                    $relativePath = str_replace('http://localhost:8000', '', $relativePath);
                    $ebook->cover_image_url = $relativePath;
                    $ebook->save();
                    echo "  ✅ Chemin corrigé: {$relativePath}\n";
                    $fixed++;
                } else {
                    $alreadyCorrect++;
                }
            } else {
                echo "  ⚠️  Format d'URL inattendu\n";
            }
        }
        
        echo "\n";
    }
    
    echo "========================================================\n";
    echo "✅ Statistiques:\n";
    echo "   - Ebooks corrigés: {$fixed}\n";
    echo "   - Ebooks déjà corrects: {$alreadyCorrect}\n";
    echo "   - Ebooks sans image: {$notFound}\n";
    echo "\n";
    
    if ($fixed > 0) {
        echo "🎉 Les chemins d'images ont été corrigés !\n";
        echo "   Rechargez votre application web et mobile.\n";
    } else if ($notFound > 0) {
        echo "⚠️  Certains ebooks n'ont pas d'image correspondante.\n";
        echo "   Assurez-vous que les images existent dans: {$coversPath}\n";
    } else {
        echo "ℹ️  Tous les ebooks ont déjà des chemins corrects.\n";
    }
    
    echo "\n";
    echo "📝 Pour vérifier les URLs corrigées:\n";
    echo "   php artisan tinker\n";
    echo "   \$ebook = \\App\\Models\\Ebook::first();\n";
    echo "   echo \$ebook->cover_image_url;\n";
    
} catch (\Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    echo "Fichier: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "\nTrace:\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
