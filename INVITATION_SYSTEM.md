# Système d'invitation des élèves

## Vue d'ensemble

Le système d'invitation permet aux enseignants de créer des comptes pour leurs élèves et de leur envoyer une invitation par email. L'élève reçoit un lien d'activation qui lui permet de définir son mot de passe et d'activer son compte.

## Fonctionnement

### 1. Création d'une invitation par l'enseignant

L'enseignant accède à la page "Mes élèves" et clique sur "Inviter un élève". Il remplit le formulaire avec :
- Nom complet de l'élève
- Adresse email de l'élève
- Niveau (optionnel)
- Classe (optionnel)

### 2. Génération du compte et envoi de l'email

Lorsque l'enseignant soumet le formulaire :
1. Un compte élève **inactif** est créé dans la base de données
2. Un token d'invitation unique est généré (64 caractères hexadécimaux)
3. Une date d'expiration est définie (7 jours)
4. Un email d'invitation est envoyé à l'élève avec un lien d'activation

### 3. Activation du compte par l'élève

L'élève reçoit l'email et clique sur le lien d'activation. Il est redirigé vers une page où il peut :
1. Voir les informations de son compte (nom, email, niveau, classe)
2. Définir son mot de passe (avec validation de sécurité)
3. Activer son compte

Une fois le mot de passe défini, le compte est automatiquement activé et l'élève est connecté.

### 4. Gestion des invitations

Dans la liste des élèves, l'enseignant peut voir :
- Le statut de chaque élève (Actif / En attente)
- Les comptes en attente sont affichés avec un fond jaune clair
- Un bouton "Renvoyer invitation" pour les comptes non activés

## Sécurité

### Token d'invitation
- Token unique de 64 caractères générés aléatoirement
- Stocké dans la base de données avec la date d'expiration
- Supprimé après activation du compte

### Expiration
- Les liens d'invitation expirent après 7 jours
- Si le lien est expiré, l'élève doit demander à son enseignant de renvoyer une invitation

### Mot de passe
- Minimum 8 caractères
- Doit contenir au moins :
  - Une majuscule
  - Une minuscule
  - Un chiffre
- Le mot de passe est hashé avec l'algorithme par défaut de Symfony (bcrypt/argon2)

### Comptes inactifs
- Les comptes non activés ne peuvent pas se connecter
- Le champ `is_active` est vérifié lors de l'authentification
- Les comptes inactifs ne comptent pas dans les statistiques

## Configuration des emails

### Mailer Symfony

Pour que le système d'invitation fonctionne, vous devez configurer le service Mailer de Symfony.

#### Option 1 : SMTP (Gmail, Outlook, etc.)

Ajoutez dans votre fichier `.env.local` :

```env
# Gmail
MAILER_DSN=gmail+smtp://votre-email@gmail.com:votre-mot-de-passe-app@default

# SMTP générique
MAILER_DSN=smtp://username:password@smtp.example.com:587
```

**Note pour Gmail** : Vous devez créer un "mot de passe d'application" dans les paramètres de sécurité de votre compte Google.

#### Option 2 : Service tiers (Mailgun, SendGrid, etc.)

```env
# Mailgun
MAILER_DSN=mailgun+smtp://USERNAME:PASSWORD@default?region=eu

# SendGrid
MAILER_DSN=sendgrid+smtp://apikey:YOUR_API_KEY@default
```

#### Option 3 : Mode développement (MailCatcher ou Mailpit)

Pour le développement local, utilisez un serveur SMTP de test :

```env
# MailCatcher (port 1025)
MAILER_DSN=smtp://localhost:1025

# Mailpit (port 1025)
MAILER_DSN=smtp://localhost:1025
```

### Installation de Mailpit (recommandé pour le développement)

```bash
# macOS avec Homebrew
brew install mailpit
mailpit

# Docker
docker run -d -p 1025:1025 -p 8025:8025 axllent/mailpit
```

Interface web : http://localhost:8025

### Personnalisation de l'email

L'email d'invitation est défini dans le template `templates/emails/student_invitation.html.twig`.

Vous pouvez personnaliser :
- Le design de l'email
- Le contenu du message
- L'adresse d'expédition (dans `StudentInvitationController.php`)

## Routes

- `teacher_student_invite` : Formulaire d'invitation (GET/POST)
- `teacher_student_reinvite` : Renvoyer une invitation (POST)
- `student_activate_account` : Page d'activation pour l'élève (GET/POST)

## Base de données

### Nouveaux champs dans la table `user`

| Champ | Type | Description |
|-------|------|-------------|
| `invitation_token` | VARCHAR(100) | Token unique pour l'activation |
| `invitation_expires_at` | DATETIME | Date d'expiration du token |
| `is_active` | TINYINT(1) | Statut du compte (1 = actif, 0 = inactif) |

## Tests

### Tester le système localement

1. Installez Mailpit : `brew install mailpit`
2. Lancez Mailpit : `mailpit`
3. Configurez `.env.local` : `MAILER_DSN=smtp://localhost:1025`
4. Créez une invitation depuis l'interface enseignant
5. Consultez l'email dans Mailpit : http://localhost:8025
6. Cliquez sur le lien d'activation
7. Définissez un mot de passe

## Dépannage

### L'email n'est pas envoyé

1. Vérifiez la configuration `MAILER_DSN` dans `.env.local`
2. Vérifiez les logs Symfony : `tail -f var/log/dev.log`
3. Testez la connexion SMTP manuellement

### Le lien d'activation ne fonctionne pas

1. Vérifiez que le token existe dans la base de données
2. Vérifiez que le token n'a pas expiré
3. Vérifiez que le compte n'est pas déjà activé

### L'élève ne reçoit pas l'email

1. Vérifiez que l'adresse email est correcte
2. Vérifiez les spams
3. Vérifiez que le serveur SMTP fonctionne
4. Utilisez la fonction "Renvoyer invitation"

## Améliorations futures possibles

- Notification par email à l'enseignant quand un élève active son compte
- Personnalisation du délai d'expiration
- Historique des invitations envoyées
- Rappel automatique avant expiration
- Support de l'inscription par code d'accès (alternative à l'email)
