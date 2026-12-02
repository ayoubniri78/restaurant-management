<?php

namespace App\Controller;

use App\Entity\Preparation;
use App\Entity\RecipeItem;
use App\Form\PreparationType;
use App\Form\RecipeLineType;
use App\Repository\PreparationRepository;
use App\Service\RecipeExpander;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/preparations')]
#[IsGranted('ROLE_GERANT')]
class PreparationController extends AbstractController
{
    use PaginationTrait;

    #[Route('', name: 'app_preparation_index', methods: ['GET'])]
    public function index(Request $request, PreparationRepository $repository): Response
    {
        $pagination = $this->paginate(
            $repository->createQueryBuilder('p')->orderBy('p.name', 'ASC'),
            $request,
        );

        return $this->render('preparation/index.html.twig', [
            'preparations' => $pagination['items'],
            'page' => $pagination['page'],
            'pages' => $pagination['pages'],
        ]);
    }

    #[Route('/new', name: 'app_preparation_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $preparation = new Preparation();
        $form = $this->createForm(PreparationType::class, $preparation);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($preparation);
            $em->flush();
            $this->addFlash('success', 'Préparation créée. Ajoutez maintenant ses lignes de recette.');
            return $this->redirectToRoute('app_preparation_show', ['id' => $preparation->getId()]);
        }
        return $this->render('preparation/new.html.twig', ['form' => $form]);
    }

    #[Route('/{id}', name: 'app_preparation_show', methods: ['GET', 'POST'])]
    public function show(Request $request, Preparation $preparation, EntityManagerInterface $em, PreparationRepository $prepRepo, RecipeExpander $expander): Response
    {
        $choices = array_filter($prepRepo->findBy([], ['name' => 'ASC']), fn (Preparation $p) => $p->getId() !== $preparation->getId());
        $lineForm = $this->createForm(RecipeLineType::class, null, ['preparation_choices' => $choices]);
        $lineForm->handleRequest($request);

        if ($lineForm->isSubmitted() && $lineForm->isValid()) {
            $item = new RecipeItem();
            $item->setPreparation($preparation);
            $item->setQuantity((string) $lineForm->get('quantity')->getData());
            $item->setUnit($lineForm->get('unit')->getData());

            $type = $lineForm->get('componentType')->getData();
            if ($type === 'ingredient') {
                $ingredient = $lineForm->get('ingredient')->getData();
                if (!$ingredient) { $this->addFlash('error', 'Veuillez choisir un ingrédient.'); return $this->redirectToRoute('app_preparation_show', ['id' => $preparation->getId()]); }
                $item->setIngredient($ingredient);
            } else {
                $sub = $lineForm->get('subPreparation')->getData();
                if (!$sub) { $this->addFlash('error', 'Veuillez choisir une préparation.'); return $this->redirectToRoute('app_preparation_show', ['id' => $preparation->getId()]); }
                if ($sub->getId() === $preparation->getId()) { $this->addFlash('error', 'Une préparation ne peut pas se contenir elle-même.'); return $this->redirectToRoute('app_preparation_show', ['id' => $preparation->getId()]); }
                $item->setSubPreparation($sub);
            }

            try {
                $expander->assertValidRecipeItem($item);
                // BR-15: simulate cycle by temporarily adding to collection then expanding
                $preparation->addRecipeItem($item);
                $em->persist($item);
                $em->flush(); // persist to get consistent state; cycle check below on graph
                $expander->expandPreparation($preparation);
                $this->addFlash('success', 'Ligne de recette ajoutée.');
            } catch (\DomainException|\InvalidArgumentException $e) {
                $em->remove($item);
                $preparation->getRecipeItems()->removeElement($item);
                $em->flush();
                $this->addFlash('error', $e->getMessage());
            }

            return $this->redirectToRoute('app_preparation_show', ['id' => $preparation->getId()]);
        }

        return $this->render('preparation/show.html.twig', ['preparation' => $preparation, 'lineForm' => $lineForm]);
    }

    #[Route('/{id}/edit', name: 'app_preparation_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Preparation $preparation, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(PreparationType::class, $preparation);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Préparation modifiée.');
            return $this->redirectToRoute('app_preparation_show', ['id' => $preparation->getId()]);
        }
        return $this->render('preparation/edit.html.twig', ['form' => $form, 'preparation' => $preparation]);
    }

    #[Route('/{id}/recipe-items/{itemId}', name: 'app_preparation_recipe_item_delete', methods: ['POST'])]
    public function deleteRecipeItem(Request $request, Preparation $preparation, int $itemId, EntityManagerInterface $em): Response
    {
        $item = $em->getRepository(RecipeItem::class)->find($itemId);
        if ($item && $item->getPreparation()?->getId() === $preparation->getId() && $this->isCsrfTokenValid('delete-ri'.$itemId, $request->getPayload()->getString('_token'))) {
            $preparation->getRecipeItems()->removeElement($item);
            $em->remove($item);
            $em->flush();
            $this->addFlash('success', 'Ligne supprimée.');
        }
        return $this->redirectToRoute('app_preparation_show', ['id' => $preparation->getId()]);
    }

    #[Route('/{id}', name: 'app_preparation_delete', methods: ['POST'])]
    public function delete(Request $request, Preparation $preparation, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete'.$preparation->getId(), $request->getPayload()->getString('_token'))) {
            $usedAsSub = $em->getRepository(RecipeItem::class)->count(['subPreparation' => $preparation]);
            if ($usedAsSub > 0) {
                $this->addFlash('error', 'Impossible de supprimer une préparation utilisée dans des recettes.');
            } else {
                $em->remove($preparation);
                $em->flush();
                $this->addFlash('success', 'Préparation supprimée.');
            }
        }
        return $this->redirectToRoute('app_preparation_index');
    }
}
