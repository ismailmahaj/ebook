<?php

/**
 * Script pour vérifier et corriger les URLs d'images dans la base de données
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Ebook;

echo "--- Vérification des URLs d'images ---\n\n";

$ebooks = Ebook::all();

foreach ($ebooks as $ebook) {
    echo "Ebook ID: {$ebook->id}\n";
    echo "Titre: {$ebook->title}\n";
    echo "URL actuelle: " . ($ebook->cover_image_url ?? 'NULL') . "\n";
    
    // Vérifier si l'URL contient le port
    if ($ebook->cover_image_url && !str_contains($ebook->cover_image_url, ':8000')) {
        echo "⚠️  URL incorrecte (manque le port 8000)\n";
        
        // Corriger l'URL
        $correctedUrl = str_replace('http://localhost/storage', 'http://localhost:8000/storage', $ebook->cover_image_url);
        $correctedUrl = str_replace('https://localhost/storage', 'https://localhost:8000/storage', $correctedUrl);
        
        if ($correctedUrl !== $ebook->cover_image_url) {
            $ebook->cover_image_url = $correctedUrl;
            $ebook->save();
            echo "✅ URL corrigée: {$correctedUrl}\n";
        }
    } else {
        echo "✅ URL correcte\n";
    }
    
    // Vérifier si le fichier existe
    if ($ebook->cover_image_url) {
        $urlParts = parse_url($ebook->cover_image_url);
        $path = $urlParts['path'] ?? '';
        
        // Extraire le nom du fichier
        $filename = basename($path);
        $filePath = storage_path('app/public/covers/' . $filename);
        
        if (file_exists($filePath)) {
            echo "✅ Fichier existe: {$filePath}\n";
        } else {
            echo "❌ Fichier n'existe pas: {$filePath}\n";
        }
    }
    
    echo "\n";
}

echo "--- Fin de la vérification ---\n";
