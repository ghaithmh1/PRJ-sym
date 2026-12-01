<?php

namespace App\DataFixtures;

use App\Entity\Categorie;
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
            }
        }

        $manager->flush();
    }
}
