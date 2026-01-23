# Génération de données de test

Ce projet contient des commandes pour générer des utilisateurs de test avec des données aléatoires.

## Commandes disponibles

### 1. Créer l'utilisateur root (professeur)

```bash
php bin/console app:create-teacher
```

Cette commande crée un utilisateur professeur avec les identifiants suivants :
- **Email** : `root@gmail.com`
- **Mot de passe** : `root`
- **Rôle** : `ROLE_TEACHER`

### 2. Générer des élèves avec Faker

```bash
php bin/console app:generate-students [nombre]
```

#### Arguments et options

- `nombre` (optionnel) : Nombre d'élèves à générer (par défaut : 10)
- `--teacher-email` ou `-t` (optionnel) : Email du professeur à assigner aux élèves (par défaut : `root@gmail.com`)

#### Exemples d'utilisation

Générer 10 élèves (par défaut) :
```bash
php bin/console app:generate-students
```

Générer 50 élèves :
```bash
php bin/console app:generate-students 50
```

Générer 20 élèves et les assigner à un autre professeur :
```bash
php bin/console app:generate-students 20 --teacher-email=prof@example.com
```

#### Données générées

Pour chaque élève, la commande génère :
- **Email** : Email aléatoire unique (via Faker)
- **Nom** : Nom français aléatoire (via Faker)
- **Mot de passe** : `password` (pour tous les élèves)
- **Niveau** : Niveau aléatoire parmi : Débutant, Amateur, Avancé, Expert
- **Professeur** : Assigné au professeur spécifié
- **Rôle** : `ROLE_STUDENT`

### 3. Afficher les statistiques des utilisateurs

```bash
php bin/console app:users:stats
```

Cette commande affiche :
- Le nombre total de professeurs et d'élèves
- La liste des professeurs avec le nombre d'élèves assignés
- Les 10 premiers élèves avec leurs informations (nom, email, niveau, professeur)

## Workflow complet

Pour initialiser votre base de données avec des données de test :

```bash
# 1. Créer le professeur root
php bin/console app:create-teacher

# 2. Générer 30 élèves
php bin/console app:generate-students 30

# 3. Vérifier les utilisateurs créés
php bin/console app:users:stats

# 4. Vous pouvez maintenant vous connecter avec :
#    - root@gmail.com / root (professeur)
#    - n'importe quel email généré / password (élève)
```

## Notes

- Les emails des élèves sont générés de manière unique par Faker
- Le mot de passe par défaut pour tous les élèves est `password`
- Les élèves sont automatiquement assignés au professeur spécifié
- La génération est optimisée avec des flush tous les 20 élèves
- Une barre de progression s'affiche pendant la génération
