<?php

declare(strict_types=1);

namespace App\Presentation\Admin\Users;

use App\Presentation\Accessory\RequireAdminRole;
use App\Presentation\Accessory\RequireLoggedUser;
use Nette;
use App\Model\UserFacade;
use Nette\Application\UI\Form;
use Nette\Database\Table\ActiveRow;
use Nette\Security\Passwords;

final class UsersPresenter extends Nette\Application\UI\Presenter
{
    use RequireLoggedUser;
    use RequireAdminRole;

    private ?int $id = null;

    public function __construct(
        private UserFacade $userFacade,
        private Passwords $passwords
    ) {
        parent::__construct();
    }

    public function renderDefault(): void
    {
        $this->template->users = $this->userFacade->getAll();
        $this->template->currentUserId = $this->getUser()->getId();
    }

    public function actionEdit(?int $id = null): void
    {
        $this->id = $id;

        if ($this->id == $this->getUser()->getId()) {
            $this->flashMessage('Nemůžete upravovat svůj vlastní účet.', 'error');
            $this->redirect('default');
        }

        if ($this->id !== null) {
            /** @var ActiveRow|null $user */
            $user = $this->userFacade->getUserById($this->id);

            if (!$user) {
                $this->flashMessage('Uživatel nebyl nalezen.', 'error');
                $this->redirect('default');
            }

            // Předvyplnění formuláře existujícími daty
            $this['userForm']->setDefaults([
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'phone' => $user->phone,
                'city' => $user->city,
                'address' => $user->address,
                'birth_date' => $user->birth_date ? $user->birth_date->format('Y-m-d') : null,
                'role' => $user->role,
            ]);
        }
    }

    public function renderEdit(): void
    {
        $this->template->id = $this->id;
    }

    protected function createComponentUserForm(): Form
    {
        $isEdit = $this->id !== null;
        $form = new Form();

        $form->addText('first_name', 'Křestní jméno')->setRequired('Zadejte křestní jméno.');
        $form->addText('last_name', 'Příjmení')->setRequired('Zadejte příjmení.');
        $form->addEmail('email', 'Email')->setRequired('Zadejte platný email.');
        $form->addText('phone', 'Telefon')->setRequired('Zadejte telefonní číslo.');
        $form->addText('city', 'Město')->setRequired('Zadejte město.');
        $form->addText('address', 'Adresa')->setRequired('Zadejte adresu.');

        $form->addText('birth_date', 'Datum narození')
            ->setHtmlType('date')
            ->setRequired('Zadejte datum narození.');

        $form->addSelect('role', 'Role', [
            'user' => 'Uživatel (User)',
            'manager' => 'Manažer (Manager)',
            'admin' => 'Administrátor (Admin)',
        ])->setDefaultValue('user')->setRequired('Vyberte roli.');

        $passwordInput = $form->addPassword('password', 'Heslo')
            ->setRequired(!$isEdit ? 'Pro nového uživatele je heslo povinné.' : false);

        $passwordInput->addCondition(Form::FILLED)
            ->addRule(Form::MIN_LENGTH, 'Heslo musí mít alespoň %d znaků', UserFacade::PASSWORDMINLENGHT);

        $form->addSubmit('send', $isEdit ? 'Uložit změny' : 'Vytvořit uživatele');

        $form->onSuccess[] = [$this, 'userFormSucceeded'];

        return $form;
    }

    /**
     * @param array<string, mixed> $values
     */
    public function userFormSucceeded(Form $form, array $values): void
    {
        try {
            $birthDate = \Nette\Utils\DateTime::from($values['birth_date']);
        } catch (\Exception $e) {
            $form->addError('Neplatný formát data narození.');
            return;
        }

        if ($this->id !== null) {
            // --- UPDATE (Úprava existujícího) ---
            $updateData = [
                'first_name' => (string) $values['first_name'],
                'last_name' => (string) $values['last_name'],
                'email' => (string) $values['email'],
                'phone' => (string) $values['phone'],
                'city' => (string) $values['city'],
                'address' => (string) $values['address'],
                'birth_date' => $birthDate,
                'role' => (string) $values['role'],
            ];

            if (!empty($values['password'])) {
                $updateData['password'] = $this->passwords->hash((string) $values['password']);
            }

            $this->userFacade->update($this->id, $updateData);
            $this->flashMessage('Uživatel byl úspěšně upraven.', 'success');
        } else {
            // --- CREATE (Vytvoření nového) ---
            try {
                $this->userFacade->add(
                    (string) $values['first_name'],
                    (string) $values['last_name'],
                    (string) $values['email'],
                    (string) $values['password'],
                    (string) $values['phone'],
                    (string) $values['city'],
                    (string) $values['address'],
                    $birthDate
                );

                // Fasáda natvrdo nastavuje roli 'user', pro jistotu ji aktualizujeme na tu vybranou
                $users = $this->userFacade->getAll();
                foreach ($users as $u) {
                    if ($u->email === $values['email']) {
                        $this->userFacade->update($u->id, ['role' => (string) $values['role']]);
                        break;
                    }
                }

                $this->flashMessage('Uživatel byl úspěšně vytvořen.', 'success');
            } catch (\Nette\Security\AuthenticationException $e) {
                $form->addError('');
                return;
            }
        }

        $this->redirect('default');
    }

    public function handleDelete(int $id): void
    {
        $user = $this->userFacade->getUserById($id);

        // Zabráníme administrátorovi, aby smazal sám sebe
        if ($id === $this->getUser()->getId()) {
            $this->flashMessage('Nemůžete smazat svůj vlastní účet.', 'error');
            $this->redirect('this');
        }

        if ($user) {
            $user->delete();
            $this->flashMessage('Uživatel byl úspěšně smazán.', 'success');
        } else {
            $this->flashMessage('Uživatel nebyl nalezen.', 'error');
        }

        $this->redirect('this');
    }
}
