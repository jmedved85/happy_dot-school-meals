<?php

namespace App\Controller;

use App\Entity\LunchAttendance;
use App\Entity\SchoolClass;
use App\Entity\SnackAttendance;
use App\Repository\LunchAttendanceRepository;
use App\Repository\SnackAttendanceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class ReportController extends AbstractController
{
    #[Route('/report', name: 'app_report')]
    public function list(EntityManagerInterface $entityManager, Request $request): Response
    {
        /** @var SnackAttendanceRepository $snackAttendanceRepository */
        $snackAttendanceRepository = $entityManager->getRepository(SnackAttendance::class);
        /** @var LunchAttendanceRepository $lunchAttendanceRepository */
        $lunchAttendanceRepository = $entityManager->getRepository(LunchAttendance::class);

        $filters = [
            'date' => $request->query->get('date'),
            'month' => $request->query->get('month'),
        ];

        if (!empty($filters['date'])) {
            $date = \DateTime::createFromFormat('d. m. Y.', $filters['date']);

            if ($date) {
                $filters['date'] = $date->format('Y-m-d');
            }
        }

        $snackAttendances = $snackAttendanceRepository->getDailySnackAttendance($filters);
        $lunchAttendances = $lunchAttendanceRepository->getDailyLunchAttendance($filters);

        $snackCountByDate = $snackAttendanceRepository->countByDate();
        $lunchCountByDate = $lunchAttendanceRepository->countByDate();

        $schoolClasses = $entityManager->getRepository(SchoolClass::class)->findBy([], ['name' => 'ASC']);

        $monthlyLunchAttendances = [];

        if (!empty($filters['month'])) {
            $monthlyLunchAttendances = $lunchAttendanceRepository->getMonthlyLunchAttendance($filters);
        }

        return $this->render('report/index.html.twig', [
            'snackAttendances' => $snackAttendances,
            'lunchAttendances' => $lunchAttendances,
            'snackCountByDate' => $snackCountByDate,
            'lunchCountByDate' => $lunchCountByDate,
            'filters' => $filters,
            'schoolClasses' => $schoolClasses,
            'monthlyLunchAttendances' => $monthlyLunchAttendances['items'] ?? null,
            'totalMonthlyAttendance' => $monthlyLunchAttendances['totalMonthlyAttendance'] ?? null,
        ]);
    }

    #[Route('/report/pdf', name: 'report_pdf')]
    public function generatePdf(
        EntityManagerInterface $entityManager,
        Request $request,
        TranslatorInterface $translator,
    ): Response {
        /** @var SnackAttendanceRepository $snackAttendanceRepository */
        $snackAttendanceRepository = $entityManager->getRepository(SnackAttendance::class);
        /** @var LunchAttendanceRepository $lunchAttendanceRepository */
        $lunchAttendanceRepository = $entityManager->getRepository(LunchAttendance::class);

        $filename = $translator->trans('report_pdf');

        $filters = [
            'date' => $request->query->get('date'),
            'month' => $request->query->get('month'),
        ];

        if (empty($filters['date']) && empty($filters['month'])) {
            return $this->redirectToRoute('app_report');
        }

        if (!empty($filters['date'])) {
            $date = \DateTime::createFromFormat('d. m. Y.', $filters['date']);

            if ($date) {
                $filters['date'] = $date->format('Y-m-d');
            }

            $filename = $filename . '_' . $date->format('d-m-Y') . '.pdf';
        }

        if (!empty($filters['month'])) {
            $dateFromFormat = \DateTime::createFromFormat('Y-m', $filters['month']);
            $monthNumber = (int) $dateFromFormat->format('n');
            $year = $dateFromFormat->format('Y');

            $monthName = $translator->trans('month.' . $monthNumber);
            $monthNameEngChar = $translator->trans('month_report_pdf.' . $monthNumber);
            $monthNameWithYear = $monthName . ', ' . $year . '.';

            $filename = $filename . '_' . $monthNameEngChar . '-' . $year . '.pdf';
        }

        $snackAttendances = $snackAttendanceRepository->getDailySnackAttendance($filters);
        $lunchAttendances = $lunchAttendanceRepository->getDailyLunchAttendance($filters);

        $snackCountByDate = $snackAttendanceRepository->countByDate();
        $lunchCountByDate = $lunchAttendanceRepository->countByDate();

        $monthlyLunchAttendances = [];

        if (!empty($filters['month'])) {
            $monthlyLunchAttendances = $lunchAttendanceRepository->getMonthlyLunchAttendance($filters);
        }

        $html = $this->renderView('report/pdf.html.twig', [
            'snackAttendances' => $snackAttendances['items'] ?? [],
            'lunchAttendances' => $lunchAttendances['items'] ?? [],
            'snackCountByDate' => $snackCountByDate,
            'lunchCountByDate' => $lunchCountByDate,
            'date' => $date ?? null,
            'month' => $monthNameWithYear ?? null,
            'monthlyLunchAttendances' => $monthlyLunchAttendances['items'] ?? null,
            'totalMonthlyAttendance' => $monthlyLunchAttendances['totalMonthlyAttendance'] ?? null,
            'filters' => $filters,
        ]);

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isHtml5ParserEnabled', true);

        $domPdf = new Dompdf();
        $domPdf->loadHtml($html);
        $domPdf->setPaper('A4', 'portrait');
        $domPdf->render();
        $pdfContent = $domPdf->output();

        return new Response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
