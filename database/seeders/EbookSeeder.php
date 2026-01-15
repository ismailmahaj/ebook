<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Ebook;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class EbookSeeder extends Seeder
{
    /**
     * Liste de livres fictifs avec leurs détails
     */
    private array $ebooks = [
        // Fiction
        ['title' => 'L\'Ombre du Passé', 'author' => 'Sophie Laurent', 'description' => 'Un thriller psychologique captivant qui explore les secrets familiaux et les révélations inattendues.', 'pages' => 320, 'category' => 'Fiction'],
        ['title' => 'Le Jardin Secret', 'author' => 'Marie Dubois', 'description' => 'Une histoire d\'amour et de mystère dans un jardin français du XVIIIe siècle.', 'pages' => 280, 'category' => 'Fiction'],
        ['title' => 'Les Portes du Temps', 'author' => 'Jean-Pierre Martin', 'description' => 'Un voyage dans le temps qui change tout ce que l\'on pensait connaître de l\'histoire.', 'pages' => 450, 'category' => 'Fiction'],
        
        // Science-Fiction
        ['title' => 'Nexus : La Nouvelle Frontière', 'author' => 'Alexandre Chen', 'description' => 'En 2150, l\'humanité découvre une nouvelle dimension qui pourrait changer l\'univers tel qu\'on le connaît.', 'pages' => 380, 'category' => 'Science-Fiction'],
        ['title' => 'L\'Étoile Perdue', 'author' => 'Sarah Johnson', 'description' => 'Une mission spatiale vers une étoile mystérieuse révèle des secrets sur les origines de la vie.', 'pages' => 420, 'category' => 'Science-Fiction'],
        ['title' => 'Cyborg : L\'Ère de l\'Hybridation', 'author' => 'David Kim', 'description' => 'Une dystopie où les humains et les machines fusionnent pour survivre.', 'pages' => 350, 'category' => 'Science-Fiction'],
        ['title' => 'Le Paradoxe Temporel', 'author' => 'Emma Thompson', 'description' => 'Des scientifiques découvrent comment voyager dans le temps, mais chaque voyage a un prix.', 'pages' => 400, 'category' => 'Science-Fiction'],
        ['title' => 'Mars : La Première Colonie', 'author' => 'Michael Brown', 'description' => 'Le récit épique de la première colonie humaine sur Mars et des défis qu\'elle rencontre.', 'pages' => 480, 'category' => 'Science-Fiction'],
        
        // Romance
        ['title' => 'Coup de Foudre à Paris', 'author' => 'Amélie Rousseau', 'description' => 'Une romance passionnée qui se déroule dans les rues de Paris.', 'pages' => 260, 'category' => 'Romance'],
        ['title' => 'L\'Amour au Cœur de l\'Été', 'author' => 'Claire Moreau', 'description' => 'Deux âmes solitaires se rencontrent pendant un été inoubliable en Provence.', 'pages' => 290, 'category' => 'Romance'],
        ['title' => 'Les Promesses du Cœur', 'author' => 'Julie Bernard', 'description' => 'Une histoire d\'amour qui traverse les épreuves et les obstacles de la vie.', 'pages' => 310, 'category' => 'Romance'],
        ['title' => 'Rendez-vous à Venise', 'author' => 'Isabelle Petit', 'description' => 'Un amour interdit dans la ville des canaux et des ponts.', 'pages' => 275, 'category' => 'Romance'],
        ['title' => 'Le Secret de l\'Amour', 'author' => 'Camille Lefebvre', 'description' => 'Quand le passé refait surface, l\'amour peut-il survivre ?', 'pages' => 300, 'category' => 'Romance'],
        
        // Thriller
        ['title' => 'Le Code du Silence', 'author' => 'Thomas Durand', 'description' => 'Un agent secret doit déjouer un complot qui menace la sécurité mondiale.', 'pages' => 400, 'category' => 'Thriller'],
        ['title' => 'Trahison à Haut Niveau', 'author' => 'Nicolas Lefort', 'description' => 'Un policier découvre une conspiration qui va jusqu\'aux plus hauts sommets de l\'État.', 'pages' => 380, 'category' => 'Thriller'],
        ['title' => 'La Maison des Ombres', 'author' => 'Lucas Moreau', 'description' => 'Une enquête sur des meurtres non résolus dans une maison hantée.', 'pages' => 350, 'category' => 'Thriller'],
        ['title' => 'Le Réseau Secret', 'author' => 'Antoine Rousseau', 'description' => 'Un hacker découvre un réseau criminel international lors d\'une mission.', 'pages' => 420, 'category' => 'Thriller'],
        ['title' => 'Double Jeu', 'author' => 'Vincent Martin', 'description' => 'Un infiltré dans une organisation criminelle doit garder son identité secrète.', 'pages' => 390, 'category' => 'Thriller'],
        
        // Mystère
        ['title' => 'L\'Énigme du Manoir', 'author' => 'Charlotte Dubois', 'description' => 'Un détective amateur résout un mystère vieux de 50 ans dans un manoir isolé.', 'pages' => 330, 'category' => 'Mystère'],
        ['title' => 'Les Disparus de la Forêt', 'author' => 'Marc Lefebvre', 'description' => 'Des personnes disparaissent mystérieusement dans une forêt qui cache un secret.', 'pages' => 360, 'category' => 'Mystère'],
        ['title' => 'Le Message Codé', 'author' => 'Émilie Bernard', 'description' => 'Un message crypté mène à la découverte d\'un trésor légendaire.', 'pages' => 340, 'category' => 'Mystère'],
        ['title' => 'L\'Affaire Non Classée', 'author' => 'Julien Petit', 'description' => 'Une affaire classée résurgit avec de nouveaux indices troublants.', 'pages' => 370, 'category' => 'Mystère'],
        
        // Biographie
        ['title' => 'Vie d\'un Génie Moderne', 'author' => 'Robert Smith', 'description' => 'La biographie complète d\'un entrepreneur visionnaire qui a changé le monde.', 'pages' => 450, 'category' => 'Biographie'],
        ['title' => 'Mémoires d\'un Artiste', 'author' => 'Patricia White', 'description' => 'Les souvenirs intimes d\'un artiste célèbre à travers les décennies.', 'pages' => 380, 'category' => 'Biographie'],
        ['title' => 'De Zéro à Héros', 'author' => 'James Wilson', 'description' => 'L\'histoire inspirante d\'une personne qui a surmonté tous les obstacles.', 'pages' => 320, 'category' => 'Biographie'],
        
        // Histoire
        ['title' => 'La Révolution Française Revisitée', 'author' => 'Pierre Dubois', 'description' => 'Une analyse approfondie des événements qui ont façonné la France moderne.', 'pages' => 500, 'category' => 'Histoire'],
        ['title' => 'Les Secrets de l\'Égypte Antique', 'author' => 'Marie-Anne Laurent', 'description' => 'Une exploration des mystères et des découvertes de l\'ancienne Égypte.', 'pages' => 420, 'category' => 'Histoire'],
        ['title' => 'Les Guerres Mondiales', 'author' => 'Jean-Luc Martin', 'description' => 'Un récit détaillé des deux conflits mondiaux qui ont marqué le XXe siècle.', 'pages' => 600, 'category' => 'Histoire'],
        
        // Philosophie
        ['title' => 'La Quête du Sens', 'author' => 'Dr. Sophie Chen', 'description' => 'Une réflexion profonde sur le sens de la vie et notre place dans l\'univers.', 'pages' => 280, 'category' => 'Philosophie'],
        ['title' => 'L\'Éthique Moderne', 'author' => 'Prof. Michel Rousseau', 'description' => 'Une exploration des questions éthiques contemporaines.', 'pages' => 350, 'category' => 'Philosophie'],
        ['title' => 'Méditations sur le Temps', 'author' => 'Anne-Marie Moreau', 'description' => 'Des réflexions philosophiques sur la nature du temps et de l\'existence.', 'pages' => 300, 'category' => 'Philosophie'],
        
        // Développement Personnel
        ['title' => 'Réveillez Votre Potentiel', 'author' => 'Coach Laura Martinez', 'description' => 'Un guide pratique pour développer vos compétences et atteindre vos objectifs.', 'pages' => 250, 'category' => 'Développement Personnel'],
        ['title' => 'L\'Art de la Productivité', 'author' => 'David Chen', 'description' => 'Des techniques éprouvées pour maximiser votre efficacité au quotidien.', 'pages' => 220, 'category' => 'Développement Personnel'],
        ['title' => 'Mindset : La Clé du Succès', 'author' => 'Sarah Johnson', 'description' => 'Changez votre mentalité et transformez votre vie avec ces principes puissants.', 'pages' => 270, 'category' => 'Développement Personnel'],
        ['title' => 'Maîtrisez Vos Émotions', 'author' => 'Dr. Michael Brown', 'description' => 'Apprenez à comprendre et gérer vos émotions pour une vie plus équilibrée.', 'pages' => 290, 'category' => 'Développement Personnel'],
        ['title' => 'La Discipline du Champion', 'author' => 'Alex Thompson', 'description' => 'Les secrets de la discipline et de la persévérance des plus grands réussites.', 'pages' => 240, 'category' => 'Développement Personnel'],
        
        // Business
        ['title' => 'Stratégie d\'Entreprise Moderne', 'author' => 'Robert Wilson', 'description' => 'Les meilleures pratiques pour développer et faire grandir votre entreprise.', 'pages' => 380, 'category' => 'Business'],
        ['title' => 'L\'Investissement Intelligent', 'author' => 'Patricia White', 'description' => 'Un guide complet pour investir judicieusement et construire votre patrimoine.', 'pages' => 350, 'category' => 'Business'],
        ['title' => 'Leadership 2.0', 'author' => 'James Martinez', 'description' => 'Les compétences de leadership essentielles pour diriger efficacement une équipe.', 'pages' => 320, 'category' => 'Business'],
        ['title' => 'Marketing Digital Avancé', 'author' => 'Sophie Chen', 'description' => 'Les stratégies de marketing digital qui fonctionnent vraiment en 2024.', 'pages' => 400, 'category' => 'Business'],
        ['title' => 'Startup : Du Rêve à la Réalité', 'author' => 'David Kim', 'description' => 'Le parcours complet de création et de développement d\'une startup.', 'pages' => 360, 'category' => 'Business'],
        
        // Technologie
        ['title' => 'L\'Intelligence Artificielle Expliquée', 'author' => 'Dr. Emma Thompson', 'description' => 'Une introduction complète à l\'IA et à ses applications dans le monde moderne.', 'pages' => 450, 'category' => 'Technologie'],
        ['title' => 'Blockchain : L\'Avenir des Transactions', 'author' => 'Michael Brown', 'description' => 'Comprendre la technologie blockchain et son impact sur l\'économie mondiale.', 'pages' => 380, 'category' => 'Technologie'],
        ['title' => 'Cybersécurité pour Tous', 'author' => 'Sarah Johnson', 'description' => 'Protégez-vous et vos données dans un monde numérique de plus en plus dangereux.', 'pages' => 320, 'category' => 'Technologie'],
        ['title' => 'Le Futur du Web', 'author' => 'Alexandre Chen', 'description' => 'Les tendances et technologies qui façonneront l\'avenir d\'Internet.', 'pages' => 400, 'category' => 'Technologie'],
        ['title' => 'Cloud Computing : Guide Complet', 'author' => 'David Kim', 'description' => 'Tout ce que vous devez savoir sur le cloud computing et ses avantages.', 'pages' => 350, 'category' => 'Technologie'],
        ['title' => 'DevOps : De Zéro à Expert', 'author' => 'Emma Thompson', 'description' => 'Apprenez les pratiques DevOps pour améliorer votre workflow de développement.', 'pages' => 420, 'category' => 'Technologie'],
        
        // Fiction (suite)
        ['title' => 'Le Dernier Refuge', 'author' => 'Marie Dubois', 'description' => 'Dans un monde post-apocalyptique, un groupe de survivants cherche un nouveau foyer.', 'pages' => 410, 'category' => 'Fiction'],
        ['title' => 'Les Chemins Croisés', 'author' => 'Jean-Pierre Martin', 'description' => 'Les destins de plusieurs personnes s\'entrelacent de manière inattendue.', 'pages' => 370, 'category' => 'Fiction'],
        ['title' => 'Le Poids des Secrets', 'author' => 'Sophie Laurent', 'description' => 'Des secrets de famille refont surface et bouleversent tout ce que l\'on croyait connaître.', 'pages' => 340, 'category' => 'Fiction'],
        ['title' => 'L\'Appel de l\'Aventure', 'author' => 'Marc Lefebvre', 'description' => 'Un jeune homme part à la découverte du monde et trouve bien plus que prévu.', 'pages' => 390, 'category' => 'Fiction'],
        
        // Romance (suite)
        ['title' => 'Un Cœur Brisé', 'author' => 'Claire Moreau', 'description' => 'L\'histoire touchante d\'une femme qui apprend à aimer à nouveau après une perte.', 'pages' => 280, 'category' => 'Romance'],
        ['title' => 'Les Feux de l\'Amour', 'author' => 'Amélie Rousseau', 'description' => 'Une romance passionnée qui défie toutes les conventions sociales.', 'pages' => 295, 'category' => 'Romance'],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Récupérer toutes les catégories
        $categories = Category::all()->keyBy('name');
        
        if ($categories->isEmpty()) {
            $this->command->error('Aucune catégorie trouvée. Veuillez d\'abord exécuter CategorySeeder.');
            return;
        }

        $this->command->info('Création de 50 ebooks...');
        
        $featuredCount = 0;
        $created = 0;

        foreach ($this->ebooks as $index => $ebookData) {
            // Déterminer si l'ebook est en vedette (premiers 10)
            $isFeatured = $index < 10;
            
            // Obtenir la catégorie
            $categoryName = $ebookData['category'];
            $category = $categories->get($categoryName);
            
            if (!$category) {
                $this->command->warn("Catégorie '{$categoryName}' non trouvée, utilisation de la première catégorie disponible.");
                $category = $categories->first();
            }

            // Calculer les pages de preview (entre 10 et 30 pages)
            $previewPages = min(rand(10, 30), (int)($ebookData['pages'] * 0.1));

            // Créer l'ebook
            $ebook = Ebook::create([
                'title' => $ebookData['title'],
                'author' => $ebookData['author'],
                'description' => $ebookData['description'],
                'slug' => Str::slug($ebookData['title']),
                'total_pages' => $ebookData['pages'],
                'preview_pages' => $previewPages,
                'cover_image_url' => '/storage/covers/placeholder-' . ($index + 1) . '.jpg', // Placeholder
                'pdf_file_path' => 'ebooks/' . ($index + 1) . '/book.pdf', // Chemin fictif
                'pdf_file_size' => rand(5000000, 50000000), // Taille aléatoire entre 5MB et 50MB
                'is_active' => true,
                'is_featured' => $isFeatured,
                'published_at' => now()->subDays(rand(1, 365)), // Date aléatoire dans les 365 derniers jours
            ]);

            // Attacher la catégorie
            if ($category) {
                $ebook->categories()->attach($category->id);
            }

            // Attacher parfois plusieurs catégories (30% de chance)
            if (rand(1, 100) <= 30 && $categories->count() > 1) {
                $additionalCategory = $categories->random();
                if ($additionalCategory->id !== $category->id) {
                    $ebook->categories()->attach($additionalCategory->id);
                }
            }

            if ($isFeatured) {
                $featuredCount++;
            }
            $created++;

            if ($created % 10 === 0) {
                $this->command->info("  {$created} ebooks créés...");
            }
        }

        $this->command->info("✅ {$created} ebooks créés avec succès !");
        $this->command->info("   - {$featuredCount} ebooks en vedette");
        $this->command->info("   - " . ($created - $featuredCount) . " ebooks normaux");
        $this->command->info("\n💡 Note: Les images de couverture sont des placeholders.");
        $this->command->info("   Vous pouvez les remplacer manuellement via l'interface admin.");
    }
}
