<?php

namespace App\Controller;

use App\Repository\CategorieRepository;
use App\Repository\PlatRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(PlatRepository $plats, CategorieRepository $categories): Response
    {
        return $this->render('home/index.html.twig', [
            'nouveautes' => $plats->findBy(['disponible' => true], ['createdAt' => 'DESC', 'id' => 'DESC'], 6),
            'categories' => $categories->findBy([], ['nom' => 'ASC']),
        ]);
    }
}
