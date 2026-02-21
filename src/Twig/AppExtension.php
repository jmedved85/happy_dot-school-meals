<?php

namespace App\Twig;

use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class AppExtension extends AbstractExtension
{
    public function __construct(private TranslatorInterface $translator)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('getLast12Months', [$this, 'getLast12Months']),
        ];
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function getLast12Months(): array
    {
        $months = [];
        $currentDate = new \DateTime();

        for ($i = 1; $i <= 12; ++$i) {
            $monthNumber = (int) $currentDate->format('n');
            $year = $currentDate->format('Y');
            $monthName = $this->translator->trans('month.' . $monthNumber);

            $months[] = [
                'value' => $currentDate->format('Y-m'),
                'label' => $monthName . ', ' . $year . '.',
            ];

            $currentDate->modify('-1 month');
        }

        return $months;
    }
}
