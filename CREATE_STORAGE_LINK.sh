#!/bin/bash

# Script pour créer le lien symbolique Storage Laravel
# Usage: ./CREATE_STORAGE_LINK.sh

echo "🔧 Création du lien symbolique Storage pour Laravel..."
echo ""

cd "$(dirname "$0")"

# Vérifier que nous sommes dans le bon dossier
if [ ! -f "artisan" ]; then
    echo "❌ Erreur: Ce script doit être exécuté depuis le dossier laravel-api"
    exit 1
fi

echo "📂 Dossier actuel: $(pwd)"
echo ""

# Vérifier si public/storage existe
if [ -e "public/storage" ]; then
    echo "⚠️  Le dossier/lien public/storage existe déjà"
    
    # Vérifier si c'est un lien symbolique
    if [ -L "public/storage" ]; then
        echo "   ✓ C'est un lien symbolique"
        CURRENT_TARGET=$(readlink "public/storage")
        EXPECTED_TARGET="../storage/app/public"
        ABSOLUTE_TARGET="$(cd "$(dirname "public/storage")" && pwd)/$EXPECTED_TARGET"
        RESOLVED_TARGET=$(readlink -f "public/storage")
        
        echo "   Point actuel: $CURRENT_TARGET"
        echo "   Point attendu: $EXPECTED_TARGET"
        echo "   Résolu: $RESOLVED_TARGET"
        
        # Vérifier si le lien pointe vers le bon endroit
        if [ "$RESOLVED_TARGET" = "$(realpath storage/app/public)" ]; then
            echo "   ✅ Le lien symbolique pointe vers le bon endroit !"
            echo ""
            echo "✅ Le lien symbolique est correct. Aucune action nécessaire."
            exit 0
        else
            echo "   ❌ Le lien symbolique pointe vers le mauvais endroit"
            echo "   Suppression de l'ancien lien..."
            rm -f "public/storage"
        fi
    else
        echo "   ⚠️  C'est un dossier réel, pas un lien symbolique"
        echo "   ATTENTION: Ce dossier sera supprimé et remplacé par un lien symbolique"
        echo "   Sauvegarde des fichiers..."
        
        # Créer un backup si nécessaire
        if [ "$(ls -A public/storage 2>/dev/null)" ]; then
            BACKUP_DIR="storage_backup_$(date +%Y%m%d_%H%M%S)"
            echo "   Création du backup: $BACKUP_DIR"
            mkdir -p "$BACKUP_DIR"
            cp -r public/storage/* "$BACKUP_DIR/" 2>/dev/null || true
            echo "   ✓ Backup créé dans: $BACKUP_DIR"
        fi
        
        echo "   Suppression du dossier..."
        rm -rf "public/storage"
    fi
fi

# Vérifier que storage/app/public existe
if [ ! -d "storage/app/public" ]; then
    echo "📁 Création du dossier storage/app/public..."
    mkdir -p "storage/app/public"
fi

# Créer le dossier covers si nécessaire
if [ ! -d "storage/app/public/covers" ]; then
    echo "📁 Création du dossier storage/app/public/covers..."
    mkdir -p "storage/app/public/covers"
fi

# Déplacer les fichiers de public/storage vers storage/app/public si nécessaire
if [ -d "public/storage" ] && [ ! -L "public/storage" ]; then
    echo "📦 Déplacement des fichiers de public/storage vers storage/app/public..."
    if [ -d "public/storage/covers" ]; then
        cp -r public/storage/covers/* storage/app/public/covers/ 2>/dev/null || true
    fi
fi

# Créer le lien symbolique avec la commande Artisan
echo ""
echo "🔗 Création du lien symbolique avec Artisan..."
php artisan storage:link

if [ $? -eq 0 ]; then
    echo "✅ Lien symbolique créé avec succès !"
else
    echo "⚠️  La commande artisan storage:link a échoué, création manuelle..."
    ln -s ../storage/app/public public/storage
    
    if [ $? -eq 0 ]; then
        echo "✅ Lien symbolique créé manuellement avec succès !"
    else
        echo "❌ Erreur lors de la création du lien symbolique"
        exit 1
    fi
fi

# Vérifier les permissions
echo ""
echo "🔐 Configuration des permissions..."
chmod -R 775 storage 2>/dev/null || true
chmod -R 775 public/storage 2>/dev/null || true

# Vérification finale
echo ""
echo "✅ Vérification finale..."
if [ -L "public/storage" ]; then
    TARGET=$(readlink -f "public/storage")
    if [ -d "$TARGET" ]; then
        echo "   ✅ Le lien symbolique existe et pointe vers un dossier valide"
        echo "   ✅ Chemin: $TARGET"
        
        # Vérifier si des images existent
        if [ -d "$TARGET/covers" ] && [ "$(ls -A $TARGET/covers 2>/dev/null)" ]; then
            IMAGE_COUNT=$(ls -1 "$TARGET/covers" | wc -l)
            echo "   ✅ Images trouvées dans covers/: $IMAGE_COUNT"
        else
            echo "   ⚠️  Aucune image trouvée dans covers/"
        fi
    else
        echo "   ❌ Le lien symbolique pointe vers un dossier invalide: $TARGET"
        exit 1
    fi
else
    echo "   ❌ Le lien symbolique n'existe pas"
    exit 1
fi

echo ""
echo "🎉 Configuration terminée !"
echo ""
echo "📝 Prochaines étapes:"
echo "   1. Vérifiez que le serveur Laravel est démarré: php artisan serve --host=0.0.0.0 --port=8000"
echo "   2. Testez l'accès à l'image: http://localhost:8000/storage/covers/cover_1_1767986702.png"
echo "   3. Testez depuis votre mobile: http://172.20.10.3:8000/storage/covers/cover_1_1767986702.png"
echo ""
