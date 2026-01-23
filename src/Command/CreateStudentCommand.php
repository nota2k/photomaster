<?php

namespace App\Command;

use App\Entity\User;
use App\Enum\Level;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-student',
    description: 'Crée un élève avec email et mot de passe',
)]
class CreateStudentCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'Email de l\'élève')
            ->addArgument('password', InputArgument::REQUIRED, 'Mot de passe')
            ->addArgument('name', InputArgument::OPTIONAL, 'Nom de l\'élève', 'Élève')
            ->addArgument('level', InputArgument::OPTIONAL, 'Niveau (beginner/intermediate/advanced)', 'beginner')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = $input->getArgument('email');
        $password = $input->getArgument('password');
        $name = $input->getArgument('name');
        $levelValue = $input->getArgument('level');

        // Vérifier si l'utilisateur existe déjà
        $existingUser = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
        if ($existingUser) {
            $io->error(sprintf('Un utilisateur avec l\'email "%s" existe déjà.', $email));
            return Command::FAILURE;
        }

        // Convertir le niveau
        $level = match($levelValue) {
            'amateur' => Level::Amateur,
            'advanced', 'avance' => Level::Advanced,
            'expert' => Level::Expert,
            default => Level::Beginner,
        };

        // Créer l'élève
        $student = new User();
        $student->setEmail($email);
        $student->setName($name);
        $student->setRoles(['ROLE_STUDENT']);
        $student->setLevel($level);

        $hashedPassword = $this->passwordHasher->hashPassword($student, $password);
        $student->setPassword($hashedPassword);

        $this->entityManager->persist($student);
        $this->entityManager->flush();

        $io->success(sprintf('Élève "%s" créé avec succès !', $name));
        $io->table(
            ['Propriété', 'Valeur'],
            [
                ['Email', $email],
                ['Nom', $name],
                ['Niveau', $level->label()],
                ['Rôles', 'ROLE_STUDENT'],
            ]
        );

        return Command::SUCCESS;
    }
}
