# Sécurité - PhotoMaster

## Mesures de sécurité implémentées

### 1. Authentification et mots de passe

#### Hashage des mots de passe
- Utilisation de l'algorithme `bcrypt` via le composant Symfony PasswordHasher
- Configuration automatique avec `'auto'` qui sélectionne le meilleur algorithme disponible
- Les mots de passe ne sont jamais stockés en clair dans la base de données

#### Politique de mots de passe forts
Les mots de passe doivent respecter les critères suivants :
- Minimum 8 caractères
- Au moins une lettre majuscule
- Au moins une lettre minuscule
- Au moins un chiffre
- Validation via regex : `/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/`

### 2. Protection CSRF

- Tous les formulaires incluent un token CSRF
- Validation automatique par Symfony
- Protection contre les attaques Cross-Site Request Forgery

### 3. Validation des données

#### Validation côté serveur
- Validation de tous les champs de formulaire
- Contraintes Symfony Validator :
  - `NotBlank` : champs obligatoires
  - `Email` : validation du format email
  - `Length` : longueur min/max
  - `Regex` : validation par expression régulière
  - `IsTrue` : acceptation des conditions

#### Validation des emails
- Vérification du format email valide
- Vérification de l'unicité de l'email lors de l'inscription
- Message d'erreur si l'email existe déjà

### 4. OAuth 2.0 avec Google

#### Sécurité OAuth
- Utilisation du paramètre `use_state: true` pour prévenir les attaques CSRF
- Validation des tokens d'accès
- Récupération sécurisée des informations utilisateur
- Gestion des erreurs OAuth avec try/catch

#### Scopes minimaux
- Demande uniquement des permissions nécessaires : `email`, `profile`
- Pas d'accès à des données sensibles

### 5. Gestion des sessions

- Sessions sécurisées gérées par Symfony
- Cookie de session avec flags sécurisés (httpOnly, secure en production)
- Timeout de session configurable

### 6. Contrôle d'accès

#### Rôles utilisateur
- `ROLE_TEACHER` : Enseignants
- `ROLE_STUDENT` : Élèves
- Séparation stricte des permissions

#### Access Control
```yaml
access_control:
    - { path: ^/prof, roles: ROLE_TEACHER }
    - { path: ^/eleve, roles: ROLE_STUDENT }
```

### 7. Protection contre les injections

#### SQL Injection
- Utilisation de Doctrine ORM
- Requêtes paramétrées automatiques
- Pas de requêtes SQL brutes avec des données utilisateur

#### XSS (Cross-Site Scripting)
- Échappement automatique des variables Twig
- Utilisation de `|raw` uniquement pour le contenu éditeur (Trix) validé
- Sanitisation des entrées utilisateur

### 8. Sécurité des fichiers uploadés

- Validation du type MIME
- Validation de l'extension de fichier
- Limite de taille de fichier (50MB)
- Stockage des fichiers en dehors du webroot public
- Noms de fichiers aléatoires pour éviter les collisions

### 9. Environnement et configuration

#### Variables d'environnement sensibles
- Secrets OAuth stockés dans `.env.local` (non versionné)
- Base de données credentials dans `.env.local`
- `.env.local` ajouté au `.gitignore`

#### Mode debug
- Debug désactivé en production
- Messages d'erreur génériques en production
- Logs détaillés uniquement en développement

### 10. Bonnes pratiques

#### Redirection après authentification
- Redirection automatique vers le dashboard approprié selon le rôle
- Pas de redirection vers des URLs arbitraires

#### Messages flash
- Messages d'erreur génériques pour ne pas révéler d'informations sensibles
- Pas de détails sur l'existence d'un compte lors de la connexion

#### Déconnexion sécurisée
- Invalidation complète de la session
- Redirection vers la page d'accueil

## Recommandations pour la production

### 1. HTTPS obligatoire
```yaml
# config/packages/security.yaml
framework:
    session:
        cookie_secure: true
        cookie_httponly: true
```

### 2. Rate limiting
Implémenter un rate limiting pour :
- Les tentatives de connexion
- Les inscriptions
- Les requêtes API

### 3. Monitoring et logs
- Surveiller les tentatives de connexion échouées
- Logger les actions sensibles
- Alertes sur les comportements suspects

### 4. Mises à jour régulières
- Maintenir Symfony et ses dépendances à jour
- Vérifier les vulnérabilités avec `composer audit`
- Suivre les security advisories Symfony

### 5. Backup et récupération
- Sauvegardes régulières de la base de données
- Plan de récupération en cas d'incident
- Chiffrement des backups

### 6. Headers de sécurité HTTP
```apache
# .htaccess ou configuration serveur
Header set X-Frame-Options "SAMEORIGIN"
Header set X-Content-Type-Options "nosniff"
Header set X-XSS-Protection "1; mode=block"
Header set Referrer-Policy "strict-origin-when-cross-origin"
Header set Content-Security-Policy "default-src 'self'"
```

### 7. Authentification à deux facteurs (2FA)
Considérer l'ajout de 2FA pour les comptes enseignants :
- TOTP (Google Authenticator, Authy)
- SMS (moins sécurisé mais plus accessible)

## Signalement de vulnérabilités

Si vous découvrez une vulnérabilité de sécurité, veuillez nous contacter directement à :
**security@photomaster.fr**

Ne publiez pas les vulnérabilités publiquement avant qu'elles ne soient corrigées.

## Conformité RGPD

- Collecte minimale de données personnelles
- Droit d'accès et de suppression des données
- Consentement explicite (checkbox conditions d'utilisation)
- Politique de confidentialité claire

## Audits de sécurité

Dernière révision : Janvier 2026
Prochain audit prévu : Juillet 2026
