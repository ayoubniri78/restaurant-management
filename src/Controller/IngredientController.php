<?php

namespace App\Controller;

use App\Entity\Ingredient;
use App\Form\IngredientType;
use App\Repository\IngredientRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/ingredients')]
#[IsGranted('ROLE_GERANT')]
class IngredientController extends AbstractController
{
    use PaginationTrait;

    #[Route('', name: 'app_ingredient_index', methods: ['GET'])]
    public function index(Request $request, IngredientRepository $repository): Response
    {
        $pagination = $this->paginate(
            $repository->createQueryBuilder('i')->orderBy('i.name', 'ASC'),
            $request,
        );

        return $this->render('ingredient/index.html.twig', [
            'ingredients' => $pagination['items'],
            'page' => $pagination['page'],
            'pages' => $pagination['pages'],
        ]);
    }

    #[Route('/new', name: 'app_ingredient_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $ingredient = new Ingredient();
        $form = $this->createForm(IngredientType::class, $ingredient);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($ingredient);
            $em->flush();
            $this->addFlash('success', 'Ingrédient créé.');
            return $this->redirectToRoute('app_ingredient_index');
        }
        return $this->render('ingredient/new.html.twig', ['form' => $form]);
    }

    #[Route('/{id}/edit', name: 'app_ingredient_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Ingredient $ingredient, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(IngredientType::class, $ingredient);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Ingrédient modifié.');
            return $this->redirectToRoute('app_ingredient_index');
        }
        return $this->render('ingredient/edit.html.twig', ['form' => $form, 'ingredient' => $ingredient]);
    }

    #[Route('/{id}', name: 'app_ingredient_delete', methods: ['POST'])]
    public function delete(Request $request, Ingredient $ingredient, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete'.$ingredient->getId(), $request->getPayload()->getString('_token'))) {
            if ($ingredient->getRecipeItems()->count() > 0 || $ingredient->getStockMovements()->count() > 0) {
                $ingredient->setActive(false);
                $em->flush();
                $this->addFlash('warning', 'Ingrédient désactivé car il est utilisé dans des recettes ou mouvements de stock.');
            } else {
                $em->remove($ingredient);
                $em->flush();
                $this->addFlash('success', 'Ingrédient supprimé.');
            }
        }
        return $this->redirectToRoute('app_ingredient_index');
    }
}
