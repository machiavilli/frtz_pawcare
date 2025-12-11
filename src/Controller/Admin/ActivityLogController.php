<?php

namespace App\Controller\Admin;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ActivityLogController extends AbstractController
{
    #[Route('/admin/activity-logs', name: 'app_admin_activity_logs')]
    public function index(EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        // Get all users with their last login time
        $users = $entityManager->getRepository(User::class)->findAll();
        
        // Sort users by last login time (most recent first)
        usort($users, function($a, $b) {
            $aTime = $a->getLastLogin() ? $a->getLastLogin()->getTimestamp() : 0;
            $bTime = $b->getLastLogin() ? $b->getLastLogin()->getTimestamp() : 0;
            return $bTime <=> $aTime;
        });

        return $this->render('admin/activity_logs/index.html.twig', [
            'users' => $users,
        ]);
    }
}
