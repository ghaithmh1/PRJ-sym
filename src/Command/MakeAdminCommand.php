<?php

namespace App\Command;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/** Donne le rôle administrateur à un compte existant : php bin/console app:make-admin email@exemple.tn */
#[AsCommand(name: 'app:make-admin', description: 'Donne le rôle ROLE_ADMIN à un utilisateur existant')]
final class MakeAdminCommand
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly EntityManagerInterface $em,
    ) {
    }

    public function __invoke(SymfonyStyle $io, #[Argument('Email du compte')] string $email): int
    {
        $user = $this->users->findOneBy(['email' => $email]);
        if (!$user) {
            $io->error("Aucun compte avec l'email $email.");

            return Command::FAILURE;
        }

        $user->setRoles(['ROLE_ADMIN']);
        $this->em->flush();
        $io->success("$email est maintenant administrateur.");

        return Command::SUCCESS;
    }
}
