<?php

namespace App\Controller;

use App\Repository\ProductRepository;
use App\Repository\CategoryRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ShopController extends AbstractController
{
    #[Route('/shop', name: 'app_shop')]
    public function index(ProductRepository $productRepository, CategoryRepository $categoryRepository): Response
    {
        // Fetch all active products
        $products = $productRepository->findBy(['isActive' => true], ['createdAt' => 'DESC']);
        
        // Fetch all categories
        $categories = $categoryRepository->findAll();

        return $this->render('shop/index.html.twig', [
            'products' => $products,
            'categories' => $categories,
        ]);
    }

    #[Route('/shop/category/{slug}', name: 'app_shop_category')]
    public function category(string $slug, CategoryRepository $categoryRepository, ProductRepository $productRepository): Response
    {
        $category = $categoryRepository->findOneBy(['slug' => $slug]);
        
        if (!$category) {
            throw $this->createNotFoundException('Category not found');
        }
        
        // Fetch active products in this category
        $products = $productRepository->findBy([
            'category' => $category,
            'isActive' => true
        ], ['createdAt' => 'DESC']);

        return $this->render('shop/category.html.twig', [
            'category' => $category,
            'products' => $products,
        ]);
    }
}
