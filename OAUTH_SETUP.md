# Configuration OAuth Google

## Prérequis

Pour activer l'authentification Google, vous devez configurer les variables d'environnement suivantes dans votre fichier `.env.local` :

```env
OAUTH_GOOGLE_CLIENT_ID=your_google_client_id_here
OAUTH_GOOGLE_CLIENT_SECRET=your_google_client_secret_here
```

## Obtenir les identifiants Google OAuth

### Étape 1 : Accéder à la Console Google Cloud

1. Allez sur [Google Cloud Console](https://console.developers.google.com/)
2. Connectez-vous avec votre compte Google

### Étape 2 : Créer ou sélectionner un projet

1. Cliquez sur le sélecteur de projet en haut de la page
2. Cliquez sur "Nouveau projet"
3. Donnez un nom à votre projet (ex: "PhotoMaster")
4. Cliquez sur "Créer"

### Étape 3 : Activer l'API Google+

1. Dans le menu de gauche, allez dans "APIs & Services" > "Library"
2. Recherchez "Google+ API"
3. Cliquez sur "Google+ API"
4. Cliquez sur "Activer"

### Étape 4 : Créer des identifiants OAuth 2.0

1. Dans le menu de gauche, allez dans "APIs & Services" > "Credentials"
2. Cliquez sur "Créer des identifiants" > "ID client OAuth"
3. Si c'est votre première fois, vous devrez configurer l'écran de consentement OAuth :
   - Cliquez sur "Configurer l'écran de consentement"
   - Sélectionnez "Externe" (ou "Interne" si vous avez un compte Google Workspace)
   - Remplissez les informations requises :
     - Nom de l'application : PhotoMaster
     - Email d'assistance utilisateur : votre email
     - Logo de l'application (optionnel)
   - Ajoutez les scopes : `email`, `profile`
   - Sauvegardez

4. Revenez à "Créer des identifiants" > "ID client OAuth"
5. Sélectionnez "Application Web" comme type d'application
6. Donnez un nom (ex: "PhotoMaster Web Client")
7. Ajoutez les URI de redirection autorisées :
   - Pour le développement local : `http://localhost:8000/connect/google/check`
   - Pour la production : `https://votre-domaine.com/connect/google/check`
8. Cliquez sur "Créer"

### Étape 5 : Copier les identifiants

1. Une fenêtre s'affiche avec votre "ID client" et votre "Secret client"
2. Copiez ces valeurs
3. Créez un fichier `.env.local` à la racine du projet (s'il n'existe pas déjà)
4. Ajoutez les variables :

```env
OAUTH_GOOGLE_CLIENT_ID=votre_id_client_ici
OAUTH_GOOGLE_CLIENT_SECRET=votre_secret_client_ici
```

## Sécurité

- Ne commitez JAMAIS votre fichier `.env.local` dans Git
- Le fichier `.env.local` est déjà dans le `.gitignore`
- Gardez vos secrets confidentiels
- Pour la production, utilisez des variables d'environnement sécurisées

## Test

1. Redémarrez votre serveur Symfony après avoir configuré les variables
2. Allez sur la page d'inscription
3. Cliquez sur "Continuer avec Google"
4. Vous devriez être redirigé vers Google pour vous authentifier
5. Après authentification, vous serez redirigé vers votre application et connecté automatiquement

## Dépannage

### Erreur "redirect_uri_mismatch"

Vérifiez que l'URI de redirection dans la console Google correspond exactement à celle de votre application.

### Erreur "invalid_client"

Vérifiez que votre `OAUTH_GOOGLE_CLIENT_ID` et `OAUTH_GOOGLE_CLIENT_SECRET` sont corrects.

### L'utilisateur n'est pas créé

Vérifiez les logs Symfony pour voir les erreurs éventuelles.
