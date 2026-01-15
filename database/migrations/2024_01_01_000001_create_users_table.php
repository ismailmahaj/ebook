<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // La table users existe déjà (créée par Laravel), on ajoute juste les colonnes manquantes
        Schema::table('users', function (Blueprint $table) {
            // Vérifier si les colonnes n'existent pas déjà avant de les ajouter
            if (!Schema::hasColumn('users', 'stripe_customer_id')) {
                $table->string('stripe_customer_id')->nullable()->unique()->after('password');
            }
            
            if (!Schema::hasColumn('users', 'subscription_status')) {
                $table->enum('subscription_status', ['active', 'canceled', 'past_due', 'trialing', 'inactive'])
                    ->default('inactive')
                    ->after('stripe_customer_id');
            }
            
            if (!Schema::hasColumn('users', 'subscription_ends_at')) {
                $table->timestamp('subscription_ends_at')->nullable()->after('subscription_status');
            }
            
            if (!Schema::hasColumn('users', 'trial_ends_at')) {
                $table->timestamp('trial_ends_at')->nullable()->after('subscription_ends_at');
            }
        });

        // Ajouter les index (MySQL gère automatiquement les doublons)
        try {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'stripe_customer_id')) {
                    $table->index('stripe_customer_id');
                }
                if (Schema::hasColumn('users', 'subscription_status')) {
                    $table->index('subscription_status');
                }
            });
        } catch (\Exception $e) {
            // Les index existent peut-être déjà, on ignore l'erreur
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'trial_ends_at')) {
                $table->dropColumn('trial_ends_at');
            }
            if (Schema::hasColumn('users', 'subscription_ends_at')) {
                $table->dropColumn('subscription_ends_at');
            }
            if (Schema::hasColumn('users', 'subscription_status')) {
                $table->dropColumn('subscription_status');
            }
            if (Schema::hasColumn('users', 'stripe_customer_id')) {
                $table->dropColumn('stripe_customer_id');
            }
        });
    }
};
