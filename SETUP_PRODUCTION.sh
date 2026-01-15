#!/bin/bash

# Script de configuration pour la production
# Usage: ./SETUP_PRODUCTION.sh

echo "🚀 Configuration de Laravel pour la production..."

# 1. Vérifier si .env existe
if [ ! -f .env ]; then
    echo "⚠️  Le fichier .env n'existe pas. Création depuis .env.example..."
    if [ -f .env.example ]; then
        cp .env.example .env
    else
        echo "❌ .env.example n'existe pas. Veuillez créer le fichier .env manuellement."
        exit 1
    fi
fi

# 2. Générer la clé d'application si elle n'existe pas
if ! grep -q "APP_KEY=base64:" .env; then
    echo "🔑 Génération de la clé d'application..."
    php artisan key:generate
fi

# 3. Créer le lien symbolique pour le stockage
echo "📁 Création du lien symbolique pour le stockage..."
php artisan storage:link

# 4. Configurer les permissions
echo "🔒 Configuration des permissions..."

# Obtenir l'utilisateur web (peut être www-data, nginx, apache, etc.)
WEB_USER=${WEB_USER:-www-data}

# Vérifier si l'utilisateur existe
if id "$WEB_USER" &>/dev/null; then
    echo "   Utilisateur web détecté: $WEB_USER"
    
    # Propriétaire des dossiers storage et bootstrap/cache
    sudo chown -R $USER:$WEB_USER storage bootstrap/cache
    sudo chmod -R 775 storage bootstrap/cache
    
    # Propriétaire du fichier .env (lecture seule pour le groupe)
    sudo chown $USER:$WEB_USER .env
    sudo chmod 640 .env
else
    echo "⚠️  Utilisateur web '$WEB_USER' non trouvé. Configuration des permissions de base..."
    
    # Permissions de base sans changer le propriétaire
    chmod -R 775 storage bootstrap/cache
    chmod 640 .env
fi

# 5. Optimiser pour la production
echo "⚡ Optimisation pour la production..."

# Vider les caches existants
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear
php artisan event:clear

# Créer les caches optimisés
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

echo "✅ Configuration terminée!"
echo ""
echo "📝 Prochaines étapes:"
echo "   1. Modifiez le fichier .env avec vos vraies valeurs (base de données, Stripe, etc.)"
echo "   2. Exécutez: php artisan migrate --force"
echo "   3. Testez l'API: curl https://api.ismservices.be/api/health"
echo ""
