<?php

declare(strict_types=1);

namespace App\Presentation\Admin\Dashboard;

use App\Model\AdminFacade;
use App\Presentation\Accessory\RequireAdminRole;
use App\Presentation\Accessory\RequireLoggedUser;
use Nette;
use Nette\Utils\Json;

/**
 * Presenter for the dashboard view.
 * Ensures the user is logged in before access.
 */
final class DashboardPresenter extends Nette\Application\UI\Presenter
{
    // Incorporates methods to check user login status
    use RequireLoggedUser;
    use RequireAdminRole;

    public function __construct(
        private AdminFacade $adminFacade,
    ) {
    }

    public function renderDefault(): void
    {
        // 1. Příprava polí pro posledních 7 dní
        $labels = [];
        $usersData = [];
        $reservationsData = [];
        $organizationsData = [];

        // Český překlad dnů v týdnu
        $daysMap = [
            'Mon' => 'Po',
            'Tue' => 'Út',
            'Wed' => 'St',
            'Thu' => 'Čt',
            'Fri' => 'Pá',
            'Sat' => 'So',
            'Sun' => 'Ne'
        ];

        $today = new \DateTime();

        // Jdeme 6 dní do minulosti až po dnešek (celkem 7 dní)
        for ($i = 6; $i >= 0; $i--) {
            $date = (clone $today)->modify("-{$i} days");
            $dateString = $date->format('Y-m-d');
            $dayNameEn = $date->format('D'); // Zkratka dne anglicky (Mon, Tue...)

            $labels[] = $daysMap[$dayNameEn];

            // Inicializace dat na 0 pro každý den
            $usersData[$dateString] = 0;
            $reservationsData[$dateString] = 0;
            $organizationsData[$dateString] = 0;
        }

        // 2. Načtení dat z databáze (Seskupeno podle data)
        // Uživatelé
        $users = $this->adminFacade->getUsersLastWeek();

        foreach ($users as $row) {
            $dateVal = $row->date;
            $dateStr = $dateVal instanceof \DateTimeInterface
                ? $dateVal->format('Y-m-d')
                : (is_scalar($dateVal)
                    ? (string) $dateVal
                    : '');

            if ($dateStr !== '' && isset($usersData[$dateStr])) {
                $usersData[$dateStr] = is_scalar($row->count) ? (int) $row->count : 0;
            }
        }

        $reservations = $this->adminFacade->getReservationsLastWeek();

        foreach ($reservations as $row) {
            $dateVal = $row->date;
            $dateStr = $dateVal instanceof \DateTimeInterface
                ? $dateVal->format('Y-m-d')
                : (is_scalar($dateVal)
                    ? (string) $dateVal
                    : '');

            if ($dateStr !== '' && isset($reservationsData[$dateStr])) {
                $reservationsData[$dateStr] = is_scalar($row->count) ? (int) $row->count : 0;
            }
        }

        $organizations = $this->adminFacade->getOrganizationsLastWeek();

        foreach ($organizations as $row) {
            $dateVal = $row->date;
            $dateStr = $dateVal instanceof \DateTimeInterface
                ? $dateVal->format('Y-m-d')
                : (is_scalar($dateVal)
                    ? (string) $dateVal
                    : '');

            if ($dateStr !== '' && isset($organizationsData[$dateStr])) {
                $organizationsData[$dateStr] = is_scalar($row->count) ? (int) $row->count : 0;
            }
        }

        // 3. Odeslání dat do šablony (zakódováno do JSONu pro snadné použití v JS)
        $this->template->chartLabels = Json::encode($labels);
        $this->template->chartUsers = Json::encode(array_values($usersData));
        $this->template->chartReservations = Json::encode(array_values($reservationsData));
        $this->template->chartOrganizations = Json::encode(array_values($organizationsData));

        $this->template->totalUsers = $this->adminFacade->countUsers();
        $this->template->totalOrganizations = $this->adminFacade->countOrganizations();
        $this->template->todayReservations = $this->adminFacade->countTodayReservations();
    }
}
