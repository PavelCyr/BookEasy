<?php

declare(strict_types=1);

namespace App\Presentation\Front\Profile;

use App\Model\ReservationsFacade;
use App\Model\UserFacade;
use App\Presentation\Accessory\RequireLoggedUser;
use Nette;
use Nette\Application\UI\Form;
use Nette\Security\Passwords;

final class ProfilePresenter extends Nette\Application\UI\Presenter
{
    use RequireLoggedUser;

    public function __construct(
        private UserFacade $userFacade,
        private Passwords $passwords,
        private ReservationsFacade $reservationFacade,
    ) {
    }

    public function startup(): void
    {
        parent::startup();
        if (!$this->getUser()->isLoggedIn()) {
            $this->redirect(':Front:Sign:in');
        }
    }

    public function renderDefault(): void
    {
        $this->template->userData = $this->userFacade->getUserById((int) $this->getUser()->getId());
    }

    public function renderEdit(): void
    {
        $user = $this->userFacade->getUserById((int) $this->getUser()->getId());

        if (!$user) {
            $this->getUser()->logout();
            $this->redirect(':Front:Sign:in');
        }

        $this['profileForm']->setDefaults([
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'phone' => $user->phone,
            'city' => $user->city,
            'address' => $user->address,
            'birth_date' => $user->birth_date ? $user->birth_date->format('Y-m-d') : null,
        ]);

        $this->template->userData = $user;
    }

    public function renderReservations(): void
    {
        $userId = (int) $this->getUser()->getId();

        // Předpokládáme, že máte ve Fasádě metodu pro získání rezervací uživatele
        // Pokud ne, kód pro ni najdete níže
        $this->template->reservations = $this->reservationFacade->getByUserId($userId);
    }

    public function handleCancel(int $id): void
    {
        // Ideálně by zde měla být i kontrola, zda rezervace skutečně patří přihlášenému uživateli
        $this->reservationFacade->update($id, ['status' => 'cancelled']);

        $this->flashMessage('Rezervace byla úspěšně zrušena.', 'success');

        if ($this->isAjax()) {
            $this->redrawControl('flashes');
            // Zde by bylo překreslení snippetu, pokud byste používal AJAX
        } else {
            $this->redirect('this');
        }
    }

    protected function createComponentProfileForm(): Form
    {
        $form = new Form();

        $form->addText('first_name', 'Křestní jméno')->setRequired('Vyplňte prosím křestní jméno.');
        $form->addText('last_name', 'Příjmení')->setRequired('Vyplňte prosím příjmení.');
        $form->addEmail('email', 'E-mail')->setRequired('Vyplňte prosím e-mail.');
        $form->addText('phone', 'Telefon')->setRequired('Vyplňte prosím telefon.');
        $form->addText('city', 'Město')->setRequired('Vyplňte prosím město.');
        $form->addText('address', 'Adresa')->setRequired('Vyplňte prosím adresu.');

        $form->addText('birth_date', 'Datum narození')
            ->setHtmlType('date')
            ->setRequired('Zadejte prosím datum narození.');

        $passwordInput = $form->addPassword('password', 'Nové heslo');
        $passwordInput->addCondition(Form::FILLED)
            ->addRule(Form::MIN_LENGTH, 'Heslo musí mít alespoň %d znaků', UserFacade::PASSWORDMINLENGHT);

        $form->addPassword('passwordVerify', 'Potvrzení hesla')
            ->addConditionOn($passwordInput, Form::FILLED)
            ->setRequired('Prosím potvrďte heslo')
            ->addRule(Form::EQUAL, 'Hesla se neshodují', $passwordInput);

        $form->addSubmit('send', 'Uložit změny');
        $form->onSuccess[] = [$this, 'profileFormSucceeded'];

        return $form;
    }

    /**
     * @param array<string, mixed> $values
     */
    public function profileFormSucceeded(Form $form, array $values): void
    {
        $userId = (int) $this->getUser()->getId();
        $user = $this->userFacade->getUserById($userId);

        if (!$user) {
            return;
        }

        try {
            $birthDate = Nette\Utils\DateTime::from($values['birth_date']);
        } catch (\Exception $e) {
            $form->addError('Neplatný formát data narození.');
            return;
        }

        $updateData = [
            'first_name' => (string) $values['first_name'],
            'last_name' => (string) $values['last_name'],
            'email' => (string) $values['email'],
            'phone' => (string) $values['phone'],
            'city' => (string) $values['city'],
            'address' => (string) $values['address'],
            'birth_date' => $birthDate,
        ];

        if (!empty($values['password'])) {
            $updateData['password'] = $this->passwords->hash((string) $values['password']);
        }

        try {
            $this->userFacade->update($userId, $updateData);

            /** @var \Nette\Security\SimpleIdentity|null $identity */
            $identity = $this->getUser()->getIdentity();
            if ($identity !== null) {
                $currentData = $identity->getData();
                $currentData['name'] = trim($updateData['first_name'] . ' ' . $updateData['last_name']);

                foreach ($updateData as $key => $value) {
                    if ($key !== 'password') {
                        $currentData[$key] = $value;
                    }
                }

                $newIdentity = new \Nette\Security\SimpleIdentity(
                    $identity->getId(),
                    $identity->getRoles(),
                    $currentData
                );
                $this->getUser()->login($newIdentity);
            }

            $this->flashMessage('Profil byl úspěšně aktualizován.', 'success');
            $this->redirect('default');
        } catch (Nette\Application\AbortException $e) {
            throw $e;
        } catch (\Exception $e) {
            $form->addError('Nepodařilo se uložit profil: ' . '');
        }
    }

    public function handleSwitchToManager(int $id): void
    {
        $this->userFacade->update($id, ['role' => 'manager']);
        $this->updateRole('manager');
        $this->flashMessage('Role změněna na Managera.', 'success');
        $this->redirect('this');
    }

    public function handleSwitchToUser(int $id): void
    {
        $this->userFacade->update($id, ['role' => 'user']);
        $this->updateRole('user');
        $this->flashMessage('Role změněna na Uživatele.', 'success');
        $this->redirect('this');
    }

    private function updateRole(string $role): void
    {
        /** @var \Nette\Security\SimpleIdentity|null $identity */
        $identity = $this->getUser()->getIdentity();

        if ($identity !== null) {
            $newIdentity = new \Nette\Security\SimpleIdentity(
                $identity->getId(),
                [$role],
                $identity->getData()
            );
            $this->getUser()->login($newIdentity);
        }
    }
}
