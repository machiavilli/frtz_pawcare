<?php

namespace App\Controller\Staff;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/staff/test')]
#[IsGranted('ROLE_STAFF')]
class TestController extends AbstractController
{
    #[Route('', name: 'app_staff_test')]
    public function index(): Response
    {
        return new Response(
            '<html><body>Staff Test Page - If you see this, routing is working!</body></html>'
        );
    }
}
