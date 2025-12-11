<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Form\StaffType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class StaffController extends AbstractController
{
    #[Route('/admin/staff', name: 'app_admin_staff_index')]
    public function index(EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $staffMembers = $entityManager->getRepository(User::class)->findByRoles(['ROLE_STAFF']);
        
        return $this->render('admin/staff/index.html.twig', [
            'staffMembers' => $staffMembers,
        ]);
    }

    #[Route('/admin/staff/new', name: 'app_admin_staff_new')]
    public function new(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $staff = new User();
        $form = $this->createForm(StaffType::class, $staff);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Encode the plain password
            $staff->setPassword(
                $passwordHasher->hashPassword(
                    $staff,
                    $form->get('plainPassword')->getData()
                )
            );
            
            // Set the role to ROLE_STAFF
            $staff->setRoles(['ROLE_STAFF']);
            $staff->setCreatedAt(new \DateTimeImmutable());
            
            $entityManager->persist($staff);
            $entityManager->flush();

            $this->addFlash('success', 'Staff member created successfully.');
            return $this->redirectToRoute('app_admin_staff_index');
        }

        return $this->render('admin/staff/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/admin/staff/{id}/delete', name: 'app_admin_staff_delete', methods: ['POST'])]
    public function delete(Request $request, User $staff, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        // Prevent deleting yourself
        if ($this->getUser()->getId() === $staff->getId()) {
            $this->addFlash('error', 'You cannot delete your own account.');
            return $this->redirectToRoute('app_admin_staff_index');
        }
        
        if ($this->isCsrfTokenValid('delete'.$staff->getId(), $request->request->get('_token'))) {
            $entityManager->remove($staff);
            $entityManager->flush();
            $this->addFlash('success', 'Staff member deleted successfully.');
        }

        return $this->redirectToRoute('app_admin_staff_index');
    }
}
