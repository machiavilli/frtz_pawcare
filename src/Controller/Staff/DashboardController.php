<?php

namespace App\Controller\Staff;

use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/staff')]
#[IsGranted('ROLE_STAFF')]
class DashboardController extends AbstractController
{
    #[Route('', name: 'app_staff_dashboard')]
    public function index(
        OrderRepository $orderRepository,
        ProductRepository $productRepository,
        UserRepository $userRepository
    ): Response {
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
        
        // Get recent orders (last 5) - using the same method as admin panel
        $recentOrders = $orderRepository->findRecentOrders(5);
        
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

        return $this->render('staff/dashboard/index.html.twig', [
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
     */
    private function getRecentActivities(array $recentOrders, array $recentProducts): array
    {
        $activities = [];
        
        // Debug: Log the input data
        error_log('Recent Orders Count: ' . count($recentOrders));
        error_log('Recent Products Count: ' . count($recentProducts));
        
        // Add order activities
        foreach ($recentOrders as $order) {
            $activity = [
                'type' => 'order',
                'entity' => $order,
                'date' => $order->getCreatedAt() ?? new \DateTime(),
                'message' => sprintf('New order #%d from %s', $order->getId(), $order->getUser() ? $order->getUser()->getEmail() : 'Guest'),
                'icon' => 'shopping-cart',
                'color' => 'bg-blue-100 text-blue-600'
            ];
            $activities[] = $activity;
            error_log('Order Activity: ' . $activity['message']);
        }
        
        // Add product update activities
        foreach ($recentProducts as $product) {
            $activity = [
                'type' => 'product',
                'entity' => $product,
                'date' => $product->getUpdatedAt() ?? $product->getCreatedAt() ?? new \DateTime(),
                'message' => sprintf('Product updated: %s', $product->getName()),
                'icon' => 'box',
                'color' => 'bg-green-100 text-green-600'
            ];
            $activities[] = $activity;
            error_log('Product Activity: ' . $activity['message']);
        }
        
        // If no activities, return an empty array
        if (empty($activities)) {
            error_log('No activities found');
            return [];
        }
        
        // Sort activities by date (newest first)
        usort($activities, function($a, $b) {
            return $b['date'] <=> $a['date'];
        });
        
        // Get only the 5 most recent activities
        $recentActivities = array_slice($activities, 0, 5);
        
        // Log the final activities being returned
        error_log('Returning ' . count($recentActivities) . ' activities');
        foreach ($recentActivities as $activity) {
            error_log('Activity: ' . $activity['message']);
        }
        
        return $recentActivities;
    }
}
