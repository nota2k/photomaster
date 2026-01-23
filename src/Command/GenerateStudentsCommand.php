<?php

namespace App\Command;

use App\Entity\User;
use App\Enum\Level;
use Doctrine\ORM\EntityManagerInterface;
use Faker\Factory;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:generate-students',
    description: 'Génère des élèves avec des données aléatoires via Faker',
)]
class GenerateStudentsCommand extends Command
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
            ->addArgument('count', InputArgument::OPTIONAL, 'Nombre d\'élèves à générer', 10)
            ->addOption('teacher-email', 't', InputOption::VALUE_OPTIONAL, 'Email du professeur à assigner aux élèves', 'root@gmail.com')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $count = (int) $input->getArgument('count');
        $teacherEmail = $input->getOption('teacher-email');

        // Récupérer le professeur
        $teacher = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $teacherEmail]);

        if (!$teacher) {
            $io->error(sprintf('Le professeur avec l\'email "%s" n\'existe pas.', $teacherEmail));
            $io->note('Utilisez la commande "php bin/console app:create-teacher" pour créer un professeur.');
            return Command::FAILURE;
        }

        if (!in_array('ROLE_TEACHER', $teacher->getRoles())) {
            $io->error(sprintf('L\'utilisateur "%s" n\'est pas un professeur.', $teacherEmail));
            return Command::FAILURE;
        }

        // Initialiser Faker en français
        $faker = Factory::create('fr_FR');

        $io->info(sprintf('Génération de %d élèves...', $count));
        $io->progressStart($count);

        $levels = Level::cases();
        $generatedStudents = [];

        for ($i = 0; $i < $count; $i++) {
            // Générer un email unique
            $email = $faker->unique()->safeEmail();

            // Créer l'élève
            $student = new User();
            $student->setEmail($email);
            $firstName = $faker->firstName();
            $lastName = $faker->lastName();
            $student->setFirstName($firstName);
            $student->setLastName($lastName);
            $student->setName($firstName . ' ' . $lastName); // Garde le champ name pour compatibilité
            $student->setRoles(['ROLE_STUDENT']);
            $student->setLevel($faker->randomElement($levels));
            $student->setTeacher($teacher);

            // Mot de passe par défaut : "password"
            $hashedPassword = $this->passwordHasher->hashPassword($student, 'password');
            $student->setPassword($hashedPassword);

            $this->entityManager->persist($student);

            $generatedStudents[] = [
                'email' => $email,
                'name' => $student->getName(),
                'level' => $student->getLevel()->label(),
            ];

            $io->progressAdvance();

            // Flush tous les 20 élèves pour optimiser les performances
            if (($i + 1) % 20 === 0) {
                $this->entityManager->flush();
            }
        }

        // Flush final pour les élèves restants
        $this->entityManager->flush();
        $io->progressFinish();

        $io->success(sprintf('%d élèves générés avec succès !', $count));
        $io->info(sprintf('Professeur assigné : %s (%s)', $teacher->getName(), $teacher->getEmail()));
        $io->info('Mot de passe par défaut pour tous les élèves : password');

        // Afficher quelques exemples d'élèves générés
        if ($count <= 10) {
            $io->section('Élèves générés :');
            $io->table(
                ['Email', 'Nom', 'Niveau'],
                array_map(fn($s) => [$s['email'], $s['name'], $s['level']], $generatedStudents)
            );
        } else {
            $io->section('Exemples d\'élèves générés :');
            $io->table(
                ['Email', 'Nom', 'Niveau'],
                array_map(fn($s) => [$s['email'], $s['name'], $s['level']], array_slice($generatedStudents, 0, 5))
            );
            $io->note(sprintf('... et %d autres élèves', $count - 5));
        }

        return Command::SUCCESS;
    }
}
