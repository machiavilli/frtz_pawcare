<?php

namespace App\Repository;

use App\Entity\Order;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Order>
 */
class OrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Order::class);
    }
    
    /**
     * Find an order by ID with all its relations
     */
    public function findWithRelations(int $id): ?Order
    {
        return $this->createQueryBuilder('o')
            ->leftJoin('o.user', 'u')
            ->addSelect('u')
            ->leftJoin('o.items', 'i')
            ->addSelect('i')
            ->leftJoin('i.product', 'p')
            ->addSelect('p')
            ->where('o.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findAllWithItemsAndUser(string $sortField = 'createdAt', string $sortDirection = 'DESC'): array
    {
        return $this->createQueryBuilder('o')
            ->leftJoin('o.items', 'i')
            ->addSelect('i')
            ->leftJoin('o.user', 'u')
            ->addSelect('u')
            ->orderBy('o.' . $sortField, $sortDirection)
            ->getQuery()
            ->getResult();
    }

    public function findByUserWithItems(User $user, string $sortField = 'createdAt', string $sortDirection = 'DESC'): array
    {
        return $this->createQueryBuilder('o')
            ->leftJoin('o.items', 'i')
            ->addSelect('i')
            ->where('o.user = :user')
            ->setParameter('user', $user)
            ->orderBy('o.' . $sortField, $sortDirection)
            ->getQuery()
            ->getResult();
    }

    public function findByStatus(string $status, string $sortField = 'createdAt', string $sortDirection = 'DESC'): array
    {
        return $this->createQueryBuilder('o')
            ->where('o.status = :status')
            ->setParameter('status', $status)
            ->orderBy('o.' . $sortField, $sortDirection)
            ->getQuery()
            ->getResult();
    }
    
    /**
     * Get total sales from all completed orders
     */
    public function getTotalSales(): float
    {
        $result = $this->createQueryBuilder('o')
            ->select('SUM(o.total) as totalSales')
            ->where('o.status = :status')
            ->setParameter('status', 'completed')
            ->getQuery()
            ->getSingleScalarResult();
            
        return (float) ($result ?? 0);
    }

    public function findRecentOrders(int $limit = 5): array
    {
        return $this->createQueryBuilder('o')
            ->leftJoin('o.items', 'i')
            ->addSelect('i')
            ->leftJoin('o.user', 'u')
            ->addSelect('u')
            ->orderBy('o.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function getOrderStats(\DateTimeInterface $startDate, \DateTimeInterface $endDate): array
    {
        $result = $this->createQueryBuilder('o')
            ->select([
                'COUNT(o.id) as total_orders',
                'SUM(o.total) as total_revenue',
                'AVG(o.total) as average_order_value',
                'o.status',
            ])
            ->where('o.createdAt BETWEEN :start AND :end')
            ->setParameter('start', $startDate->format('Y-m-d 00:00:00'))
            ->setParameter('end', $endDate->format('Y-m-d 23:59:59'))
            ->groupBy('o.status')
            ->getQuery()
            ->getResult();

        // Format the result
        $stats = [
            'total_orders' => 0,
            'total_revenue' => 0,
            'average_order_value' => 0,
            'statuses' => [],
        ];

        foreach ($result as $row) {
            $stats['total_orders'] += $row['total_orders'];
            $stats['total_revenue'] += $row['total_revenue'];
            $stats['statuses'][$row['status']] = $row['total_orders'];
        }

        if ($stats['total_orders'] > 0) {
            $stats['average_order_value'] = $stats['total_revenue'] / $stats['total_orders'];
        }

        return $stats;
    }
}
