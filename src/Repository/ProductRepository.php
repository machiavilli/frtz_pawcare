<?php

namespace App\Repository;

use App\Entity\Product;
use App\Entity\OrderItem;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Product>
 */
class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    public function save(Product $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Product $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @return Product[] Returns an array of Product objects that are featured
     */
    public function findFeatured(): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.isFeatured = :val')
            ->setParameter('val', true)
            ->orderBy('p.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * @return Product[] Returns an array of Product objects by category
     */
    public function findByCategory($categoryId): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.category = :val')
            ->setParameter('val', $categoryId)
            ->orderBy('p.id', 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * Find top selling products by quantity sold
     *
     * @param int $limit Number of products to return
     * @return array Array of products with their total sold quantity
     */
    public function findTopSellingProducts(int $limit = 5): array
    {
        // First, get the product IDs and their total quantities sold
        $productTotals = $this->getEntityManager()->createQueryBuilder()
            ->select('IDENTITY(oi.product) as productId, SUM(oi.quantity) as totalSold')
            ->from(OrderItem::class, 'oi')
            ->groupBy('oi.product')
            ->orderBy('totalSold', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        if (empty($productTotals)) {
            return [];
        }

        // Extract the product IDs
        $productIds = array_map(function($item) {
            return $item['productId'];
        }, $productTotals);

        // Get the actual product entities
        $products = $this->createQueryBuilder('p')
            ->where('p.id IN (:ids)')
            ->setParameter('ids', $productIds)
            ->getQuery()
            ->getResult();

        // Map the total sold to each product
        $productMap = [];
        foreach ($productTotals as $item) {
            $productMap[$item['productId']] = (int) $item['totalSold'];
        }

        // Add quantitySold property to each product
        foreach ($products as $product) {
            if (isset($productMap[$product->getId()])) {
                $product->quantitySold = $productMap[$product->getId()];
            } else {
                $product->quantitySold = 0;
            }
        }

        // Sort products by quantity sold (descending)
        usort($products, function($a, $b) {
            return $b->quantitySold <=> $a->quantitySold;
        });

        return $products;
    }

    /**
     * Find recently updated products
     *
     * @param int $limit Number of products to return
     * @return Product[]
     */
    public function findRecentlyUpdated(int $limit = 3): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.updatedAt IS NOT NULL')
            ->andWhere('p.updatedAt != p.createdAt') // Only return products that have been updated after creation
            ->orderBy('p.updatedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Count products with stock based on criteria
     *
     * @param array $criteria Array of criteria to filter by
     * @param string $comparison The comparison operator for stock (default: 'lt' for less than)
     * @return int Number of products matching the criteria
     */
    public function count(array $criteria = [], string $comparison = 'lt'): int
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->select('COUNT(p.id)');

        // Handle stock comparison safely
        if (isset($criteria['stock'])) {
            $operator = $comparison === 'lt' ? '<' : ($comparison === 'gt' ? '>' : ($comparison === 'lte' ? '<=' : ($comparison === 'gte' ? '>=' : '=')));
            $queryBuilder->andWhere('p.stock ' . $operator . ' :stock')
                ->setParameter('stock', $criteria['stock']);
        }

        // Handle other criteria
        foreach ($criteria as $field => $value) {
            if ($field === 'stock') continue; // Already handled above
            $queryBuilder->andWhere("p.{$field} = :{$field}")
                ->setParameter($field, $value);
        }

        return (int) $queryBuilder->getQuery()->getSingleScalarResult();
    }
}
