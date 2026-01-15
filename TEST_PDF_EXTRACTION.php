<?php

/**
 * Script pour tester l'extraction de texte depuis un PDF
 * 
 * Usage: php TEST_PDF_EXTRACTION.php [ebook_id]
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Ebook;
use App\Http\Controllers\Ebook\EbookTextController;
use Illuminate\Support\Facades\Storage;

$ebookId = $argv[1] ?? 2; // Par défaut, ebook ID 2

echo "=== Test d'extraction de texte PDF pour l'ebook ID: {$ebookId} ===\n\n";

try {
    $ebook = Ebook::findOrFail($ebookId);
    
    echo "📚 Ebook trouvé:\n";
    echo "  - ID: {$ebook->id}\n";
    echo "  - Titre: {$ebook->title}\n";
    echo "  - Auteur: {$ebook->author}\n";
    echo "  - Description: " . substr($ebook->description ?? 'N/A', 0, 100) . "...\n";
    echo "  - PDF Path (DB): {$ebook->pdf_file_path}\n\n";
    
    if (!$ebook->pdf_file_path) {
        echo "❌ ERREUR: Le champ pdf_file_path est vide dans la base de données!\n";
        exit(1);
    }
    
    // Vérifier que le fichier existe
    $exists = Storage::disk('local')->exists($ebook->pdf_file_path);
    echo "📄 Vérification du fichier PDF:\n";
    echo "  - Existe dans Storage: " . ($exists ? "✅ OUI" : "❌ NON") . "\n";
    
    if (!$exists) {
        echo "\n❌ Le fichier PDF n'existe pas!\n";
        exit(1);
    }
    
    $fullPath = Storage::disk('local')->path($ebook->pdf_file_path);
    echo "  - Chemin complet: {$fullPath}\n";
    echo "  - File exists: " . (file_exists($fullPath) ? "✅ OUI" : "❌ NON") . "\n";
    
    if (!file_exists($fullPath)) {
        echo "\n❌ Le fichier n'existe pas à ce chemin!\n";
        exit(1);
    }
    
    $fileSize = filesize($fullPath);
    echo "  - Taille: " . number_format($fileSize) . " bytes (" . round($fileSize / 1024, 2) . " KB)\n";
    echo "  - Lisible: " . (is_readable($fullPath) ? "✅ OUI" : "❌ NON") . "\n\n";
    
    // Vérifier si smalot/pdfparser est installé
    echo "🔍 Vérification de smalot/pdfparser:\n";
    if (!class_exists('\Smalot\PdfParser\Parser')) {
        echo "  ❌ Classe Parser non trouvée!\n";
        echo "  💡 Exécutez: composer require smalot/pdfparser\n";
        exit(1);
    }
    echo "  ✅ Classe Parser trouvée\n\n";
    
    // Essayer d'extraire le texte
    echo "📖 Tentative d'extraction du texte...\n";
    
    try {
        $parser = new \Smalot\PdfParser\Parser();
        echo "  ✅ Parser créé\n";
        
        $pdf = $parser->parseFile($fullPath);
        echo "  ✅ PDF parsé avec succès\n";
        
        // Obtenir les détails du PDF
        $details = $pdf->getDetails();
        echo "  📋 Détails du PDF:\n";
        echo "    - Pages: " . ($details['Pages'] ?? 'N/A') . "\n";
        echo "    - Auteur: " . ($details['Author'] ?? 'N/A') . "\n";
        echo "    - Titre: " . ($details['Title'] ?? 'N/A') . "\n\n";
        
        $text = $pdf->getText();
        $textLength = strlen($text ?? '');
        
        echo "  📝 Extraction du texte:\n";
        echo "    - Longueur du texte: " . number_format($textLength) . " caractères\n";
        
        if ($textLength > 0) {
            // Nettoyer le texte
            $cleanedText = preg_replace('/\s+/', ' ', $text);
            $cleanedText = preg_replace('/\n{3,}/', "\n\n", $cleanedText);
            $cleanedText = trim($cleanedText);
            $cleanedLength = strlen($cleanedText);
            
            echo "    - Longueur après nettoyage: " . number_format($cleanedLength) . " caractères\n";
            echo "    - Aperçu du texte (200 premiers caractères):\n";
            echo "      \"" . substr($cleanedText, 0, 200) . "...\"\n\n";
            
            if ($cleanedLength > 200) {
                echo "  ✅ Extraction réussie! Le texte est assez long pour la lecture audio.\n";
                echo "  💡 Ce texte devrait être lu par la synthèse vocale.\n\n";
            } else {
                echo "  ⚠️  Extraction réussie mais texte très court (" . $cleanedLength . " caractères).\n";
                echo "  💡 Le PDF pourrait être une image scannée ou contenir peu de texte.\n\n";
            }
        } else {
            echo "  ❌ Aucun texte extrait! Le PDF pourrait être:\n";
            echo "     - Une image scannée (OCR nécessaire)\n";
            echo "     - Un PDF vide\n";
            echo "     - Un PDF avec du texte non extractible\n\n";
        }
        
    } catch (\Exception $e) {
        echo "  ❌ Erreur lors de l'extraction:\n";
        echo "    - Message: " . $e->getMessage() . "\n";
        echo "    - Fichier: " . $e->getFile() . "\n";
        echo "    - Ligne: " . $e->getLine() . "\n";
        echo "    - Trace:\n";
        $trace = explode("\n", $e->getTraceAsString());
        foreach (array_slice($trace, 0, 5) as $line) {
            echo "      " . $line . "\n";
        }
        exit(1);
    }
    
    // Test de l'API endpoint
    echo "🌐 Test de l'endpoint API:\n";
    echo "  - URL: GET /api/ebooks/{$ebookId}/text\n";
    echo "  - Note: Assurez-vous d'être connecté avec un compte abonné pour tester l'extraction complète.\n\n";
    
    echo "✅ Test terminé!\n";
    
} catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
    echo "❌ ERREUR: Ebook ID {$ebookId} non trouvé!\n";
    exit(1);
} catch (\Exception $e) {
    echo "❌ ERREUR: " . $e->getMessage() . "\n";
    echo "Fichier: " . $e->getFile() . ":" . $e->getLine() . "\n";
    exit(1);
}
