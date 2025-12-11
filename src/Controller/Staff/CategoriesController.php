<?php

namespace App\Controller\Staff;

use App\Entity\Category;
use App\Form\CategoryType;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/staff/categories')]
#[IsGranted('ROLE_STAFF')]
class CategoriesController extends AbstractController
{
    public function __construct(
        private CategoryRepository $categoryRepository,
        private EntityManagerInterface $entityManager,
        private SluggerInterface $slugger
    ) {}

    #[Route('', name: 'app_staff_categories')]
    public function index(): Response
    {
        $categories = $this->categoryRepository->findAll();
        
        return $this->render('staff/categories/index.html.twig', [
            'categories' => $categories,
            'current_user' => $this->getUser()
        ]);
    }

    #[Route('/new', name: 'app_staff_categories_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $category = new Category();
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $category->setOwner($this->getUser());
            $category->setSlug($this->slugger->slug($category->getName())->lower());
            
            $this->entityManager->persist($category);
            $this->entityManager->flush();

            $this->addFlash('success', 'Category created successfully.');
            return $this->redirectToRoute('app_staff_categories');
        }

        return $this->render('staff/categories/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_staff_categories_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Category $category): Response
    {
        // Check if the current user is the owner
        if ($category->getOwner() && $category->getOwner() !== $this->getUser()) {
            $this->addFlash('error', 'You can only edit categories you created.');
            return $this->redirectToRoute('app_staff_categories');
        }

        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $category->setSlug($this->slugger->slug($category->getName())->lower());
            $this->entityManager->flush();

            $this->addFlash('success', 'Category updated successfully.');
            return $this->redirectToRoute('app_staff_categories');
        }

        return $this->render('staff/categories/edit.html.twig', [
            'category' => $category,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'app_staff_categories_delete', methods: ['POST'])]
    public function delete(Request $request, Category $category): Response
    {
        // Check if the current user is the owner
        if (!$category->getOwner()) {
            $this->addFlash('error', 'Cannot delete categories created by the admin.');
            return $this->redirectToRoute('app_staff_categories');
        }
        
        if ($category->getOwner() !== $this->getUser()) {
            $this->addFlash('error', 'You can only delete categories you created.');
            return $this->redirectToRoute('app_staff_categories');
        }

        if ($this->isCsrfTokenValid('delete'.$category->getId(), $request->request->get('_token'))) {
            $this->entityManager->remove($category);
            $this->entityManager->flush();
            $this->addFlash('success', 'Category deleted successfully.');
        }

        return $this->redirectToRoute('app_staff_categories');
    }
}
