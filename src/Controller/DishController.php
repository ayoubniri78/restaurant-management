<?php

namespace App\Controller;

use App\Entity\Dish;
use App\Entity\RecipeItem;
use App\Form\DishType;
use App\Form\RecipeLineType;
use App\Repository\DishRepository;
use App\Repository\PreparationRepository;
use App\Service\AllergenService;
use App\Service\RecipeExpander;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/dishes')]
#[IsGranted('ROLE_GERANT')]
class DishController extends AbstractController
{
    use PaginationTrait;

    #[Route('', name: 'app_dish_index', methods: ['GET'])]
    public function index(Request $request, DishRepository $repository): Response
    {
        $pagination = $this->paginate(
            $repository->createQueryBuilder('d')->orderBy('d.name', 'ASC'),
            $request,
        );

        return $this->render('dish/index.html.twig', [
            'dishes' => $pagination['items'],
            'page' => $pagination['page'],
            'pages' => $pagination['pages'],
        ]);
    }

    #[Route('/new', name: 'app_dish_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $dish = new Dish();
        $form = $this->createForm(DishType::class, $dish);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($dish);
            $em->flush();
            $this->addFlash('success', 'Plat créé. Ajoutez maintenant sa recette (BR-01).');
            return $this->redirectToRoute('app_dish_show', ['id' => $dish->getId()]);
        }
        return $this->render('dish/new.html.twig', ['form' => $form]);
    }

    #[Route('/{id}', name: 'app_dish_show', methods: ['GET', 'POST'])]
    public function show(Request $request, Dish $dish, EntityManagerInterface $em, PreparationRepository $prepRepo, RecipeExpander $expander, AllergenService $allergenService): Response
    {
        $lineForm = $this->createForm(RecipeLineType::class, null, ['preparation_choices' => $prepRepo->findBy([], ['name' => 'ASC'])]);
        $lineForm->handleRequest($request);

        if ($lineForm->isSubmitted() && $lineForm->isValid()) {
            $item = new RecipeItem();
            $item->setDish($dish);
            $item->setQuantity((string) $lineForm->get('quantity')->getData());
            $item->setUnit($lineForm->get('unit')->getData());
            $type = $lineForm->get('componentType')->getData();
            if ($type === 'ingredient') {
                $ingredient = $lineForm->get('ingredient')->getData();
                if (!$ingredient) { $this->addFlash('error', 'Veuillez choisir un ingrédient.'); return $this->redirectToRoute('app_dish_show', ['id' => $dish->getId()]); }
                $item->setIngredient($ingredient);
            } else {
                $sub = $lineForm->get('subPreparation')->getData();
                if (!$sub) { $this->addFlash('error', 'Veuillez choisir une préparation.'); return $this->redirectToRoute('app_dish_show', ['id' => $dish->getId()]); }
                $item->setSubPreparation($sub);
            }

            try {
                $expander->assertValidRecipeItem($item);
                $dish->addRecipeItem($item);
                $em->persist($item);
                $em->flush();
                $expander->expandDish($dish); // validates BR-03/BR-15 recursively
                $this->addFlash('success', 'Ligne de recette ajoutée.');
            } catch (\DomainException|\InvalidArgumentException $e) {
                $em->remove($item);
                $dish->getRecipeItems()->removeElement($item);
                $em->flush();
                $this->addFlash('error', $e->getMessage());
            }
            return $this->redirectToRoute('app_dish_show', ['id' => $dish->getId()]);
        }

        return $this->render('dish/show.html.twig', [
            'dish' => $dish,
            'lineForm' => $lineForm,
            'allergenReport' => $allergenService->dishAllergens($dish),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_dish_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Dish $dish, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(DishType::class, $dish);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Plat modifié.');
            return $this->redirectToRoute('app_dish_show', ['id' => $dish->getId()]);
        }
        return $this->render('dish/edit.html.twig', ['form' => $form, 'dish' => $dish]);
    }

    #[Route('/{id}/recipe-items/{itemId}', name: 'app_dish_recipe_item_delete', methods: ['POST'])]
    public function deleteRecipeItem(Request $request, Dish $dish, int $itemId, EntityManagerInterface $em): Response
    {
        $item = $em->getRepository(RecipeItem::class)->find($itemId);
        if ($item && $item->getDish()?->getId() === $dish->getId() && $this->isCsrfTokenValid('delete-ri'.$itemId, $request->getPayload()->getString('_token'))) {
            $dish->getRecipeItems()->removeElement($item);
            $em->remove($item);
            $em->flush();
            $this->addFlash('success', 'Ligne supprimée.');
        }
        return $this->redirectToRoute('app_dish_show', ['id' => $dish->getId()]);
    }

    #[Route('/{id}', name: 'app_dish_delete', methods: ['POST'])]
    public function delete(Request $request, Dish $dish, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete'.$dish->getId(), $request->getPayload()->getString('_token'))) {
            $usedInOrders = $em->getRepository(\App\Entity\OrderItem::class)->count(['dish' => $dish]);
            $usedInMenus = $em->getRepository(\App\Entity\MenuSectionOption::class)->count(['dish' => $dish]);
            if ($usedInOrders > 0 || $usedInMenus > 0) {
                $dish->setActive(false);
                $em->flush();
                $this->addFlash('warning', 'Plat désactivé car il est utilisé dans des commandes ou menus.');
            } else {
                $em->remove($dish);
                $em->flush();
                $this->addFlash('success', 'Plat supprimé.');
            }
        }
        return $this->redirectToRoute('app_dish_index');
    }
}
