<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:users:stats',
    description: 'Affiche les statistiques des utilisateurs',
)]
class ShowUsersStatsCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $userRepository = $this->entityManager->getRepository(User::class);

        // Récupérer tous les utilisateurs
        $allUsers = $userRepository->findAll();
        
        $teachers = [];
        $students = [];

        foreach ($allUsers as $user) {
            if (in_array('ROLE_TEACHER', $user->getRoles())) {
                $teachers[] = $user;
            } elseif (in_array('ROLE_STUDENT', $user->getRoles())) {
                $students[] = $user;
            }
        }

        $io->title('Statistiques des utilisateurs');

        $io->section('Vue d\'ensemble');
        $io->table(
            ['Type', 'Nombre'],
            [
                ['Professeurs', count($teachers)],
                ['Élèves', count($students)],
                ['Total', count($allUsers)],
            ]
        );

        if (!empty($teachers)) {
            $io->section('Professeurs');
            $teacherData = [];
            foreach ($teachers as $teacher) {
                $teacherData[] = [
                    $teacher->getEmail(),
                    $teacher->getName(),
                    count($teacher->getStudents()),
                ];
            }
            $io->table(
                ['Email', 'Nom', 'Nombre d\'élèves'],
                $teacherData
            );
        }

        if (!empty($students)) {
            $io->section('Élèves (premiers 10)');
            $studentData = [];
            $studentsToShow = array_slice($students, 0, 10);
            foreach ($studentsToShow as $student) {
                $studentData[] = [
                    $student->getEmail(),
                    $student->getName(),
                    $student->getLevel()?->label() ?? 'N/A',
                    $student->getTeacher()?->getName() ?? 'Aucun',
                ];
            }
            $io->table(
                ['Email', 'Nom', 'Niveau', 'Professeur'],
                $studentData
            );

            if (count($students) > 10) {
                $io->note(sprintf('... et %d autres élèves', count($students) - 10));
            }
        }

        return Command::SUCCESS;
    }
}
