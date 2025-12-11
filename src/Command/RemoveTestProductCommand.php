<?php

namespace App\Command;

use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:remove-test-product',
    description: 'Remove the test product from the database'
)]
class RemoveTestProductCommand extends Command
{
    private ProductRepository $productRepository;
    private EntityManagerInterface $entityManager;

    public function __construct(ProductRepository $productRepository, EntityManagerInterface $entityManager)
    {
        parent::__construct();
        $this->productRepository = $productRepository;
        $this->entityManager = $entityManager;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        $testProduct = $this->productRepository->findOneBy(['name' => 'TEST']);
        
        if (!$testProduct) {
            $io->success('No test product found in the database.');
            return Command::SUCCESS;
        }
        
        $this->entityManager->remove($testProduct);
        $this->entityManager->flush();
        
        $io->success('Test product has been removed from the database.');
        return Command::SUCCESS;
    }
}
