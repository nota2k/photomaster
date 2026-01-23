# Configuration du Mailer

## Configuration requise

Pour que le système d'invitation des élèves fonctionne, vous devez configurer le service Mailer de Symfony.

## Étapes de configuration

### 1. Choisir une méthode d'envoi

Ajoutez la variable `MAILER_DSN` dans votre fichier `.env.local` (à créer à la racine du projet si il n'existe pas).

### 2. Options de configuration

#### Option A : Développement local avec Mailpit (RECOMMANDÉ)

Mailpit est un serveur SMTP de test qui capture tous les emails envoyés et les affiche dans une interface web.

**Installation :**
```bash
# macOS avec Homebrew
brew install mailpit

# Ou avec Docker
docker run -d -p 1025:1025 -p 8025:8025 axllent/mailpit
```

**Lancement :**
```bash
mailpit
```

**Configuration dans `.env.local` :**
```env
MAILER_DSN=smtp://localhost:1025
```

**Interface web :** http://localhost:8025

#### Option B : Gmail

**Prérequis :**
1. Activer la validation en 2 étapes sur votre compte Google
2. Créer un "mot de passe d'application" :
   - Allez dans https://myaccount.google.com/security
   - Sélectionnez "Validation en deux étapes"
   - En bas de la page, sélectionnez "Mots de passe des applications"
   - Créez un nouveau mot de passe pour "Mail"

**Configuration dans `.env.local` :**
```env
MAILER_DSN=gmail+smtp://votre-email@gmail.com:votre-mot-de-passe-app@default
```

**Exemple :**
```env
MAILER_DSN=gmail+smtp://prof@gmail.com:abcd1234efgh5678@default
```

#### Option C : SMTP générique

Pour tout autre serveur SMTP (OVH, Outlook, serveur dédié, etc.) :

```env
MAILER_DSN=smtp://username:password@smtp.example.com:587
```

**Exemples :**
```env
# Outlook/Hotmail
MAILER_DSN=smtp://votre-email@outlook.com:votre-mot-de-passe@smtp-mail.outlook.com:587

# OVH
MAILER_DSN=smtp://votre-email@votredomaine.com:votre-mot-de-passe@ssl0.ovh.net:587
```

#### Option D : Services tiers (Production)

**Mailgun :**
```env
MAILER_DSN=mailgun+smtp://USERNAME:PASSWORD@default?region=eu
```

**SendGrid :**
```env
MAILER_DSN=sendgrid+smtp://apikey:YOUR_API_KEY@default
```

**Amazon SES :**
```env
MAILER_DSN=ses+smtp://ACCESS_KEY:SECRET_KEY@default?region=eu-west-1
```

## Test de la configuration

### 1. Vérifier la configuration

```bash
php bin/console debug:config framework mailer
```

### 2. Tester l'envoi d'un email

Créez une invitation depuis l'interface enseignant :
1. Connectez-vous en tant qu'enseignant
2. Allez dans "Mes élèves"
3. Cliquez sur "Inviter un élève"
4. Remplissez le formulaire
5. Soumettez

### 3. Vérifier les logs

Si l'email n'est pas envoyé, consultez les logs :

```bash
tail -f var/log/dev.log
```

## Personnalisation de l'adresse d'expédition

Par défaut, les emails sont envoyés depuis `noreply@photomaster.com`.

Pour changer cette adresse, modifiez les fichiers :
- `src/Controller/StudentInvitationController.php` (ligne `->from('noreply@photomaster.com')`)

**Exemple :**
```php
$email = (new TemplatedEmail())
    ->from('contact@monecole.fr')
    ->to($student->getEmail())
    // ...
```

## Dépannage

### Erreur : "Connection could not be established with host"

**Causes possibles :**
- Mauvais identifiants SMTP
- Port bloqué par le firewall
- Serveur SMTP incorrect

**Solutions :**
1. Vérifiez vos identifiants
2. Essayez un autre port (25, 465, 587, 2525)
3. Vérifiez que votre FAI ne bloque pas le port SMTP

### Erreur : "Authentication failed"

**Causes possibles :**
- Mot de passe incorrect
- Authentification 2FA activée sans mot de passe d'application (Gmail)

**Solutions :**
1. Vérifiez votre mot de passe
2. Pour Gmail, créez un mot de passe d'application
3. Vérifiez que l'accès SMTP est activé sur votre compte

### L'email arrive dans les spams

**Solutions :**
1. Utilisez un domaine vérifié
2. Configurez SPF et DKIM pour votre domaine
3. Utilisez un service d'envoi professionnel (Mailgun, SendGrid)

### L'email n'arrive pas

**Solutions :**
1. Vérifiez l'adresse email du destinataire
2. Consultez les logs Symfony
3. Vérifiez les spams
4. Testez avec Mailpit en local d'abord

## Configuration pour la production

Pour la production, il est recommandé d'utiliser :
1. Un service d'envoi professionnel (Mailgun, SendGrid, Amazon SES)
2. Un domaine vérifié avec SPF et DKIM configurés
3. Une adresse d'expédition correspondant à votre domaine

**Exemple de configuration production dans `.env.local` :**
```env
MAILER_DSN=mailgun+smtp://postmaster@mg.monecole.fr:API_KEY@default?region=eu
```

## Variables d'environnement complètes

Voici un exemple de fichier `.env.local` complet :

```env
# Base de données
DATABASE_URL="mysql://user:password@127.0.0.1:3306/photomaster"

# Mailer (choisir une option)
MAILER_DSN=smtp://localhost:1025  # Développement avec Mailpit
# MAILER_DSN=gmail+smtp://prof@gmail.com:app-password@default  # Gmail
# MAILER_DSN=mailgun+smtp://postmaster@mg.example.com:key@default?region=eu  # Production

# OAuth Google (si configuré)
GOOGLE_CLIENT_ID=your-client-id
GOOGLE_CLIENT_SECRET=your-client-secret
```

## Support

Si vous rencontrez des problèmes :
1. Consultez la documentation Symfony Mailer : https://symfony.com/doc/current/mailer.html
2. Vérifiez les logs : `var/log/dev.log`
3. Testez d'abord avec Mailpit en local
