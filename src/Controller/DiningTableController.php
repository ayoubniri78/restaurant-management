<?php

namespace App\Controller;

use App\Entity\DiningTable;
use App\Form\DiningTableType;
use App\Repository\DiningTableRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/tables')]
#[IsGranted('ROLE_GERANT')]
class DiningTableController extends AbstractController
{
    use PaginationTrait;

    #[Route('', name: 'app_dining_table_index', methods: ['GET'])]
    public function index(Request $request, DiningTableRepository $repository): Response
    {
        $pagination = $this->paginate(
            $repository->createQueryBuilder('t')->orderBy('t.number', 'ASC'),
            $request,
        );

        return $this->render('dining_table/index.html.twig', [
            'tables' => $pagination['items'],
            'page' => $pagination['page'],
            'pages' => $pagination['pages'],
        ]);
    }

    #[Route('/new', name: 'app_dining_table_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $table = new DiningTable();
        $form = $this->createForm(DiningTableType::class, $table);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($table);
            $em->flush();
            $this->addFlash('success', 'Table créée.');
            return $this->redirectToRoute('app_dining_table_index');
        }
        return $this->render('dining_table/new.html.twig', ['form' => $form]);
    }

    #[Route('/{id}/edit', name: 'app_dining_table_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, DiningTable $table, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(DiningTableType::class, $table);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Table modifiée.');
            return $this->redirectToRoute('app_dining_table_index');
        }
        return $this->render('dining_table/edit.html.twig', ['form' => $form, 'table' => $table]);
    }

    #[Route('/{id}', name: 'app_dining_table_delete', methods: ['POST'])]
    public function delete(Request $request, DiningTable $table, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete'.$table->getId(), $request->getPayload()->getString('_token'))) {
            if ($table->getCustomerOrders()->count() > 0) {
                $table->setActive(false);
                $em->flush();
                $this->addFlash('warning', 'Table désactivée car elle a un historique de commandes.');
            } else {
                $em->remove($table);
                $em->flush();
                $this->addFlash('success', 'Table supprimée.');
            }
        }
        return $this->redirectToRoute('app_dining_table_index');
    }
}
