<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-teacher',
    description: 'Crée un utilisateur professeur',
)]
class CreateTeacherCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        // Vérifier si l'utilisateur existe déjà
        $existingUser = $this->entityManager->getRepository(User::class)->findOneBy(['email' => 'root@gmail.com']);

        if ($existingUser) {
            $io->warning('L\'utilisateur "root@gmail.com" existe déjà.');
            return Command::SUCCESS;
        }

        // Créer le nouvel utilisateur
        $user = new User();
        $user->setEmail('root@gmail.com');
        $user->setFirstName('Root');
        $user->setLastName('Teacher');
        $user->setName('Root Teacher'); // Garde le champ name pour compatibilité
        $user->setRoles(['ROLE_TEACHER']);

        // Hasher le mot de passe
        $hashedPassword = $this->passwordHasher->hashPassword($user, 'root');
        $user->setPassword($hashedPassword);

        // Persister en base de données
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success('Utilisateur professeur "root" créé avec succès !');
        $io->info('Email: root@gmail.com');
        $io->info('Mot de passe: root');

        return Command::SUCCESS;
    }
}
