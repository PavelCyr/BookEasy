<?php

declare(strict_types=1);

namespace App\Presentation\Front\Sign;

use App\Model\UserFacade;
use App\Presentation\Accessory\FormFactory;
use Nette;
use Nette\Application\Attributes\Persistent;
use Nette\Application\UI\Form;
use Nette\Security\AuthenticationException;
use Nette\Application\UI\Presenter;
use Nette\Utils\DateTime;

/**
 * Presenter for handling user sign-in and sign-up actions.
 *
 * @property string $backlink Stores the previous page hash to redirect back after successful login.
 */
final class SignPresenter extends Presenter
{
    #[Persistent]
    public string $backlink = '';

    public function __construct(
        private UserFacade $userFacade,
        private FormFactory $formFactory,
    ) {
    }

    protected function createComponentSignUpForm(): Form
    {
        $form = $this->formFactory->create();

        // Nová struktura polí přesně podle databáze
        $form->addText('first_name', 'Křestní jméno')
            ->setRequired('Vyplňte prosím své křestní jméno.');

        $form->addText('last_name', 'Příjmení')
            ->setRequired('Vyplňte prosím své příjmení.');

        $form->addEmail('email', 'E-mail')
            ->setRequired('Zadejte prosím svůj e-mail.');

        $form->addText('phone', 'Telefon')
            ->setRequired('Zadejte prosím telefonní číslo.');

        $form->addText('city', 'Město')
            ->setRequired('Vyplňte prosím město.');

        $form->addText('address', 'Adresa')
            ->setRequired('Vyplňte prosím celou adresu.');

        $form->addText('birth_date', 'Datum narození')
            ->setHtmlType('date')
            ->setRequired('Zadejte prosím datum narození.');

        $form->addPassword('password', 'Heslo')
            ->setOption('description', sprintf('Alespoň %d znaků', $this->userFacade::PASSWORDMINLENGHT))
            ->setRequired('Vytvořte si prosím heslo.')
            ->addRule(Form::MIN_LENGTH, null, $this->userFacade::PASSWORDMINLENGHT)
            ->setHtmlAttribute('autocomplete', 'new-password');

        $form->addPassword('confirmPassword', 'Potvrzení hesla')
            ->setRequired('Potvrďte prosím své heslo.')
            ->addRule(Form::EQUAL, 'Hesla se neshodují.', $form['password']);

        $form->addCheckbox('terms', '')
            ->setRequired('Musíte souhlasit s obchodními podmínkami.');

        $form->addSubmit('send', 'Vytvořit účet');
        $form->onSuccess[] = [$this, 'signUpFormSucceeded'];
        return $form;
    }

    protected function createComponentSignInForm(): Form
    {
        $form = $this->formFactory->create();

        $form->addEmail('email', 'E-mail:')
            ->setRequired('Zadejte prosím svůj e-mail.')
            ->setHtmlAttribute('placeholder', 'Zadejte e-mail');

        $form->addPassword('password', 'Heslo:')
            ->setRequired('Zadejte prosím heslo.')
            ->setHtmlAttribute('autocomplete', 'current-password')
            ->setHtmlAttribute('id', 'loginPassword')
            ->setHtmlAttribute('placeholder', 'Zadejte heslo');

        $form->addCheckbox('remember', '')
            ->setHtmlAttribute('class', 'mr-3');

        $form->addSubmit('send', 'Přihlásit se');
        $form->onSuccess[] = [$this, 'signInFormSucceeded'];

        return $form;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function signUpFormSucceeded(Form $form, array $data): void
    {
        // Ošetření a formátování data narození
        try {
            $birthDate = DateTime::from($data['birth_date']);
        } catch (\Exception $e) {
            $form->addError('Neplatný formát data narození.');
            return;
        }

        try {
            // Posíláme vše do Fasády
            $this->userFacade->add(
                (string) $data['first_name'],
                (string) $data['last_name'],
                (string) $data['email'],
                (string) $data['password'],
                (string) $data['phone'],
                (string) $data['city'],
                (string) $data['address'],
                $birthDate
            );
            $this->flashMessage('Registrace proběhla úspěšně. Nyní se můžete přihlásit.', 'success');
            $this->redirect('Sign:in');
        } catch (AuthenticationException $e) {
            $form->addError('');
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public function signInFormSucceeded(Form $form, array $data): void
    {
        $email = (string) $data['email'];
        $password = (string) $data['password'];

        try {
            $identity = $this->userFacade->authenticate($email, $password);

            if (!empty($data['remember'])) {
                $this->getUser()->setExpiration('10 days', false);
            } else {
                $this->getUser()->setExpiration('1 day', true);
            }

            $this->getUser()->login($identity);

            if ($this->getUser()->isInRole('admin')) {
                $this->redirect(':Admin:Dashboard:');
            } else {
                $this->redirect(':Front:Home:');
            }
        } catch (Nette\Security\AuthenticationException $e) {
            $form->addError('');
            $this->flashMessage('Neplatné přihlašovací údaje: ' . '', 'error');
        }
    }

    public function actionOut(): void
    {
        $this->getUser()->logout();
        $this->redirect(':Front:Home:default');
    }
}
