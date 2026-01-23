<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:assign-students-to-teacher',
    description: 'Assigne tous les élèves sans professeur à un professeur spécifique',
)]
class AssignStudentsToTeacherCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('teacher-email', InputArgument::OPTIONAL, 'Email du professeur', 'root@gmail.com')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $teacherEmail = $input->getArgument('teacher-email');

        // Trouver le professeur
        $teacher = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $teacherEmail]);
        if (!$teacher) {
            $io->error(sprintf('Aucun professeur trouvé avec l\'email "%s".', $teacherEmail));
            return Command::FAILURE;
        }

        if (!in_array('ROLE_TEACHER', $teacher->getRoles(), true)) {
            $io->error(sprintf('L\'utilisateur "%s" n\'est pas un professeur.', $teacherEmail));
            return Command::FAILURE;
        }

        // Trouver tous les élèves sans professeur
        $studentsWithoutTeacher = $this->entityManager->getRepository(User::class)
            ->createQueryBuilder('u')
            ->where('u.teacher IS NULL')
            ->andWhere('u.roles LIKE :role')
            ->setParameter('role', '%ROLE_STUDENT%')
            ->getQuery()
            ->getResult();

        if (empty($studentsWithoutTeacher)) {
            $io->success('Tous les élèves ont déjà un professeur assigné.');
            return Command::SUCCESS;
        }

        $io->section(sprintf('Élèves sans professeur trouvés : %d', count($studentsWithoutTeacher)));

        // Demander confirmation
        if (!$io->confirm(sprintf(
            'Voulez-vous assigner ces %d élèves au professeur %s (%s) ?',
            count($studentsWithoutTeacher),
            $teacher->getName(),
            $teacher->getEmail()
        ), true)) {
            $io->info('Opération annulée.');
            return Command::SUCCESS;
        }

        // Assigner les élèves au professeur
        $assigned = [];
        foreach ($studentsWithoutTeacher as $student) {
            $student->setTeacher($teacher);
            $assigned[] = [
                'name' => $student->getName(),
                'email' => $student->getEmail(),
                'level' => $student->getLevel() ? $student->getLevel()->label() : 'Non défini',
            ];
        }

        $this->entityManager->flush();

        $io->success(sprintf('%d élèves ont été assignés au professeur %s.', count($assigned), $teacher->getName()));

        // Afficher la liste des élèves assignés
        if (count($assigned) <= 20) {
            $io->table(
                ['Nom', 'Email', 'Niveau'],
                array_map(fn($s) => [$s['name'], $s['email'], $s['level']], $assigned)
            );
        } else {
            $io->info(sprintf('Liste des %d premiers élèves assignés :', min(10, count($assigned))));
            $io->table(
                ['Nom', 'Email', 'Niveau'],
                array_map(fn($s) => [$s['name'], $s['email'], $s['level']], array_slice($assigned, 0, 10))
            );
            $io->info(sprintf('... et %d autres élèves.', count($assigned) - 10));
        }

        return Command::SUCCESS;
    }
}
