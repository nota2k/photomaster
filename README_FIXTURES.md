# 📚 Système de Fixtures avec Faker

## ✅ Ce qui a été créé

### 1. Commandes Symfony

Trois nouvelles commandes ont été ajoutées au projet :

#### `app:create-teacher`
- Crée l'utilisateur root (professeur)
- **Email** : `root@gmail.com`
- **Mot de passe** : `root`

#### `app:generate-students`
- Génère des élèves avec des données aléatoires via Faker (locale française)
- Paramètres configurables : nombre d'élèves, professeur assigné
- Mot de passe par défaut : `password`
- Génère : nom, email, niveau (Débutant/Amateur/Avancé/Expert)

#### `app:users:stats`
- Affiche les statistiques des utilisateurs
- Liste les professeurs et leurs élèves
- Affiche un aperçu des élèves générés

### 2. Fichiers créés

```
src/Command/
├── CreateTeacherCommand.php      (modifié - email corrigé)
├── GenerateStudentsCommand.php   (nouveau)
└── ShowUsersStatsCommand.php     (nouveau)
```

## 🚀 Utilisation rapide

```bash
# Créer le professeur root
php bin/console app:create-teacher

# Générer 20 élèves
php bin/console app:generate-students 20

# Voir les statistiques
php bin/console app:users:stats
```

## 📊 État actuel de la base de données

Actuellement dans votre base :
- **1 professeur** : root@gmail.com (mot de passe : root)
- **20 élèves** : tous assignés au professeur root, mot de passe : password

## 🎯 Fonctionnalités

### Génération intelligente avec Faker
- ✅ Noms français réalistes
- ✅ Emails uniques automatiquement
- ✅ Niveaux aléatoires
- ✅ Assignation automatique au professeur
- ✅ Barre de progression
- ✅ Optimisation des performances (flush par batch)

### Affichage des statistiques
- ✅ Nombre de professeurs et d'élèves
- ✅ Liste des professeurs avec leur nombre d'élèves
- ✅ Aperçu des élèves générés

## 📖 Documentation complète

Consultez le fichier `FIXTURES.md` pour la documentation détaillée avec tous les exemples d'utilisation.

## 🔐 Identifiants de connexion

### Professeur
- Email : `root@gmail.com`
- Mot de passe : `root`

### Élèves
- Email : (voir les emails générés avec `app:users:stats`)
- Mot de passe : `password` (pour tous)
