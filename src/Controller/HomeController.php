<?php

namespace App\Controller;

use App\Entity\SchoolClass;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(EntityManagerInterface $entityManager): Response
    {
        $schoolClasses = $entityManager->getRepository(SchoolClass::class)->findBy([
            'deletedAt' => null,
        ], ['name' => 'ASC']);

        return $this->render('home/index.html.twig', [
            'schoolClasses' => $schoolClasses,
        ]);
    }
}
