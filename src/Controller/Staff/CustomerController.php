<?php

namespace App\Controller\Staff;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/staff/customers')]
#[IsGranted('ROLE_STAFF')]
class CustomerController extends AbstractController
{
    #[Route('', name: 'app_staff_customers')]
    public function index(UserRepository $userRepository): Response
    {
        // Get only users with ROLE_USER (customers)
        $customers = $userRepository->createQueryBuilder('u')
            ->where('u.roles LIKE :role')
            ->setParameter('role', '%ROLE_USER%')
            ->orderBy('u.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $this->render('staff/customers/index.html.twig', [
            'customers' => $customers,
        ]);
    }
}
