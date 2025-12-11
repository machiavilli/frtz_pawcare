<?php

namespace App\Controller\Admin;

use App\Entity\Order;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin/orders', name: 'app_admin_orders_')]
class OrderController extends AbstractController
{
    private $orderRepository;
    private $entityManager;

    public function __construct(OrderRepository $orderRepository, EntityManagerInterface $entityManager)
    {
        $this->orderRepository = $orderRepository;
        $this->entityManager = $entityManager;
    }

    #[Route('/', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        // Using findRecentOrders without limit to get all orders
        $orders = $this->orderRepository->findRecentOrders(1000); // Large number to effectively get all orders
        
        return $this->render('admin/order/index.html.twig', [
            'orders' => $orders,
        ]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(Order $order): Response
    {
        return $this->render('admin/order/show.html.twig', [
            'order' => $order,
            'order_statuses' => Order::getStatuses(),
        ]);
    }

    #[Route('/{id}/update-status', name: 'update_status', methods: ['POST'])]
    public function updateStatus(Request $request, Order $order): Response
    {
        $status = $request->request->get('status');
        $statuses = array_keys(Order::getStatuses());
        
        if (in_array($status, $statuses)) {
            $order->setStatus($status);
            $order->updateTimestamps();
            $this->entityManager->flush();
            
            $this->addFlash('success', 'Order status has been updated successfully.');
        } else {
            $this->addFlash('error', 'Invalid order status.');
        }

        return $this->redirectToRoute('app_admin_orders_show', ['id' => $order->getId()]);
    }
}
