# Configuration Production - Laravel 11.37

## Modifications effectuées

✅ Laravel downgradé de 12.0 à 11.37 dans `composer.json`
✅ CORS configuré pour `https://ebook.ismservices.be`
✅ Sanctum configuré pour les domaines de production
✅ Script de configuration créé (`SETUP_PRODUCTION.sh`)

## Étapes de déploiement

### 1. Installer les dépendances avec la nouvelle version

```bash
cd laravel-api

# Supprimer le composer.lock et vendor pour un clean install
rm -rf composer.lock vendor

# Installer les dépendances (Laravel 11.37)
composer install --no-dev --optimize-autoloader
```

### 2. Créer le fichier .env

Créez un fichier `.env` à la racine du dossier `laravel-api` avec le contenu suivant :

```env
APP_NAME="E-book Platform"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_TIMEZONE=UTC
APP_URL=https://api.ismservices.be
APP_LOCALE=fr
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=fr_FR

APP_MAINTENANCE_DRIVER=file
APP_MAINTENANCE_STORE=database

BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=votre_base_de_donnees
DB_USERNAME=votre_utilisateur
DB_PASSWORD=votre_mot_de_passe

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=.ismservices.be
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database

CACHE_STORE=database
CACHE_PREFIX=

MEMCACHED_HOST=127.0.0.1

REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=log
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="${APP_NAME}"

AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=
AWS_USE_PATH_STYLE_ENDPOINT=false

VITE_APP_NAME="${APP_NAME}"

# Frontend URL pour CORS
FRONTEND_URL=https://ebook.ismservices.be

# Sanctum Configuration
SANCTUM_STATEFUL_DOMAINS=ebook.ismservices.be,www.ebook.ismservices.be

# Stripe Configuration
STRIPE_KEY=pk_live_votre_cle_publique
STRIPE_SECRET=sk_live_votre_cle_secrete
STRIPE_WEBHOOK_SECRET=whsec_votre_secret_webhook
STRIPE_PRICE_ID=price_votre_price_id
```

**⚠️ Important :** Remplacez les valeurs suivantes :
- `APP_KEY` : Sera généré automatiquement avec `php artisan key:generate`
- `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` : Vos identifiants de base de données MySQL
- `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET`, `STRIPE_PRICE_ID` : Vos clés Stripe en production

### 3. Exécuter le script de configuration

```bash
./SETUP_PRODUCTION.sh
```

Ce script va :
- Générer la clé d'application si nécessaire
- Créer le lien symbolique pour le stockage
- Configurer les permissions (storage et bootstrap/cache)
- Optimiser les caches pour la production

### 4. Exécuter les migrations

```bash
php artisan migrate --force
```

### 5. Vérifier les permissions manuellement (si nécessaire)

Si le script automatique ne fonctionne pas, configurez les permissions manuellement :

```bash
# Permissions pour storage et bootstrap/cache
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache

# Ou si vous utilisez un autre utilisateur web
sudo chown -R votre_utilisateur:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache

# Permissions pour .env (lecture seule pour le groupe)
chmod 640 .env
```

## Configuration serveur web

### Nginx (exemple)

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name api.ismservices.be;
    
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name api.ismservices.be;

    root /chemin/vers/laravel-api/public;
    index index.php;

    ssl_certificate /chemin/vers/certificat/ssl.crt;
    ssl_certificate_key /chemin/vers/certificat/ssl.key;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### Apache (exemple)

Assurez-vous que le module `mod_rewrite` est activé et ajoutez ceci dans votre `.htaccess` ou configuration Apache :

```apache
<IfModule mod_rewrite.c>
    <IfModule mod_negotiation.c>
        Options -MultiViews -Indexes
    </IfModule>

    RewriteEngine On

    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} (.+)/$
    RewriteRule ^ %1 [L,R=301]

    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>
```

## Vérification

Après le déploiement, testez votre API :

```bash
# Test de santé
curl https://api.ismservices.be/api/health

# Test CORS (depuis le frontend)
# Le frontend ebook.ismservices.be devrait pouvoir faire des requêtes vers api.ismservices.be
```

## URLs de production

- **API Backend** : `https://api.ismservices.be`
- **Frontend Web** : `https://ebook.ismservices.be`

## Notes importantes

1. **HTTPS obligatoire** : Assurez-vous que SSL/TLS est configuré pour les deux domaines
2. **Cookies sécurisés** : `SESSION_SECURE_COOKIE=true` est configuré pour HTTPS uniquement
3. **CORS** : Seuls les domaines `ebook.ismservices.be` et `www.ebook.ismservices.be` sont autorisés
4. **Sanctum** : Les domaines stateful sont configurés pour le frontend de production uniquement

## Dépannage

### Erreur de permissions
```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

### Erreur CORS
Vérifiez que `FRONTEND_URL` dans `.env` correspond exactement à l'URL du frontend (avec https://)

### Erreur de base de données
Vérifiez les identifiants dans `.env` et que la base de données existe :
```bash
php artisan migrate:status
```

### Vider les caches
```bash
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear
```
