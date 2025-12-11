<?php

namespace App\Controller\Staff;

use App\Entity\Product;
use App\Form\ProductType;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/staff/products')]
#[IsGranted('ROLE_STAFF')]
class ProductsController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ProductRepository $productRepository
    ) {}

    #[Route('', name: 'app_staff_products')]
    public function index(): Response
    {
        // Staff can see all products but can only modify their own
        $products = $this->productRepository->findBy(
            [],
            ['createdAt' => 'DESC']
        );

        return $this->render('staff/products/index.html.twig', [
            'products' => $products,
            'current_user' => $this->getUser()
        ]);
    }

    #[Route('/new', name: 'app_staff_products_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $product = new Product();
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $product->setOwner($this->getUser());
            
            $this->entityManager->persist($product);
            $this->entityManager->flush();

            $this->addFlash('success', 'Product created successfully.');
            return $this->redirectToRoute('app_staff_products');
        }

        return $this->render('staff/products/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_staff_products_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Product $product): Response
    {
        // Check if the product has no owner (admin-created)
        if (!$product->getOwner()) {
            $this->addFlash('error', 'Cannot edit products created by the admin.');
            return $this->redirectToRoute('app_staff_products');
        }
        
        // Check if the current user is the owner of the product
        if ($product->getOwner() !== $this->getUser()) {
            $this->addFlash('error', 'You can only edit products you created.');
            return $this->redirectToRoute('app_staff_products');
        }

        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();
            $this->addFlash('success', 'Product updated successfully.');
            return $this->redirectToRoute('app_staff_products');
        }

        return $this->render('staff/products/edit.html.twig', [
            'product' => $product,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'app_staff_products_delete', methods: ['POST'])]
    public function delete(Request $request, Product $product): Response
    {
        // Check if the product has no owner (admin-created)
        if (!$product->getOwner()) {
            $this->addFlash('error', 'Cannot delete products created by the admin.');
            return $this->redirectToRoute('app_staff_products');
        }
        
        // Check if the current user is the owner of the product
        if ($product->getOwner() !== $this->getUser()) {
            $this->addFlash('error', 'You can only delete products you created.');
            return $this->redirectToRoute('app_staff_products');
        }

        if ($this->isCsrfTokenValid('delete'.$product->getId(), $request->request->get('_token'))) {
            $this->entityManager->remove($product);
            $this->entityManager->flush();
            $this->addFlash('success', 'Product deleted successfully.');
        }

        return $this->redirectToRoute('app_staff_products');
    }
}
