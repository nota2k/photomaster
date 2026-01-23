<?php

namespace App\Command;

use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Routing\RouterInterface;

#[AsCommand(
    name: 'app:check-oauth',
    description: 'Vérifie la configuration OAuth Google'
)]
class CheckOAuthConfigCommand extends Command
{
    public function __construct(
        private ParameterBagInterface $parameterBag,
        private RouterInterface $router,
        private ClientRegistry $clientRegistry
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->title('Vérification de la configuration OAuth Google');

        // Vérifier les variables d'environnement
        $clientId = $_ENV['OAUTH_GOOGLE_CLIENT_ID'] ?? null;
        $clientSecret = $_ENV['OAUTH_GOOGLE_CLIENT_SECRET'] ?? null;

        $io->section('Variables d\'environnement');

        if ($clientId) {
            $io->success(sprintf('OAUTH_GOOGLE_CLIENT_ID est défini (longueur: %d caractères)', strlen($clientId)));
            $io->text('Valeur (masquée): ' . substr($clientId, 0, 10) . '...' . substr($clientId, -4));
        } else {
            $io->error('OAUTH_GOOGLE_CLIENT_ID n\'est pas défini');
        }

        if ($clientSecret) {
            $io->success(sprintf('OAUTH_GOOGLE_CLIENT_SECRET est défini (longueur: %d caractères)', strlen($clientSecret)));
            $io->text('Valeur (masquée): ' . substr($clientSecret, 0, 10) . '...' . substr($clientSecret, -4));
        } else {
            $io->error('OAUTH_GOOGLE_CLIENT_SECRET n\'est pas défini');
        }

        // Vérifier le format des identifiants
        if ($clientId && !str_starts_with($clientId, 'http')) {
            $io->info('Format du CLIENT_ID semble correct (ne commence pas par http)');
        } elseif ($clientId && str_starts_with($clientId, 'http')) {
            $io->warning('Le CLIENT_ID semble être une URL. Vérifiez que vous avez bien copié l\'ID client, pas l\'URL.');
        }

        if ($clientSecret && strlen($clientSecret) > 20) {
            $io->info('Format du CLIENT_SECRET semble correct (longueur suffisante)');
        } elseif ($clientSecret && strlen($clientSecret) <= 20) {
            $io->warning('Le CLIENT_SECRET semble trop court. Vérifiez que vous avez bien copié le secret complet.');
        }

        // Vérifier l'URI de redirection
        $io->section('URI de redirection');

        try {
            $redirectUri = $this->router->generate('connect_google_check', [], RouterInterface::ABSOLUTE_URL);
            $io->info('URI de redirection générée : ' . $redirectUri);
            $io->note([
                'Cette URI doit être EXACTEMENT la même dans Google Cloud Console.',
                'Allez dans Google Cloud Console > APIs & Services > Credentials',
                'Modifiez votre ID client OAuth 2.0',
                'Dans "URI de redirection autorisées", ajoutez :',
                $redirectUri,
            ]);
        } catch (\Exception $e) {
            $io->warning('Impossible de générer l\'URI de redirection : ' . $e->getMessage());
            $io->note('URI de redirection attendue : http://localhost:8000/connect/google/check');
        }

        // Vérifier le client OAuth
        $io->section('Client OAuth');

        try {
            $client = $this->clientRegistry->getClient('google');
            $io->success('Le client OAuth Google est correctement configuré');
        } catch (\Exception $e) {
            $io->error('Erreur lors de la récupération du client OAuth : ' . $e->getMessage());
        }

        // Instructions
        $io->section('Instructions');

        if (!$clientId || !$clientSecret) {
            $io->note([
                'Pour configurer OAuth Google :',
                '1. Créez un fichier .env.local à la racine du projet',
                '2. Ajoutez les lignes suivantes :',
                '   OAUTH_GOOGLE_CLIENT_ID=votre_id_client_ici',
                '   OAUTH_GOOGLE_CLIENT_SECRET=votre_secret_client_ici',
                '3. Redémarrez votre serveur Symfony',
                '',
                'Pour obtenir les identifiants :',
                '1. Allez sur https://console.developers.google.com/',
                '2. Créez un projet ou sélectionnez-en un',
                '3. Activez l\'API Google+ ou Google Identity',
                '4. Allez dans "APIs & Services" > "Credentials"',
                '5. Créez un "ID client OAuth 2.0" de type "Application Web"',
                '6. Ajoutez l\'URI de redirection : http://localhost:8000/connect/google/check',
                '7. Copiez l\'ID client et le Secret client',
            ]);
        } else {
            $io->note([
                'Si vous avez toujours l\'erreur "invalid_client", vérifiez :',
                '1. Que les identifiants dans .env.local correspondent exactement à ceux de Google Cloud Console',
                '2. Qu\'il n\'y a pas d\'espaces avant/après les valeurs',
                '3. Que l\'URI de redirection dans Google Cloud Console est : http://localhost:8000/connect/google/check',
                '4. Que vous avez redémarré le serveur après avoir modifié .env.local',
                '5. Que le cache Symfony est vidé : php bin/console cache:clear',
            ]);
        }

        return Command::SUCCESS;
    }
}
