<?php

namespace App\Controller\Staff;

use App\Entity\Order;
use App\Repository\OrderRepository;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/staff/orders')]
#[IsGranted('ROLE_STAFF')]
class OrderController extends AbstractController
{
    #[Route('', name: 'app_staff_orders', methods: ['GET'])]
    public function index(Request $request, OrderRepository $orderRepository, PaginatorInterface $paginator): Response
    {
        $status = $request->query->get('status');
        
        // Create query builder with joins for related entities
        $queryBuilder = $orderRepository->createQueryBuilder('o')
            ->leftJoin('o.user', 'u')
            ->addSelect('u')
            ->leftJoin('o.items', 'i')
            ->addSelect('i')
            ->leftJoin('i.product', 'p')
            ->addSelect('p')
            ->orderBy('o.createdAt', 'DESC');

        // Filter by status if provided
        if ($status) {
            $queryBuilder->andWhere('o.status = :status')
                ->setParameter('status', $status);
        }

        // Get all orders without pagination for now
        $orders = $queryBuilder->getQuery()->getResult();

        return $this->render('staff/orders/index.html.twig', [
            'orders' => $orders,
            'currentStatus' => $status,
        ]);
    }

    #[Route('/{id}', name: 'app_staff_orders_show', methods: ['GET'])]
    public function show(Order $order): Response
    {
        // Ensure the order is fully loaded with its relationships
        $order = $this->getDoctrine()
            ->getRepository(Order::class)
            ->findWithRelations($order->getId());

        return $this->render('staff/orders/show.html.twig', [
            'order' => $order,
        ]);
    }

    #[Route('/{id}/update-status', name: 'app_staff_orders_update_status', methods: ['POST'])]
    public function updateStatus(Request $request, Order $order, OrderRepository $orderRepository): Response
    {
        $newStatus = $request->request->get('status');
        $validStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];

        if (!in_array($newStatus, $validStatuses)) {
            $this->addFlash('error', 'Invalid status provided.');
            return $this->redirectToRoute('app_staff_orders_show', ['id' => $order->getId()]);
        }

        // Update status and save
        $order->setStatus($newStatus);
        $orderRepository->save($order, true);

        $this->addFlash('success', sprintf('Order #%d status updated to %s.', $order->getId(), $newStatus));
        
        // Redirect back to the order details page
        return $this->redirectToRoute('app_staff_orders_show', ['id' => $order->getId()]);
    }
}
