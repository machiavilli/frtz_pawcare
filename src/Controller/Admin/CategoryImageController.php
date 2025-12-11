<?php

namespace App\Controller\Admin;

use App\Entity\Category;
use App\Form\CategoryImageType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/category')]
class CategoryImageController extends AbstractController
{
    #[Route('/{id}/edit-image', name: 'admin_category_edit_image', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function editImage(Request $request, Category $category, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(CategoryImageType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Category image updated successfully.');
            return $this->redirectToRoute('admin_category_index');
        }

        return $this->render('admin/category/edit_image.html.twig', [
            'category' => $category,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/delete-image', name: 'admin_category_delete_image', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function deleteImage(Request $request, Category $category, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete-image-'.$category->getId(), $request->request->get('_token'))) {
            $category->setImage(null);
            $entityManager->flush();
            $this->addFlash('success', 'Category image removed successfully.');
        }

        return $this->redirectToRoute('admin_category_edit_image', ['id' => $category->getId()]);
    }
}
