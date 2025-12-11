<?php

namespace App\Controller\Admin;

use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Repository\UserRepository;
use App\Entity\Order;
use App\Entity\Product;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class AdminController extends AbstractController
{
    #[Route('/admin/customers', name: 'app_admin_customers')]
    public function customers(UserRepository $userRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        // Get all users with ROLE_USER
        $customers = $userRepository->createQueryBuilder('u')
            ->where('u.roles LIKE :role')
            ->setParameter('role', '%ROLE_USER%')
            ->orderBy('u.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $this->render('admin/customers/index.html.twig', [
            'customers' => $customers,
        ]);
    }

    #[Route('/admin/users', name: 'app_admin_users')]
    public function users(UserRepository $userRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        // Get all users
        $users = $userRepository->findBy([], ['createdAt' => 'DESC']);

        return $this->render('admin/users/index.html.twig', [
            'users' => $users,
        ]);
    }

    #[Route('/admin/dashboard', name: 'app_admin_dashboard')]
    public function dashboard(
        OrderRepository $orderRepository,
        ProductRepository $productRepository,
        UserRepository $userRepository
    ): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        // Get total sales (sum of all completed orders)
        $totalSales = $orderRepository->getTotalSales();
        
        // Get total number of orders
        $totalOrders = $orderRepository->count([]);
        
        // Get total number of products
        $totalProducts = $productRepository->count([]);
        
        // Get total number of customers (only users with ROLE_USER)
        $totalCustomers = $userRepository->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.roles LIKE :role')
            ->setParameter('role', '%ROLE_USER%')
            ->getQuery()
            ->getSingleScalarResult();
        
        // Get recent orders (last 5)
        $recentOrders = $orderRepository->findBy(
            [],
            ['createdAt' => 'DESC'],
            5
        );
        
        // Debug: Log the recent orders
        dump($recentOrders);
        
        // Get top selling products (by quantity sold)
        $topProducts = $productRepository->findTopSellingProducts(5);
        
        // Get recent activities (combine recent orders and product updates)
        $recentActivities = $this->getRecentActivities($recentOrders, $productRepository->findRecentlyUpdated(3));
        
        // Get quick stats
        $quickStats = [
            'pending_orders' => $orderRepository->count(['status' => 'pending']),
            'low_stock_products' => $productRepository->count(['stock' => 5], 'lt'),
            'out_of_stock_products' => $productRepository->count(['stock' => 1], 'lt'),
            'new_customers' => $userRepository->countNewCustomersThisMonth()
        ];
        
        return $this->render('admin/dashboard.html.twig', [
            'total_sales' => $totalSales,
            'total_orders' => $totalOrders,
            'total_products' => $totalProducts,
            'total_customers' => $totalCustomers,
            'recent_orders' => $recentOrders,
            'top_products' => $topProducts,
            'recent_activities' => $recentActivities,
            'quick_stats' => $quickStats
        ]);
    }
    
    /**
     * Combine recent orders and product updates into a single activity stream
     *
     * @param array $recentOrders Array of recent Order entities
     * @param array $recentProducts Array of recently updated Product entities
     * @return array Combined and sorted array of activities
     */
    private function getRecentActivities(array $recentOrders, array $recentProducts): array
    {
        $activities = [];
        
        // Add order activities
        foreach ($recentOrders as $order) {
            $activities[] = [
                'type' => 'order',
                'entity' => $order,
                'date' => $order->getCreatedAt() ?? new \DateTime(),
                'message' => sprintf('New order #%d from %s', $order->getId(), $order->getUser() ? $order->getUser()->getEmail() : 'Guest'),
                'icon' => 'shopping-cart',
                'color' => 'bg-blue-100 text-blue-600'
            ];
        }
        
        // Add product update activities
        foreach ($recentProducts as $product) {
            $activities[] = [
                'type' => 'product',
                'entity' => $product,
                'date' => $product->getUpdatedAt() ?? $product->getCreatedAt() ?? new \DateTime(),
                'message' => sprintf('Product updated: %s', $product->getName()),
                'icon' => 'box',
                'color' => 'bg-green-100 text-green-600'
            ];
        }
        
        // Sort activities by date (newest first)
        usort($activities, function($a, $b) {
            return $b['date'] <=> $a['date'];
        });
        
        // Return only the 5 most recent activities
        return array_slice($activities, 0, 5);
    }
}
