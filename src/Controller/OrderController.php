<?php

namespace App\Controller;

use App\Enum\OrderItemStatus;
use App\Repository\CustomerOrderRepository;
use App\Repository\DiningTableRepository;
use App\Repository\DishRepository;
use App\Repository\OrderItemRepository;
use App\Entity\User;
use App\Service\OrderService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/orders')]
class OrderController extends AbstractController
{
    public function __construct(
        private readonly CustomerOrderRepository $orderRepository,
        private readonly DiningTableRepository $diningTableRepository,
        private readonly DishRepository $dishRepository,
        private readonly OrderItemRepository $orderItemRepository,
        private readonly OrderService $orderService,
    ) {
    }

    #[Route('', name: 'app_order_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('order/index.html.twig', [
            'orders' => $this->orderRepository->findBy([], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'app_order_new', methods: ['GET'])]
    #[IsGranted('ROLE_SERVEUR')]
    public function new(): Response
    {
        return $this->render('order/new.html.twig', [
            'tables' => $this->diningTableRepository->findBy(['active' => true], ['number' => 'ASC']),
            'dishes' => $this->dishRepository->findBy(['active' => true], ['name' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'app_order_create', methods: ['POST'])]
    #[IsGranted('ROLE_SERVEUR')]
    public function create(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('order_new', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $table = $this->diningTableRepository->find((int) $request->request->get('table'));
        $dish = $this->dishRepository->find((int) $request->request->get('dish'));
        $quantity = max(1, (int) $request->request->get('quantity', 1));
        if ($table === null || $dish === null) {
            throw $this->createNotFoundException();
        }

        /** @var User $user */
        $user = $this->getUser();

        try {
            $order = $this->orderService->createDraftOrder($table, $user);
            $this->orderService->addDishItemToOrder($order, $dish, $quantity);
            $this->orderService->confirmOrder($order);
            $this->addFlash('success', 'Commande confirmée.');
        } catch (\RuntimeException | \InvalidArgumentException $e) {
            $this->addFlash('error', $e->getMessage());

            return $this->redirectToRoute('app_order_new');
        }

        return $this->redirectToRoute('app_kitchen_index');
    }

    #[Route('/{id}/cancel', name: 'app_order_cancel', methods: ['POST'])]
    #[IsGranted('ROLE_SERVEUR')]
    public function cancelOrder(int $id, Request $request): Response
    {
        $order = $this->orderRepository->find($id);
        if ($order === null) {
            throw $this->createNotFoundException();
        }
        if (!$this->isCsrfTokenValid('cancel_order_' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        try {
            $this->orderService->cancelOrder($order);
            $this->addFlash('success', 'Commande annulée.');
        } catch (\RuntimeException | \InvalidArgumentException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_order_index');
    }

    #[Route('/item/{id}/cancel', name: 'app_order_item_cancel', methods: ['POST'])]
    #[IsGranted('ROLE_SERVEUR')]
    public function cancelItem(int $id, Request $request): Response
    {
        $item = $this->orderItemRepository->find($id);
        if ($item === null) {
            throw $this->createNotFoundException();
        }
        if (!$this->isCsrfTokenValid('cancel_item_' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        try {
            $this->orderService->cancelItem($item);
            $this->addFlash('success', 'Article annulé.');
        } catch (\RuntimeException | \InvalidArgumentException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_order_index');
    }

    #[Route('/item/{id}/serve', name: 'app_order_item_serve', methods: ['POST'])]
    #[IsGranted('ROLE_SERVEUR')]
    public function serve(int $id, Request $request): Response
    {
        $item = $this->orderItemRepository->find($id);
        if ($item === null) {
            throw $this->createNotFoundException();
        }
        if (!$this->isCsrfTokenValid('serve_item_' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        /** @var User $user */
        $user = $this->getUser();

        try {
            $this->orderService->serveItem($item, $user);
            $this->addFlash('success', 'Plat servi.');
        } catch (\RuntimeException | \InvalidArgumentException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_order_index');
    }
}
