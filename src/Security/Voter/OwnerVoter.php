<?php

namespace App\Security\Voter;

use App\Entity\Commande;
use App\Entity\Reservation;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Un client ne peut voir / annuler QUE ses propres commandes et réservations.
 * Protège contre l'IDOR : changer l'id dans l'URL (/mes-commandes/12 -> /13)
 * ne donne pas accès aux données d'un autre client.
 */
final class OwnerVoter extends Voter
{
    public const VIEW = 'OWNER_VIEW';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::VIEW === $attribute && ($subject instanceof Commande || $subject instanceof Reservation);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        /** @var Commande|Reservation $subject */
        return $subject->getClient() === $user;
    }
}
