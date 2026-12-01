<?php

namespace App\Controller;

use App\Entity\Plat;
use App\Repository\CategorieRepository;
use App\Repository\PlatRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class MenuController extends AbstractController
{
    #[Route('/menu', name: 'app_menu', methods: ['GET'])]
    public function index(Request $request, PlatRepository $plats, CategorieRepository $categories): Response
    {
        $q = trim($request->query->getString('q'));
        $categorieId = $request->query->getInt('categorie');
        $categorie = $categorieId ? $categories->find($categorieId) : null;

        return $this->render('menu/index.html.twig', [
            'plats' => $plats->search($q, $categorie, true),
            'categories' => $categories->findBy([], ['nom' => 'ASC']),
            'q' => $q,
            'categorieActive' => $categorie,
        ]);
    }

    #[Route('/menu/{id}', name: 'app_menu_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Plat $plat): Response
    {
        if (!$plat->isDisponible()) {
            throw $this->createNotFoundException('Plat indisponible.');
        }

        return $this->render('menu/show.html.twig', ['plat' => $plat]);
    }
}
