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
            ->addArgument('firstName', InputArgument::OPTIONAL, 'Prénom de l\'élève', 'Prénom')
            ->addArgument('lastName', InputArgument::OPTIONAL, 'Nom de l\'élève', 'Nom')
            ->addArgument('level', InputArgument::OPTIONAL, 'Niveau (beginner/intermediate/advanced)', 'beginner')
            ->addArgument('teacher-email', InputArgument::OPTIONAL, 'Email du professeur', 'root@gmail.com')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = $input->getArgument('email');
        $password = $input->getArgument('password');
        $firstName = $input->getArgument('firstName');
        $lastName = $input->getArgument('lastName');
        $levelValue = $input->getArgument('level');
        $teacherEmail = $input->getArgument('teacher-email');

        // Vérifier si l'utilisateur existe déjà
        $existingUser = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
        if ($existingUser) {
            $io->error(sprintf('Un utilisateur avec l\'email "%s" existe déjà.', $email));
            return Command::FAILURE;
        }

        // Trouver le professeur
        $teacher = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $teacherEmail]);
        if (!$teacher) {
            $io->error(sprintf('Aucun professeur trouvé avec l\'email "%s".', $teacherEmail));
            $io->info('Créez d\'abord un professeur avec : php bin/console app:create-teacher');
            return Command::FAILURE;
        }

        if (!in_array('ROLE_TEACHER', $teacher->getRoles(), true)) {
            $io->error(sprintf('L\'utilisateur "%s" n\'est pas un professeur.', $teacherEmail));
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
        $student->setFirstName($firstName);
        $student->setLastName($lastName);
        $student->setName($firstName . ' ' . $lastName); // Garde le champ name pour compatibilité
        $student->setRoles(['ROLE_STUDENT']);
        $student->setLevel($level);
        $student->setTeacher($teacher);

        $hashedPassword = $this->passwordHasher->hashPassword($student, $password);
        $student->setPassword($hashedPassword);

        $this->entityManager->persist($student);
        $this->entityManager->flush();

        $io->success(sprintf('Élève "%s %s" créé avec succès !', $firstName, $lastName));
        $io->table(
            ['Propriété', 'Valeur'],
            [
                ['Email', $email],
                ['Prénom', $firstName],
                ['Nom', $lastName],
                ['Niveau', $level->label()],
                ['Professeur', sprintf('%s (%s)', $teacher->getName(), $teacher->getEmail())],
                ['Rôles', 'ROLE_STUDENT'],
            ]
        );

        return Command::SUCCESS;
    }
}
