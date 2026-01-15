<?php

/**
 * Script pour vérifier si un fichier PDF existe pour un ebook
 * 
 * Usage: php CHECK_PDF_FILE.php [ebook_id]
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Ebook;
use Illuminate\Support\Facades\Storage;

$ebookId = $argv[1] ?? 1;

echo "=== Vérification du PDF pour l'ebook ID: {$ebookId} ===\n\n";

try {
    $ebook = Ebook::findOrFail($ebookId);
    
    echo "Ebook trouvé:\n";
    echo "  - ID: {$ebook->id}\n";
    echo "  - Titre: {$ebook->title}\n";
    echo "  - PDF Path (DB): {$ebook->pdf_file_path}\n\n";
    
    if (!$ebook->pdf_file_path) {
        echo "❌ ERREUR: Le champ pdf_file_path est vide dans la base de données!\n";
        exit(1);
    }
    
    // Vérifier avec Storage
    $exists = Storage::disk('local')->exists($ebook->pdf_file_path);
    echo "Vérification Storage::exists(): " . ($exists ? "✅ OUI" : "❌ NON") . "\n";
    
    // Vérifier le chemin complet
    $fullPath = Storage::disk('local')->path($ebook->pdf_file_path);
    echo "Chemin complet: {$fullPath}\n";
    echo "Fichier existe (file_exists): " . (file_exists($fullPath) ? "✅ OUI" : "❌ NON") . "\n";
    
    if (file_exists($fullPath)) {
        echo "Taille: " . filesize($fullPath) . " bytes\n";
        echo "Permissions: " . substr(sprintf('%o', fileperms($fullPath)), -4) . "\n";
        echo "Lisible: " . (is_readable($fullPath) ? "✅ OUI" : "❌ NON") . "\n";
    } else {
        echo "\n❌ Le fichier n'existe pas à ce chemin!\n";
        echo "Vérifiez que le fichier a bien été uploadé.\n";
    }
    
} catch (\Exception $e) {
    echo "❌ ERREUR: " . $e->getMessage() . "\n";
    exit(1);
}
