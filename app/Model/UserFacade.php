<?php

declare(strict_types=1);

namespace App\Model;

use Nette;
use Nette\Database\Table\ActiveRow;
use Nette\Security\SimpleIdentity;
use Nette\Security\Passwords;
use Nette\Security\AuthenticationException;
use App\Exception\DuplicateNameException;

/**
 * Manages user-related operations such as authentication and adding new users.
 */
final class UserFacade implements Nette\Security\Authenticator
{
    /**
     * Minimum password length requirement for users.
     */
    public const PASSWORDMINLENGHT = 7;

    /**
     * Database table and column names.
     */
    private const TABLENAME = 'user';
    private const COLUMN_ID = 'id';
    private const COLUMN_PASSWORD_HASH = 'password';
    private const COLUMN_ROLE = 'role';

    /**
     * @param Nette\Database\Explorer $database Database explorer for querying.
     * @param Passwords $passwords Password hashing and verification utility.
     */
    public function __construct(
        private Nette\Database\Explorer $database,
        private Passwords $passwords,
    ) {
    }


    /**
     * Authenticates a user by email and password.
     * @param string $email
     * @param string $password
     * @throws Nette\Security\AuthenticationException
     * @return Nette\Security\SimpleIdentity
     */
    public function authenticate(string $email, string $password): SimpleIdentity
    {
        /** @var ActiveRow|null $user */
        $user = $this->database->table(self::TABLENAME)
            ->where('email = ?', $email)
            ->fetch();

        if (!$user) {
            throw new AuthenticationException('Uživatel nebyl nalezen.');
        }

        // Využijeme naši vylepšenou funkci pro kontrolu hesla!
        if (!$this->verifyPassword($user, $password)) {
            throw new AuthenticationException('Nesprávné heslo.');
        }

        // Využijeme naši funkci pro tvorbu identity!
        /** @var SimpleIdentity $identity */
        $identity = $this->createIdentity($user);

        return $identity;
    }

    /**
     * Verifies a user's password and rehashes if necessary.
     *
     * @param ActiveRow $user User database row.
     * @param string $password Password to verify.
     * @return bool True if password is valid, false otherwise.
     */
    public function verifyPassword(ActiveRow $user, string $password): bool
    {
        $hash = is_scalar(
            $user[self::COLUMN_PASSWORD_HASH]
        ) ? (string) $user[self::COLUMN_PASSWORD_HASH] : '';

        if (!$this->passwords->verify($password, $hash)) {
            return false;
        }

        // Automatické posílení bezpečnosti, pokud je potřeba
        if ($this->passwords->needsRehash($hash)) {
            $user->update([
                self::COLUMN_PASSWORD_HASH => $this->passwords->hash($password),
            ]);
        }

        return true;
    }

    /**
     * Creates a user identity object from a database row.
     * @param Nette\Database\Table\ActiveRow $user
     * @return Nette\Security\SimpleIdentity
     */
    public function createIdentity(ActiveRow $user): Nette\Security\IIdentity
    {
        $arr = $user->toArray();
        unset($arr[self::COLUMN_PASSWORD_HASH]); // Odstraníme hash hesla, aby nebloudil v session

        // Přidáme klíč 'name' spojením křestního a příjmení (pro snazší vypisování v šablonách)
        $arr['name'] = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));

        return new Nette\Security\SimpleIdentity($user[self::COLUMN_ID], $user[self::COLUMN_ROLE], $arr);
    }


    /**
     * Adds user into database
     * @param string $firstName
     * @param string $lastName
     * @param string $email
     * @param string $password
     * @param string $phone
     * @param string $city
     * @param string $address
     * @param Nette\Utils\DateTime $birthDate
     * @throws Nette\Security\AuthenticationException
     * @return void
     */
    public function add(
        string $firstName,
        string $lastName,
        string $email,
        string $password,
        string $phone,
        string $city,
        string $address,
        \Nette\Utils\DateTime $birthDate
    ): void {
        try {
            $this->database->table(self::TABLENAME)->insert([
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $email,
                'password' => $this->passwords->hash($password),
                'phone' => $phone,
                'city' => $city,
                'address' => $address,
                'birth_date' => $birthDate,
                'role' => 'user',
                'created_at' => new \Nette\Utils\DateTime(),
            ]);
        } catch (\Nette\Database\UniqueConstraintViolationException $e) {
            throw new AuthenticationException('E-mail je již zaregistrován.', 0, $e);
        } catch (\Exception $e) {
            throw new AuthenticationException('Došlo k chybě při registraci. Zkuste to znovu.', 0, $e);
        }
    }

    /**
     * @param array<string, string|int|float|bool|null|\DateTimeInterface> $data
     */
    public function update(int $id, array $data): void
    {
        $user = $this->getUserById($id);
        if ($user) {
            $user->update($data);
        }
    }

    /**
     * Vrací pole [id => "Jméno Příjmení"] pro selectboxy v administraci.
     * @return array<int, string>
     */
    public function getManagersPairs(): array
    {
        /** @var array<int, ActiveRow> $managers */
        $managers = $this->database->table(self::TABLENAME)
            ->where('role', ['admin', 'manager'])
            ->fetchAll();

        $pairs = [];
        foreach ($managers as $manager) {
            $pairs[$manager->id] = trim($manager->first_name . ' ' . $manager->last_name);
        }

        return $pairs;
    }

    /**
     * @return array<int, ActiveRow>
     */
    public function getAll(): array
    {
        /** @var array<int, ActiveRow> $result */
        $result = $this->database->table(self::TABLENAME)->fetchAll();
        return $result;
    }

    public function getUserById(int $id): ?ActiveRow
    {
        /** @var ActiveRow|null $row */
        $row = $this->database->table(self::TABLENAME)->get($id);
        return $row;
    }

    public function switchUserToManager(int $id): void
    {
        $this->update($id, [self::COLUMN_ROLE => 'manager']);
    }

    public function switchManagerToUser(int $id): void
    {
        $this->update($id, [self::COLUMN_ROLE => 'user']);
    }
}
