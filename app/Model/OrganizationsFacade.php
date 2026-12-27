<?php

declare(strict_types=1);

namespace App\Model;

use Nette\Database\Explorer;
use Nette\Database\Table\ActiveRow;
use Nette\Database\Table\Selection;
use Nette\Utils\Strings;

final class OrganizationsFacade
{
    private Explorer $database;
    private const TABLE_NAME = 'organization';

    public function __construct(Explorer $database)
    {
        $this->database = $database;
    }

    /**
     * Vytvoření nové organizace
     *
     * @param array<string, mixed> $data
     */
    public function createOrganization(array $data): int
    {
        /** @var ActiveRow $org */
        $org = $this->database->table(self::TABLE_NAME)->insert($data);
        $id = $org->id;

        return is_scalar($id) ? (int) $id : 0;
    }

    /**
     * Aktualizace existující organizace
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): void
    {
        $this->database->table(self::TABLE_NAME)
            ->where('id', $id)
            ->update($data);
    }

    /**
     * Získání organizace podle managera
     *
     * @return array<int, ActiveRow>
     */
    public function getOrganizationsByManager(int $managerId): array
    {
        /** @var array<int, ActiveRow> $result */
        $result = $this->database->table(self::TABLE_NAME)
            ->where('manager_id', $managerId)
            ->order('created_at DESC')
            ->fetchAll();

        return $result;
    }

    /**
     * Získání podle slugu
     */
    public function getBySlug(string $slug): ?ActiveRow
    {
        /** @var ActiveRow|null $row */
        $row = $this->database->table(self::TABLE_NAME)
            ->where('slug', $slug)
            ->fetch();

        return $row;
    }

    /**
     * Získání hlavní barvy pro organizaci
     */
    public function getThemeColor(int $id): string
    {
        $org = $this->getById($id);
        if (!$org || empty($org->theme_color)) {
            return '#2563eb';
        }
        return (string) $org->theme_color;
    }

    /**
     * Smazání organizace
     */
    public function delete(int $id): void
    {
        $this->database->table(self::TABLE_NAME)
            ->where('id', $id)
            ->delete();
    }

    public function get(int $id): ?ActiveRow
    {
        /** @var ActiveRow|null $row */
        $row = $this->database->table(self::TABLE_NAME)->get($id);
        return $row;
    }

    public function getById(int $id): ?ActiveRow
    {
        /** @var ActiveRow|null $row */
        $row = $this->database->table(self::TABLE_NAME)->get($id);
        return $row;
    }

    /**
     * @return array<int|string, string>
     */
    public function getManagersPairs(): array
    {
        // Adjust table/columns as per your actual DB
        /** @var array<int|string, string> $pairs */
        $pairs = $this->database->table('user')
            ->fetchPairs('id', 'username');

        return $pairs;
    }

    /**
     * Získaní podle id manažera
     *
     * @return array<int, ActiveRow>
     */
    public function findByManager(int $managerId): array
    {
        /** @var array<int, ActiveRow> $result */
        $result = $this->database->table(self::TABLE_NAME)
            ->where('manager_id', $managerId)
            ->order('created_at DESC')
            ->fetchAll();

        return $result;
    }

    /**
     * Získat všechny organizace
     *
     * @return array<int, ActiveRow>
     */
    public function getAll(): array
    {
        /** @var array<int, ActiveRow> $result */
        $result = $this->database->table(self::TABLE_NAME)
            ->order('created_at DESC')
            ->fetchAll();

        return $result;
    }

    /**
     * Uložení základních dat organizace
     * @param array<string, mixed> $data
     */
    public function save(array $data, ?int $id = null): int
    {
        // 1. Vygenerování slugu
        if (empty($data['slug']) && !empty($data['name']) && is_scalar($data['name'])) {
            $data['slug'] = Strings::webalize((string) $data['name']);
        }

        // 2. Odstranění zbytků po configu (pro jistotu, kdyby to nějaký formulář ještě posílal)
        unset($data['config']);

        if ($id) {
            $this->database->table(self::TABLE_NAME)
                ->where('id', $id)
                ->update($data);
            return $id;
        } else {
            $data['created_at'] = new \DateTime();
            $row = $this->database->table(self::TABLE_NAME)->insert($data);
            return (int) $row->id;
        }
    }

    /**
     * NOVÉ: Uložení otevírací doby do spojovací tabulky
     * @param array<string, array<int, array<string, string>>> $hoursData
     * Očekává formát např: ['monday' => [['start' => '08:00', 'end' => '12:00']]]
     */
    public function saveOpeningHours(int $orgId, array $hoursData): void
    {
        $this->database->table('organization_opening_hours')
            ->where('organization_id', $orgId)
            ->delete();

        // Nyní vložíme nové
        $insertData = [];
        foreach ($hoursData as $day => $slots) {
            foreach ($slots as $slot) {
                if (!empty($slot['start']) && !empty($slot['end'])) {
                    $insertData[] = [
                        'organization_id' => $orgId,
                        'day_of_week' => $day,
                        'start_time' => $slot['start'],
                        'end_time' => $slot['end'],
                    ];
                }
            }
        }

        if (!empty($insertData)) {
            $this->database->table('organization_opening_hours')->insert($insertData);
        }
    }

    /**
     * @param int $orgId
     * @return array<string, array<int, array<string, string>>>
     */
    public function getOpeningHours(int $orgId): array
    {
        $rows = $this->database->table('organization_opening_hours')
            ->where('organization_id', $orgId)
            ->order('day_of_week, start_time')
            ->fetchAll();

        $hours = [];
        foreach ($rows as $row) {
            $day = $row->day_of_week;
            if (!isset($hours[$day])) {
                $hours[$day] = [];
            }

            $start = $row->start_time instanceof \DateInterval
                ? $row->start_time->format('%H:%I') : substr((string) $row->start_time, 0, 5);
            $end = $row->end_time instanceof \DateInterval
                ? $row->end_time->format('%H:%I') : substr((string) $row->end_time, 0, 5);

            $hours[$day][] = [
                'start' => $start,
                'end' => $end
            ];
        }

        return $hours;
    }

    /**
     * Získá e-mailovou adresu manažera podle jeho ID.
     * Používá se pro odesílání upozornění na nové rezervace.
     * * @param int $managerId
     * @return string|null
     */
    public function getManagerEmail(int $managerId): ?string
    {
        $manager = $this->database->table('user')->get($managerId);
        return $manager ? (string) $manager->email : null;
    }
}
