<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    public function __construct(private readonly \App\Service\DashboardService $dashboardService)
    {
    }

    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        $user = $this->getUser();
        if ($this->isGranted('ROLE_GERANT')) {
            return $this->redirectToRoute('app_dashboard');
        }
        if ($this->isGranted('ROLE_CUISINE')) {
            return $this->render('home/index.html.twig', ['message' => 'Espace cuisine - écran cuisine disponible.']);
        }

        return $this->render('home/index.html.twig', ['message' => 'Espace serveur - prise de commande disponible.']);
    }

    #[Route('/dashboard', name: 'app_dashboard')]
    public function dashboard(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_GERANT');
        return $this->render('dashboard/index.html.twig', ['dashboard' => $this->dashboardService->build()]);
    }
}
