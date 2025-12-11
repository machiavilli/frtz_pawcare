<?php

namespace App\Controller\Staff;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/staff/orders')]
#[IsGranted('ROLE_STAFF')]
class OrdersController extends AbstractController
{
    #[Route('', name: 'app_staff_orders')]
    public function index(): Response
    {
        return $this->render('staff/orders/index.html.twig', [
            'controller_name' => 'Orders',
        ]);
    }
}
