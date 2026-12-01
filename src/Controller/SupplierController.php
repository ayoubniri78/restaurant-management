<?php

namespace App\Controller;

use App\Entity\Supplier;
use App\Entity\SupplierIngredient;
use App\Form\SupplierIngredientType;
use App\Form\SupplierType;
use App\Repository\SupplierRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/suppliers')]
#[IsGranted('ROLE_GERANT')]
class SupplierController extends AbstractController
{
    use PaginationTrait;

    #[Route('', name: 'app_supplier_index', methods: ['GET'])]
    public function index(Request $request, SupplierRepository $repository): Response
    {
        $pagination = $this->paginate(
            $repository->createQueryBuilder('s')->orderBy('s.name', 'ASC'),
            $request,
        );

        return $this->render('supplier/index.html.twig', [
            'suppliers' => $pagination['items'],
            'page' => $pagination['page'],
            'pages' => $pagination['pages'],
        ]);
    }

    #[Route('/new', name: 'app_supplier_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $supplier = new Supplier();
        $form = $this->createForm(SupplierType::class, $supplier);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($supplier);
            $em->flush();
            $this->addFlash('success', 'Fournisseur créé.');
            return $this->redirectToRoute('app_supplier_show', ['id' => $supplier->getId()]);
        }
        return $this->render('supplier/new.html.twig', ['form' => $form]);
    }

    #[Route('/{id}', name: 'app_supplier_show', methods: ['GET', 'POST'])]
    public function show(Request $request, Supplier $supplier, EntityManagerInterface $em): Response
    {
        $link = new SupplierIngredient();
        $link->setSupplier($supplier);
        $linkForm = $this->createForm(SupplierIngredientType::class, $link);
        $linkForm->handleRequest($request);

        if ($linkForm->isSubmitted() && $linkForm->isValid()) {
            $em->persist($link);
            $em->flush();
            $this->addFlash('success', 'Ingrédient fournisseur ajouté.');
            return $this->redirectToRoute('app_supplier_show', ['id' => $supplier->getId()]);
        }

        return $this->render('supplier/show.html.twig', ['supplier' => $supplier, 'linkForm' => $linkForm]);
    }

    #[Route('/{id}/edit', name: 'app_supplier_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Supplier $supplier, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(SupplierType::class, $supplier);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Fournisseur modifié.');
            return $this->redirectToRoute('app_supplier_show', ['id' => $supplier->getId()]);
        }
        return $this->render('supplier/edit.html.twig', ['form' => $form, 'supplier' => $supplier]);
    }

    #[Route('/{id}/ingredients/{linkId}', name: 'app_supplier_ingredient_delete', methods: ['POST'])]
    public function deleteIngredient(Request $request, Supplier $supplier, int $linkId, EntityManagerInterface $em): Response
    {
        $link = $em->getRepository(SupplierIngredient::class)->find($linkId);
        if ($link && $link->getSupplier()?->getId() === $supplier->getId() && $this->isCsrfTokenValid('delete-si'.$linkId, $request->getPayload()->getString('_token'))) {
            $em->remove($link);
            $em->flush();
            $this->addFlash('success', 'Liaison supprimée.');
        }
        return $this->redirectToRoute('app_supplier_show', ['id' => $supplier->getId()]);
    }

    #[Route('/{id}', name: 'app_supplier_delete', methods: ['POST'])]
    public function delete(Request $request, Supplier $supplier, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete'.$supplier->getId(), $request->getPayload()->getString('_token'))) {
            if ($supplier->getPurchases()->count() > 0) {
                $this->addFlash('error', 'Impossible de supprimer un fournisseur avec achats. Conservez-le pour l\'historique.');
            } else {
                $em->remove($supplier);
                $em->flush();
                $this->addFlash('success', 'Fournisseur supprimé.');
            }
        }
        return $this->redirectToRoute('app_supplier_index');
    }
}
