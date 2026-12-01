<?php

namespace App\DataFixtures;

use App\Entity\Categorie;
use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Entity\Reservation;
use App\Entity\Plat;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Données de démo : php bin/console doctrine:fixtures:load
 */
class AppFixtures extends Fixture
{
    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        // Comptes de test
        $admin = (new User())
            ->setEmail('admin@resto.tn')
            ->setNom('Admin')
            ->setPrenom('Resto')
            ->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->hasher->hashPassword($admin, 'admin123'));
        $manager->persist($admin);

        $client = (new User())
            ->setEmail('client@resto.tn')
            ->setNom('Ben Ali')
            ->setPrenom('Sami')
            ->setTelephone('20123456');
        $client->setPassword($this->hasher->hashPassword($client, 'client123'));
        $manager->persist($client);

        // Catégories et plats
        $menu = [
            'Entrées' => [
                ['Salade méchouia', 'Poivrons et tomates grillés, thon, œuf', '8.50'],
                ['Brik à l\'œuf', 'Feuille de malsouka, œuf, thon, persil', '4.00'],
                ['Chorba frik', 'Soupe traditionnelle à l\'agneau', '7.00'],
            ],
            'Plats' => [
                ['Couscous au poisson', 'Couscous fin, mérou et légumes', '28.00'],
                ['Ojja merguez', 'Œufs, sauce tomate épicée, merguez', '16.00'],
                ['Escalope panée', 'Escalope de poulet, frites, salade', '18.50'],
                ['Pizza 4 fromages', 'Mozzarella, emmental, chèvre, gorgonzola', '19.00'],
            ],
            'Desserts' => [
                ['Bambalouni', 'Beignet tunisien au sucre', '3.50'],
                ['Assida zgougou', 'Crème de pin d\'Alep, fruits secs', '9.00'],
            ],
            'Boissons' => [
                ['Citronnade', 'Citron frais pressé', '4.50'],
                ['Thé à la menthe', 'Avec pignons', '3.00'],
            ],
        ];

        $tousLesPlats = [];
        foreach ($menu as $nomCategorie => $plats) {
            $categorie = (new Categorie())->setNom($nomCategorie);
            $manager->persist($categorie);

            foreach ($plats as [$nom, $description, $prix]) {
                $plat = (new Plat())
                    ->setNom($nom)
                    ->setDescription($description)
                    ->setPrix($prix)
                    ->setCategorie($categorie);
                $manager->persist($plat);
                $tousLesPlats[] = $plat;
            }
        }

        // Commandes sur les 7 derniers jours (pour les statistiques du dashboard)
        mt_srand(42); // valeurs aléatoires mais reproductibles
        $statuts = array_values(Commande::STATUTS);
        for ($i = 0; $i < 14; ++$i) {
            $commande = (new Commande())
                ->setClient($client)
                ->setDateCommande(new \DateTimeImmutable(sprintf('-%d days %d hours', mt_rand(0, 6), mt_rand(0, 10))))
                ->setStatut($statuts[mt_rand(0, count($statuts) - 1)])
                ->setAdresseLivraison(0 === $i % 3 ? null : 'Rue de Marseille, Tunis');
            for ($j = 0, $n = mt_rand(1, 3); $j < $n; ++$j) {
                $plat = $tousLesPlats[mt_rand(0, count($tousLesPlats) - 1)];
                $commande->addLigne((new LigneCommande())->setPlat($plat)->setPrixUnitaire($plat->getPrix())->setQuantite(mt_rand(1, 3)));
            }
            $manager->persist($commande->recalculerTotal());
        }

        // Réservations passées et à venir
        foreach (['-3 days 20:00', '-1 day 13:00', '+1 day 20:30', '+2 days 12:30', '+5 days 21:00'] as $k => $quand) {
            $manager->persist((new Reservation())
                ->setClient($client)
                ->setDateReservation(new \DateTimeImmutable($quand))
                ->setNbPersonnes(2 + $k)
                ->setStatut($k < 2 ? Reservation::STATUT_CONFIRMEE : Reservation::STATUT_EN_ATTENTE)
                ->setCommentaire(2 === $k ? 'Table en terrasse si possible' : null));
        }

        $manager->flush();
    }
}
