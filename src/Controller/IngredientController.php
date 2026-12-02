<?php

namespace App\Controller;

use App\Entity\Ingredient;
use App\Form\IngredientAllergenType;
use App\Form\IngredientType;
use App\Repository\IngredientRepository;
use App\Service\AllergenService;
use App\Service\IngredientAllergenManager;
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
    public function index(Request $request, IngredientRepository $repository, AllergenService $allergenService): Response
    {
        $pagination = $this->paginate(
            $repository->createQueryBuilder('i')
                ->addSelect('e')
                ->leftJoin('i.externalProduct', 'e')
                ->orderBy('i.name', 'ASC'),
            $request,
        );

        $allergenReports = [];
        foreach ($pagination['items'] as $ingredient) {
            $allergenReports[$ingredient->getId()] = $allergenService->ingredientAllergens($ingredient);
        }

        return $this->render('ingredient/index.html.twig', [
            'ingredients' => $pagination['items'],
            'allergenReports' => $allergenReports,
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
    public function edit(Request $request, Ingredient $ingredient, EntityManagerInterface $em, AllergenService $allergenService): Response
    {
        $form = $this->createForm(IngredientType::class, $ingredient);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Ingrédient modifié.');

            return $this->redirectToRoute('app_ingredient_edit', ['id' => $ingredient->getId()]);
        }

        $allergenForm = $this->createForm(IngredientAllergenType::class, [
            'manualAllergens' => implode(', ', $ingredient->getManualAllergens() ?? []),
            'noAllergens' => [] === $ingredient->getManualAllergens(),
        ]);

        return $this->render('ingredient/edit.html.twig', [
            'form' => $form,
            'ingredient' => $ingredient,
            'allergenForm' => $allergenForm,
            'allergenReport' => $allergenService->ingredientAllergens($ingredient),
        ]);
    }

    #[Route('/{id}/allergens', name: 'app_ingredient_allergens', methods: ['POST'])]
    public function allergens(Request $request, Ingredient $ingredient, IngredientAllergenManager $manager): Response
    {
        $form = $this->createForm(IngredientAllergenType::class);
        $form->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            $message = 'Formulaire d\'allergènes invalide.';
            foreach ($form->getErrors(true) as $error) {
                $message = $error->getMessage();
                break;
            }
            $this->addFlash('error', $message);

            return $this->redirectToRoute('app_ingredient_edit', ['id' => $ingredient->getId()]);
        }

        $result = $manager->update(
            $ingredient,
            $form->get('barcode')->getData(),
            $form->get('manualAllergens')->getData(),
            (bool) $form->get('noAllergens')->getData(),
        );
        $this->addFlash($result['type'], $result['message']);

        return $this->redirectToRoute('app_ingredient_edit', ['id' => $ingredient->getId()]);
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
