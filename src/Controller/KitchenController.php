<?php

namespace App\Controller;

use App\Entity\CustomerOrder;
use App\Enum\OrderItemStatus;
use App\Enum\OrderStatus;
use App\Repository\CustomerOrderRepository;
use App\Repository\OrderItemRepository;
use App\Service\OrderService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/kitchen')]
#[IsGranted('ROLE_CUISINE')]
class KitchenController extends AbstractController
{
    public function __construct(
        private readonly CustomerOrderRepository $orderRepository,
        private readonly OrderItemRepository $orderItemRepository,
        private readonly OrderService $orderService,
    ) {
    }

    #[Route('', name: 'app_kitchen_index', methods: ['GET'])]
    public function index(): Response
    {
        $orders = $this->orderRepository->findBy(
            ['status' => [OrderStatus::CONFIRMED, OrderStatus::IN_PREPARATION, OrderStatus::READY]],
            ['createdAt' => 'ASC'],
        );

        return $this->render('kitchen/index.html.twig', ['orders' => $orders]);
    }

    #[Route('/item/{id}/in-preparation', name: 'app_kitchen_item_in_preparation', methods: ['POST'])]
    public function inPreparation(int $id, Request $request): Response
    {
        return $this->changeItemStatus($id, OrderItemStatus::IN_PREPARATION, $request);
    }

    #[Route('/item/{id}/ready', name: 'app_kitchen_item_ready', methods: ['POST'])]
    public function ready(int $id, Request $request): Response
    {
        return $this->changeItemStatus($id, OrderItemStatus::READY, $request);
    }

    private function changeItemStatus(int $id, OrderItemStatus $to, Request $request): Response
    {
        $item = $this->orderItemRepository->find($id);
        if ($item === null) {
            throw $this->createNotFoundException();
        }
        if (!$this->isCsrfTokenValid('kitchen_item_' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $this->orderService->updateItemKitchenStatus($item, $to);
        $this->addFlash('success', 'Statut mis à jour.');

        return $this->redirectToRoute('app_kitchen_index');
    }
}
