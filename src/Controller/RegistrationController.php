<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class RegistrationController extends AbstractController
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    #[Route('/admin/register/', name: 'app_register')]
    public function register(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        TranslatorInterface $translator,
    ): Response {
        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                /** @var string $plainPassword */
                $plainPassword = $form->get('plainPassword')->getData();
                $now = new \DateTimeImmutable('now', new \DateTimeZone('Europe/Zagreb'));

                $user->setPassword($passwordHasher->hashPassword($user, $plainPassword)); // encode the plain password
                $user->setActive(true);
                $user->setCreatedAt($now);
                $user->setUpdatedAt($now);

                $entityManager->persist($user);
                $entityManager->flush();

                // do anything else you need here, like send an email

                $this->addFlash('success', $translator->trans('flash_registration_successful'));

                return $this->redirectToRoute('app_user_list');
            } catch (\Exception $e) {
                $this->addFlash('error', $translator->trans('user_create_error'));

                $this->logger->error('Error creating student: ' . $e->getMessage(), [
                    'user_id' => $user->getId(),
                    'exception' => $e,
                ]);
            }
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
            'isEdit' => false,
        ]);
    }

    #[Route('/admin/user/edit/{id}', name: 'app_user_edit')]
    public function edit(
        int $id,
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        TranslatorInterface $translator,
    ): Response {
        $user = $entityManager->getRepository(User::class)->find($id);

        if (!$user) {
            throw $this->createNotFoundException('The user does not exist');
        }

        $form = $this->createForm(RegistrationFormType::class, $user, ['is_edit' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                if ($form->get('plainPassword')->getData()) {
                    $user->setPassword(
                        $passwordHasher->hashPassword(
                            $user,
                            $form->get('plainPassword')->getData()
                        )
                    );
                }

                $user->setUpdatedAt(new \DateTimeImmutable('now', new \DateTimeZone('Europe/Zagreb')));

                $entityManager->persist($user);
                $entityManager->flush();

                $this->addFlash('success', $translator->trans('flash_user_updated'));

                return $this->redirectToRoute('app_user_list');
            } catch (\Exception $e) {
                $this->addFlash('error', $translator->trans('user_edit_error'));

                $this->logger->error('Error editing user: ' . $e->getMessage());
            }
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
            'isEdit' => true,
        ]);
    }
}
