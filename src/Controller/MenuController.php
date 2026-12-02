<?php

namespace App\Controller;

use App\Entity\Menu;
use App\Entity\MenuSection;
use App\Entity\MenuSectionOption;
use App\Form\MenuSectionOptionType;
use App\Form\MenuSectionType;
use App\Form\MenuType;
use App\Repository\MenuRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/menus')]
#[IsGranted('ROLE_GERANT')]
class MenuController extends AbstractController
{
    use PaginationTrait;

    #[Route('', name: 'app_menu_index', methods: ['GET'])]
    public function index(Request $request, MenuRepository $repository): Response
    {
        $pagination = $this->paginate(
            $repository->createQueryBuilder('m')->orderBy('m.name', 'ASC'),
            $request,
        );

        return $this->render('menu/index.html.twig', [
            'menus' => $pagination['items'],
            'page' => $pagination['page'],
            'pages' => $pagination['pages'],
        ]);
    }

    #[Route('/new', name: 'app_menu_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $menu = new Menu();
        $form = $this->createForm(MenuType::class, $menu);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($menu);
            $em->flush();
            $this->addFlash('success', 'Menu créé. Ajoutez ses sections et options.');
            return $this->redirectToRoute('app_menu_show', ['id' => $menu->getId()]);
        }
        return $this->render('menu/new.html.twig', ['form' => $form]);
    }

    #[Route('/{id}', name: 'app_menu_show', methods: ['GET', 'POST'])]
    public function show(Request $request, Menu $menu, EntityManagerInterface $em): Response
    {
        $section = new MenuSection();
        $section->setMenu($menu);
        $sectionForm = $this->createForm(MenuSectionType::class, $section);
        $sectionForm->handleRequest($request);
        if ($sectionForm->isSubmitted() && $sectionForm->isValid()) {
            $menu->getSections()->add($section);
            $em->persist($section);
            $em->flush();
            $this->addFlash('success', 'Section ajoutée.');
            return $this->redirectToRoute('app_menu_show', ['id' => $menu->getId()]);
        }

        $optionForms = [];
        foreach ($menu->getSections() as $s) {
            $opt = new MenuSectionOption();
            $opt->setMenuSection($s);
            $optionForms[$s->getId()] = $this->createForm(MenuSectionOptionType::class, $opt, [
                'action' => $this->generateUrl('app_menu_section_option_add', ['id' => $menu->getId(), 'sectionId' => $s->getId()]),
            ])->createView();
        }

        return $this->render('menu/show.html.twig', ['menu' => $menu, 'sectionForm' => $sectionForm, 'optionForms' => $optionForms]);
    }

    #[Route('/{id}/sections/{sectionId}/options', name: 'app_menu_section_option_add', methods: ['POST'])]
    public function addOption(Request $request, Menu $menu, int $sectionId, EntityManagerInterface $em): Response
    {
        $section = $em->getRepository(MenuSection::class)->find($sectionId);
        if (!$section || $section->getMenu()?->getId() !== $menu->getId()) {
            throw $this->createNotFoundException();
        }
        $opt = new MenuSectionOption();
        $opt->setMenuSection($section);
        $form = $this->createForm(MenuSectionOptionType::class, $opt);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            foreach ($section->getOptions() as $existing) {
                if ($existing->getDish()?->getId() === $opt->getDish()?->getId()) {
                    $this->addFlash('error', 'Ce plat est déjà proposé dans cette section.');
                    return $this->redirectToRoute('app_menu_show', ['id' => $menu->getId()]);
                }
            }
            $em->persist($opt);
            $em->flush();
            $this->addFlash('success', 'Option ajoutée.');
        } else {
            $this->addFlash('error', 'Option invalide.');
        }
        return $this->redirectToRoute('app_menu_show', ['id' => $menu->getId()]);
    }

    #[Route('/{id}/sections/{sectionId}', name: 'app_menu_section_delete', methods: ['POST'])]
    public function deleteSection(Request $request, Menu $menu, int $sectionId, EntityManagerInterface $em): Response
    {
        $section = $em->getRepository(MenuSection::class)->find($sectionId);
        if ($section && $section->getMenu()?->getId() === $menu->getId() && $this->isCsrfTokenValid('delete-sec'.$sectionId, $request->getPayload()->getString('_token'))) {
            $em->remove($section);
            $em->flush();
            $this->addFlash('success', 'Section supprimée.');
        }
        return $this->redirectToRoute('app_menu_show', ['id' => $menu->getId()]);
    }

    #[Route('/{id}/options/{optionId}', name: 'app_menu_option_delete', methods: ['POST'])]
    public function deleteOption(Request $request, Menu $menu, int $optionId, EntityManagerInterface $em): Response
    {
        $opt = $em->getRepository(MenuSectionOption::class)->find($optionId);
        if ($opt && $opt->getMenuSection()?->getMenu()?->getId() === $menu->getId() && $this->isCsrfTokenValid('delete-opt'.$optionId, $request->getPayload()->getString('_token'))) {
            $em->remove($opt);
            $em->flush();
            $this->addFlash('success', 'Option supprimée.');
        }
        return $this->redirectToRoute('app_menu_show', ['id' => $menu->getId()]);
    }

    #[Route('/{id}/edit', name: 'app_menu_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Menu $menu, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(MenuType::class, $menu);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Menu modifié.');
            return $this->redirectToRoute('app_menu_show', ['id' => $menu->getId()]);
        }
        return $this->render('menu/edit.html.twig', ['form' => $form, 'menu' => $menu]);
    }

    #[Route('/{id}', name: 'app_menu_delete', methods: ['POST'])]
    public function delete(Request $request, Menu $menu, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete'.$menu->getId(), $request->getPayload()->getString('_token'))) {
            $used = $em->getRepository(\App\Entity\OrderItem::class)->count(['menu' => $menu]);
            if ($used > 0) {
                $menu->setActive(false);
                $em->flush();
                $this->addFlash('warning', 'Menu désactivé car déjà commandé.');
            } else {
                $em->remove($menu);
                $em->flush();
                $this->addFlash('success', 'Menu supprimé.');
            }
        }
        return $this->redirectToRoute('app_menu_index');
    }
}
