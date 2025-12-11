<?php

namespace App\Command;

use App\Repository\ProductRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:list-products',
    description: 'List all products in the database'
)]
class ListProductsCommand extends Command
{
    private ProductRepository $productRepository;

    public function __construct(ProductRepository $productRepository)
    {
        parent::__construct();
        $this->productRepository = $productRepository;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        $products = $this->productRepository->findAll();
        
        if (empty($products)) {
            $io->success('No products found in the database.');
            return Command::SUCCESS;
        }
        
        $io->title('List of Products');
        
        $rows = [];
        foreach ($products as $product) {
            $rows[] = [
                $product->getId(),
                $product->getName(),
                $product->getPrice(),
                $product->getStock(),
                $product->isActive() ? 'Yes' : 'No',
                $product->getCreatedAt()->format('Y-m-d H:i:s'),
                $product->getUpdatedAt() ? $product->getUpdatedAt()->format('Y-m-d H:i:s') : 'Never',
            ];
        }
        
        $io->table(
            ['ID', 'Name', 'Price', 'Stock', 'Active', 'Created At', 'Updated At'],
            $rows
        );
        
        return Command::SUCCESS;
    }
}
