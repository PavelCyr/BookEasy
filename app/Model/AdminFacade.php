<?php

namespace App\Model;

use Nette;
use Nette\Database\Table\ActiveRow;

final class AdminFacade
{
    public function __construct(
        private Nette\Database\Explorer $database,
    ) {
    }

    public function countUsers(): int
    {
        return $this->database->table('user')->count();
    }

    public function countOrganizations(): int
    {
        return $this->database->table('organization')->count();
    }

    public function countTodayReservations(): int
    {
        $today = (new \DateTime())->format('Y-m-d');
        return $this->database->table('reservation')
            ->where('DATE(created_at) = ?', $today)
            ->count();
    }

    /**
     * @return array<int|string, ActiveRow>
     */
    public function getUsersLastWeek(): array
    {

        $today = new \DateTime();

        // Získáme datum před 7 dny pro SQL dotaz
        $startDate = (clone $today)->modify("-6 days")->format('Y-m-d 00:00:00');

        // 2. Načtení dat z databáze (Seskupeno podle data)
        // Uživatelé
        /** @var array<int|string, ActiveRow> $users */
        $users = $this->database->table('user')
            ->select('DATE(created_at) AS date, COUNT(*) AS count')
            ->where('created_at >= ?', $startDate)
            ->group('DATE(created_at)')
            ->fetchAll();

        return $users;
    }

    /**
     * @return array<int|string, ActiveRow>
     */
    public function getReservationsLastWeek(): array
    {

        $today = new \DateTime();

        // Získáme datum před 7 dny pro SQL dotaz
        $startDate = (clone $today)->modify("-6 days")->format('Y-m-d 00:00:00');

        // 2. Načtení dat z databáze (Seskupeno podle data)
        // Rezervace
        /** @var array<int|string, ActiveRow> $reservations */
        $reservations = $this->database->table('reservation')
            ->select('DATE(created_at) AS date, COUNT(*) AS count')
            ->where('created_at >= ?', $startDate)
            ->group('DATE(created_at)')
            ->fetchAll();

        return $reservations;
    }

    /**
     * @return array<int|string, ActiveRow>
     */
    public function getOrganizationsLastWeek(): array
    {

        $today = new \DateTime();

        // Získáme datum před 7 dny pro SQL dotaz
        $startDate = (clone $today)->modify("-6 days")->format('Y-m-d 00:00:00');

        // 2. Načtení dat z databáze (Seskupeno podle data)
        // Organizace
        /** @var array<int|string, ActiveRow> $organizations */
        $organizations = $this->database->table('organization')
            ->select('DATE(created_at) AS date, COUNT(*) AS count')
            ->where('created_at >= ?', $startDate)
            ->group('DATE(created_at)')
            ->fetchAll();

        return $organizations;
    }
}
