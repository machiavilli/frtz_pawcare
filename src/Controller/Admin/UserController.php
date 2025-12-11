<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Form\UserEditType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

class UserController extends AbstractController
{
    private $userRepository;
    private $entityManager;

    public function __construct(UserRepository $userRepository, EntityManagerInterface $entityManager)
    {
        $this->userRepository = $userRepository;
        $this->entityManager = $entityManager;
    }

    /**
     * @Route("/admin/users", name="app_admin_users")
     */
    public function index(Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $search = trim($request->query->get('search', ''));
        $role = $request->query->get('role', '');
        
        $queryBuilder = $this->userRepository->createQueryBuilder('u')
            ->orderBy('u.createdAt', 'DESC');

        if (!empty($search)) {
            $search = trim($search);
            $searchTerm = strtolower($search);
            
            // Search for exact matches in username or email
            $queryBuilder->andWhere(
                $queryBuilder->expr()->orX(
                    $queryBuilder->expr()->eq('LOWER(u.username)', ':search'),
                    $queryBuilder->expr()->eq('LOWER(u.email)', ':search'),
                    $queryBuilder->expr()->like('LOWER(u.username)', ':searchLike'),
                    $queryBuilder->expr()->like('LOWER(u.email)', ':searchLike')
                )
            )
            ->setParameter('search', $searchTerm)
            ->setParameter('searchLike', '%' . $searchTerm . '%');
            
            // Only filter by role if explicitly selected in the role dropdown
            // Not based on search term to avoid confusion
        }

        if (!empty($role)) {
            $queryBuilder->andWhere('u.roles LIKE :role')
                ->setParameter('role', '%' . $role . '%');
        }

        $users = $queryBuilder->getQuery()->getResult();

        return $this->render('admin/users/index.html.twig', [
            'users' => $users,
            'search' => $search,
            'selectedRole' => $role,
        ]);
    }

    /**
     * @Route("/admin/users/{id}/edit", name="app_admin_users_edit", methods={"GET", "POST"})
     */
    public function edit(Request $request, User $user): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        // Prevent editing of the current user to avoid locking yourself out
        if ($this->getUser()->getId() === $user->getId()) {
            $this->addFlash('warning', 'You cannot edit your own account from here.');
            return $this->redirectToRoute('app_admin_users');
        }

        $form = $this->createForm(UserEditType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();
            $this->addFlash('success', 'User updated successfully.');
            return $this->redirectToRoute('app_admin_users');
        }

        return $this->render('admin/users/edit.html.twig', [
            'user' => $user,
            'form' => $form->createView(),
        ]);
    }

    /**
     * @Route("/admin/users/{id}/delete", name="app_admin_users_delete", methods={"POST"})
     */
    public function delete(Request $request, User $user): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        // Prevent deleting the current user
        if ($this->getUser()->getId() === $user->getId()) {
            $this->addFlash('error', 'You cannot delete your own account.');
            return $this->redirectToRoute('app_admin_users');
        }

        if ($this->isCsrfTokenValid('delete' . $user->getId(), $request->request->get('_token'))) {
            $this->entityManager->remove($user);
            $this->entityManager->flush();
            $this->addFlash('success', 'User deleted successfully.');
        } else {
            $this->addFlash('error', 'Invalid CSRF token.');
        }

        return $this->redirectToRoute('app_admin_users');
    }
}
