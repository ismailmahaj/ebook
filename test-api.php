<?php
/**
 * Script de test rapide pour vérifier que l'API fonctionne
 * Utilisation: php test-api.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "🧪 Test de l'API Laravel\n";
echo "========================\n\n";

try {
    // Test 1: Vérifier que les ebooks existent
    echo "1. Vérification des ebooks dans la base...\n";
    $ebookCount = \App\Models\Ebook::count();
    echo "   ✓ Nombre d'ebooks: {$ebookCount}\n\n";

    if ($ebookCount === 0) {
        echo "   ⚠️  Aucun ebook dans la base. Créez-en via l'interface admin.\n\n";
    }

    // Test 2: Vérifier les ebooks actifs
    echo "2. Vérification des ebooks actifs...\n";
    $activeCount = \App\Models\Ebook::where('is_active', true)->count();
    echo "   ✓ Nombre d'ebooks actifs: {$activeCount}\n\n";

    if ($activeCount === 0) {
        echo "   ⚠️  Aucun ebook actif. Activez des ebooks dans la base.\n\n";
    }

    // Test 3: Vérifier la relation categories
    echo "3. Test de la relation categories...\n";
    $ebook = \App\Models\Ebook::with('categories')->first();
    if ($ebook) {
        echo "   ✓ Ebook trouvé: {$ebook->title}\n";
        echo "   ✓ Catégories: " . $ebook->categories->count() . "\n\n";
    } else {
        echo "   ⚠️  Aucun ebook trouvé\n\n";
    }

    // Test 4: Test de l'accessor cover_image_url
    echo "4. Test de l'accessor cover_image_url...\n";
    if ($ebook) {
        try {
            $coverUrl = $ebook->cover_image_url;
            echo "   ✓ cover_image_url: " . ($coverUrl ?: 'null') . "\n\n";
        } catch (\Exception $e) {
            echo "   ❌ Erreur: " . $e->getMessage() . "\n\n";
        }
    }

    // Test 5: Simuler la requête index()
    echo "5. Test de la méthode index() du contrôleur...\n";
    try {
        $query = \App\Models\Ebook::with(['categories' => function ($q) {
            $q->select('categories.id', 'categories.name', 'categories.slug');
        }])
            ->where('is_active', true);

        $ebooks = $query->take(5)->get();
        echo "   ✓ Ebooks récupérés: " . $ebooks->count() . "\n";
        
        // Test de la sérialisation JSON
        $json = $ebooks->toJson(JSON_PRETTY_PRINT);
        echo "   ✓ Sérialisation JSON réussie\n\n";
        
    } catch (\Exception $e) {
        echo "   ❌ Erreur: " . $e->getMessage() . "\n";
        echo "   Fichier: " . $e->getFile() . ":" . $e->getLine() . "\n\n";
        echo "   Trace:\n";
        echo $e->getTraceAsString() . "\n\n";
    }

    // Test 6: Test de la méthode featured()
    echo "6. Test de la méthode featured()...\n";
    try {
        $featured = \App\Models\Ebook::with(['categories' => function ($q) {
            $q->select('categories.id', 'categories.name', 'categories.slug');
        }])
            ->where('is_active', true)
            ->where('is_featured', true)
            ->latest()
            ->take(12)
            ->get();

        echo "   ✓ Ebooks featured récupérés: " . $featured->count() . "\n";
        
        // Test de la sérialisation JSON
        $json = $featured->toJson(JSON_PRETTY_PRINT);
        echo "   ✓ Sérialisation JSON réussie\n\n";
        
    } catch (\Exception $e) {
        echo "   ❌ Erreur: " . $e->getMessage() . "\n";
        echo "   Fichier: " . $e->getFile() . ":" . $e->getLine() . "\n\n";
        echo "   Trace:\n";
        echo $e->getTraceAsString() . "\n\n";
    }

    echo "✅ Tests terminés!\n";

} catch (\Exception $e) {
    echo "❌ Erreur fatale: " . $e->getMessage() . "\n";
    echo "Fichier: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "\nTrace complète:\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
