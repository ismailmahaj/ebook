<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdminUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'admin:create {email} {--name=Admin} {--password=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create an admin user';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $email = $this->argument('email');
        $name = $this->option('name');
        $password = $this->option('password');

        // Check if user already exists
        if (User::where('email', $email)->exists()) {
            $this->error("Un utilisateur avec l'email {$email} existe déjà.");
            return 1;
        }

        // Generate password if not provided
        if (!$password) {
            $password = $this->secret('Entrez le mot de passe (ou laissez vide pour générer un mot de passe aléatoire)');
            
            if (empty($password)) {
                $password = \Illuminate\Support\Str::random(12);
                $this->info("Mot de passe généré: {$password}");
            }
        }

        // Create admin user
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'is_admin' => true,
            'email_verified_at' => now(),
        ]);

        $this->info("✅ Utilisateur admin créé avec succès !");
        $this->line("Email: {$email}");
        $this->line("Nom: {$name}");
        $this->line("Mot de passe: {$password}");
        $this->line("ID: {$user->id}");

        return 0;
    }
}
