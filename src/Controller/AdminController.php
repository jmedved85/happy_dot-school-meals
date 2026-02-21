<?php

namespace App\Controller;

use App\Entity\SchoolClass;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AdminController extends AbstractController
{
    #[Route('/admin', name: 'app_admin')]
    public function index(EntityManagerInterface $entityManager): Response
    {
        $schoolClasses = $entityManager->getRepository(SchoolClass::class)->findBy([
            'deletedAt' => null,
        ], ['name' => 'ASC']);

        return $this->render('admin/index.html.twig', [
            'schoolClasses' => $schoolClasses,
        ]);
    }
}
