<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class UserController extends AbstractController
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    #[Route('/admin/user', name: 'app_user_list')]
    public function show(EntityManagerInterface $entityManager): Response
    {
        $users = $entityManager->getRepository(User::class)->findBy([
            'deletedAt' => null,
        ], ['userName' => 'ASC']);

        return $this->render('user/list.html.twig', [
            'users' => $users,
        ]);
    }

    #[Route('/admin/user/toggle-active/{id}', name: 'app_user_toggle_active', methods: ['POST'])]
    public function toggleActive(
        int $id,
        Request $request,
        EntityManagerInterface $entityManager,
        TranslatorInterface $translator,
    ): Response {
        $user = $entityManager->getRepository(User::class)->find($id);

        if (!$user) {
            throw $this->createNotFoundException('The user does not exist');
        }

        /** @var User $loggedInUser */
        $loggedInUser = $this->getUser();

        if ($user->getId() === $loggedInUser->getId()) {
            $this->addFlash('danger', $translator->trans('flash_cannot_deactivate_yourself'));
        } else {
            try {
                $user->setActive('on' === $request->request->get('active'));
                $user->setUpdatedAt(new \DateTimeImmutable('now', new \DateTimeZone('Europe/Zagreb')));

                $entityManager->persist($user);
                $entityManager->flush();

                $this->addFlash('success', $translator->trans('flash_user_status_updated'));
            } catch (\Exception $e) {
                $this->logger->error('Error editing user: ' . $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_user_list', ['id' => $user->getId()]);
    }

    #[Route('/admin/user/delete/{id}', name: 'app_user_delete')]
    public function deleteUserAction(
        int $id,
        EntityManagerInterface $entityManager,
        TranslatorInterface $translator,
    ): Response {
        $user = $entityManager->getRepository(User::class)->find($id);

        try {
            $user->setActive(false);
            $user->setDeletedAt(new \DateTimeImmutable('now', new \DateTimeZone('Europe/Zagreb')));

            $entityManager->persist($user);

            $entityManager->flush();

            $this->addFlash('success', $translator->trans('user_deleted'));
        } catch (\Exception $e) {
            $this->logger->error('Error deleting user: ' . $e->getMessage());
        }

        return $this->redirectToRoute('app_user_list');
    }
}
