<?php

/**
 * Script simple pour créer un utilisateur admin
 * 
 * Usage: php create-admin.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;

echo "=== Création d'un utilisateur admin ===\n\n";

// Demander les informations
echo "Email: ";
$email = trim(fgets(STDIN));

if (empty($email)) {
    echo "❌ L'email est requis.\n";
    exit(1);
}

// Vérifier si l'utilisateur existe déjà
if (User::where('email', $email)->exists()) {
    echo "❌ Un utilisateur avec cet email existe déjà.\n";
    exit(1);
}

echo "Nom (défaut: Admin): ";
$name = trim(fgets(STDIN));
if (empty($name)) {
    $name = 'Admin';
}

echo "Mot de passe (laissez vide pour générer): ";
$password = trim(fgets(STDIN));

if (empty($password)) {
    $password = \Illuminate\Support\Str::random(12);
    echo "🔑 Mot de passe généré: {$password}\n";
}

// Créer l'utilisateur
try {
    $user = User::create([
        'name' => $name,
        'email' => $email,
        'password' => Hash::make($password),
        'is_admin' => true,
        'email_verified_at' => now(),
    ]);

    echo "\n✅ Utilisateur admin créé avec succès !\n";
    echo "Email: {$email}\n";
    echo "Nom: {$name}\n";
    echo "Mot de passe: {$password}\n";
    echo "ID: {$user->id}\n";
} catch (\Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    exit(1);
}
