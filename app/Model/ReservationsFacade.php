<?php

declare(strict_types=1);

namespace App\Model;

use Nette;
use Nette\Database\Explorer;
use Nette\Database\Table\ActiveRow;
use Nette\Database\Table\Selection;

final class ReservationsFacade
{
    private const TABLENAME = 'reservation';

    public function __construct(
        private Explorer $database,
    ) {
    }

    /**
     * Vytvoří novou rezervaci a vrátí její záznam.
     *
     * @param array<string, string|int|float|bool|null|\DateTimeInterface> $data
     * @return ActiveRow
     */
    public function create(array $data): ActiveRow
    {
        $thirtySecondsAgo = new \DateTime('-30 seconds');

        $duplicate = $this->database->table('reservation')
            ->where('customer_email', $data['customer_email'])
            ->where('organization_id', $data['organization_id'])
            ->where('start_time', $data['start_time'])
            ->where('created_at > ?', $thirtySecondsAgo)
            ->fetch();

        if ($duplicate) {
            // Pokud najdeme stejnou rezervaci z posledních 30 vteřin,
            // vyhodíme speciální výjimku, abychom zastavili další kód.
            return $duplicate;
        } else {

            /** @var ActiveRow $row */
            $row = $this->database->table(self::TABLENAME)->insert($data);
            return $row;
        }
    }

    /**
     * Gets all reservations
     * @return Nette\Database\Table\Selection<Nette\Database\Table\ActiveRow>
     */
    public function getAll(): Selection
    {
        return $this->database->table('reservation')
            ->order('created_at DESC');
    }

    /**
     * Získá všechny platné rezervace (nezrušené) pro danou organizaci a konkrétní den.
     * Používá se pro kontrolu kolizí při vytváření nové rezervace.
     *
     * @return array<int, ActiveRow>
     */
    public function getValidByOrganizationAndDate(int $orgId, string $date): array
    {
        /** @var array<int, ActiveRow> $reservations */
        $reservations = $this->database->table(self::TABLENAME)
            ->where('organization_id', $orgId)
            ->where('status != ?', 'cancelled')
            ->where('DATE(start_time) = ?', $date)
            ->fetchAll();

        return $reservations;
    }

    /**
     * Získá všechny rezervace vytvořené konkrétním uživatelem (pro Můj profil).
     *
     * @return array<int, ActiveRow>
     */
    public function getByUserId(int $userId): array
    {
        /** @var array<int, ActiveRow> $reservations */
        $reservations = $this->database->table(self::TABLENAME)
            ->where('user_id', $userId)
            ->order('start_time DESC') // Od nejnovějších
            ->fetchAll();

        return $reservations;
    }

    /**
     * @param array<string, string|int|float|bool|null|\DateTimeInterface> $data
     */
    public function update(int $id, array $data): void
    {
        $reservation = $this->getById($id);
        if ($reservation) {
            $reservation->update($data);
        }
    }

    public function getById(int $id): ?ActiveRow
    {
        /** @var ActiveRow|null $row */
        $row = $this->database->table(self::TABLENAME)->get($id);
        return $row;
    }

    /**
     * Smaže rezervaci z databáze.
     */
    public function delete(int $id): void
    {
        $reservation = $this->getById($id);
        if ($reservation) {
            $reservation->delete();
        }
    }

    /**
     * Spočítá dnešní rezervace.
     */
    public function countTodaysReservations(): int
    {
        $todayStart = (new \DateTime())->setTime(0, 0, 0);
        $todayEnd = (new \DateTime())->setTime(23, 59, 59);

        return $this->database->table('reservation')
            ->where('start_time >= ?', $todayStart)
            ->where('start_time <= ?', $todayEnd)
            ->count('*');
    }

    /**
     * Spočítá organizace
     * @return int
     */
    public function countOrganizations(): int
    {
        return $this->database->table('organization')->count('*');
    }


    /**
     * Získá rezervace od dané organizace
     * @param int $orgId
     * @return Nette\Database\Table\ActiveRow[]
     */
    public function getReservationsByOrganizationId(int $orgId): array
    {
        return $this->database->table('reservation')
            ->where('organization_id', $orgId)
            ->order('start_time DESC') // Od nejnovějších
            ->fetchAll();
    }
}
