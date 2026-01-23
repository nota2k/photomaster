# Système d'inscription - PhotoMaster

## Vue d'ensemble

PhotoMaster dispose d'un système d'inscription sécurisé avec deux méthodes d'authentification :
1. Inscription classique avec email/mot de passe
2. Inscription via OAuth Google

## Fonctionnalités

### Inscription classique

#### Pour les enseignants
- URL : `/inscription/enseignant`
- Route : `app_register_teacher`
- Rôle attribué : `ROLE_TEACHER`

#### Pour les élèves
- URL : `/inscription/eleve`
- Route : `app_register_student`
- Rôle attribué : `ROLE_STUDENT`

### Champs du formulaire

1. **Nom complet** (obligatoire)
   - Minimum 2 caractères
   - Maximum 100 caractères

2. **Email** (obligatoire)
   - Format email valide
   - Unicité vérifiée

3. **Mot de passe** (obligatoire)
   - Minimum 8 caractères
   - Au moins une majuscule
   - Au moins une minuscule
   - Au moins un chiffre

4. **Confirmation du mot de passe** (obligatoire)
   - Doit correspondre au mot de passe

5. **Acceptation des conditions** (obligatoire)
   - Checkbox à cocher

### Inscription via Google OAuth

#### Configuration requise

1. Créer un projet sur [Google Cloud Console](https://console.developers.google.com/)
2. Activer l'API Google+
3. Créer des identifiants OAuth 2.0
4. Configurer les variables d'environnement dans `.env.local` :

```env
OAUTH_GOOGLE_CLIENT_ID=votre_client_id
OAUTH_GOOGLE_CLIENT_SECRET=votre_client_secret
```

Voir le fichier `OAUTH_SETUP.md` pour les instructions détaillées.

#### Flux OAuth

1. L'utilisateur clique sur "Continuer avec Google"
2. Redirection vers Google pour authentification
3. Google redirige vers `/connect/google/check`
4. Récupération des informations utilisateur (email, nom)
5. Création automatique du compte si l'email n'existe pas
6. Connexion automatique de l'utilisateur

## Sécurité

### Mesures implémentées

1. **Hashage des mots de passe**
   - Algorithme bcrypt
   - Jamais stockés en clair

2. **Validation stricte**
   - Validation côté serveur
   - Contraintes Symfony Validator
   - Messages d'erreur clairs

3. **Protection CSRF**
   - Token CSRF sur tous les formulaires
   - Validation automatique

4. **Vérification d'unicité**
   - L'email doit être unique
   - Message d'erreur si compte existant

5. **OAuth sécurisé**
   - Utilisation du paramètre `state`
   - Validation des tokens
   - Gestion des erreurs

Voir le fichier `SECURITY.md` pour plus de détails.

## Flux utilisateur

### Page de connexion

1. L'utilisateur arrive sur `/connexion`
2. Il peut :
   - Se connecter avec email/mot de passe
   - Créer un compte enseignant
   - Créer un compte élève

### Inscription enseignant

1. Clic sur "Créer un compte enseignant"
2. Redirection vers `/inscription/enseignant`
3. Remplissage du formulaire ou clic sur "Continuer avec Google"
4. Validation et création du compte
5. Connexion automatique
6. Redirection vers le tableau de bord enseignant

### Inscription élève

1. Clic sur "Créer un compte élève"
2. Redirection vers `/inscription/eleve`
3. Remplissage du formulaire ou clic sur "Continuer avec Google"
4. Validation et création du compte
5. Connexion automatique
6. Redirection vers le tableau de bord élève

## Structure des fichiers

### Contrôleurs

- `src/Controller/RegistrationController.php` : Gestion des inscriptions classiques
- `src/Controller/GoogleController.php` : Gestion de l'authentification OAuth

### Formulaires

- `src/Form/RegistrationFormType.php` : Formulaire d'inscription avec validation

### Templates

- `templates/security/login.html.twig` : Page de connexion avec liens d'inscription
- `templates/registration/register_teacher.html.twig` : Formulaire d'inscription enseignant
- `templates/registration/register_student.html.twig` : Formulaire d'inscription élève

### Configuration

- `config/packages/knpu_oauth2_client.yaml` : Configuration OAuth Google
- `config/packages/security.yaml` : Configuration de sécurité Symfony

### Styles

- `assets/styles/partials/_auth.scss` : Styles pour les pages d'authentification

## Messages d'erreur

### Erreurs de validation

- "Veuillez entrer votre nom"
- "Votre nom doit contenir au moins 2 caractères"
- "Veuillez entrer votre email"
- "L'adresse email n'est pas valide"
- "Veuillez entrer un mot de passe"
- "Votre mot de passe doit contenir au moins 8 caractères"
- "Le mot de passe doit contenir au moins une majuscule, une minuscule et un chiffre"
- "Les mots de passe doivent correspondre"
- "Vous devez accepter les conditions d'utilisation"

### Erreurs métier

- "Un compte existe déjà avec cet email"
- "Erreur lors de la connexion avec Google. Veuillez réessayer."

## Personnalisation

### Modifier les exigences du mot de passe

Éditez `src/Form/RegistrationFormType.php` :

```php
new Length([
    'min' => 12, // Augmenter la longueur minimale
    // ...
]),
new Regex([
    'pattern' => '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&]).+$/',
    'message' => 'Le mot de passe doit contenir au moins une majuscule, une minuscule, un chiffre et un caractère spécial',
]),
```

### Ajouter des champs supplémentaires

1. Ajouter les champs dans l'entité `User`
2. Mettre à jour le formulaire `RegistrationFormType`
3. Ajouter la validation nécessaire
4. Mettre à jour les templates

### Personnaliser les styles

Éditez `assets/styles/partials/_auth.scss` pour modifier l'apparence des pages d'inscription.

## Tests

### Tester l'inscription classique

1. Allez sur `/inscription/enseignant`
2. Remplissez le formulaire avec des données valides
3. Vérifiez la création du compte et la connexion automatique

### Tester OAuth Google

1. Configurez les variables d'environnement
2. Allez sur `/inscription/enseignant`
3. Cliquez sur "Continuer avec Google"
4. Authentifiez-vous avec votre compte Google
5. Vérifiez la création du compte et la connexion automatique

## Dépannage

### Le formulaire ne s'affiche pas

Vérifiez que le fichier `src/Form/RegistrationFormType.php` existe et est correctement configuré.

### Erreur "Email déjà utilisé"

C'est normal si vous essayez de créer un compte avec un email déjà enregistré. Utilisez un autre email ou connectez-vous.

### OAuth Google ne fonctionne pas

1. Vérifiez que les variables d'environnement sont configurées
2. Vérifiez que l'URI de redirection est correcte dans la console Google
3. Consultez les logs Symfony pour plus de détails

### Les styles ne s'appliquent pas

1. Vérifiez que `assets/styles/partials/_auth.scss` est importé dans `app.scss`
2. Videz le cache : `php bin/console cache:clear`
3. Recompilez les assets si nécessaire

## Améliorations futures

- [ ] Vérification de l'email par lien de confirmation
- [ ] Authentification à deux facteurs (2FA)
- [ ] Récupération de mot de passe oublié
- [ ] OAuth avec d'autres providers (Facebook, GitHub, etc.)
- [ ] Limitation du taux d'inscription (rate limiting)
- [ ] CAPTCHA pour prévenir les bots
