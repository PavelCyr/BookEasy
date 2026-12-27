<?php

declare(strict_types=1);

namespace App\Presentation\Admin\Reservations;

use App\Presentation\Accessory\RequireAdminRole;
use App\Presentation\Accessory\RequireLoggedUser;
use Nette;
use Nette\Application\UI\Form;
use App\Model\ReservationsFacade;
use App\Model\OrganizationsFacade;
use App\Model\UserFacade;
use Nette\Database\Table\ActiveRow;

final class ReservationsPresenter extends Nette\Application\UI\Presenter
{
    use RequireLoggedUser;
    use RequireAdminRole;

    private ?int $id = null;

    public function __construct(
        private ReservationsFacade $reservations,
        private OrganizationsFacade $organizations,
        private UserFacade $users
    ) {
        parent::__construct();
    }

    public function renderDefault(): void
    {
        // Předpokládáme, že ve Fasádě máte (nebo si přidáte) metodu getAll()
        // pro výpis absolutně všech rezervací napříč systémem
        $this->template->reservations = $this->reservations->getAll();
    }

    public function actionEdit(?int $id = null): void
    {
        $this->id = $id;

        if ($this->id !== null) {
            $reservation = $this->reservations->getById($this->id);
            if (!$reservation) {
                $this->flashMessage('Rezervace nebyla nalezena.', 'error');
                $this->redirect('default');
            }

            $data = $reservation->toArray();

            // Převedení datumů do stringu pro formulář
            $data['start_time'] = $reservation->start_time ? $reservation->start_time->format('Y-m-d\TH:i') : null;
            $data['end_time'] = $reservation->end_time ? $reservation->end_time->format('Y-m-d\TH:i') : null;

            $this['reservationForm']->setDefaults($data);
        }
    }

    public function renderEdit(): void
    {
        $this->template->id = $this->id;
    }

    protected function createComponentReservationForm(): Form
    {
        $form = new Form();

        // Organizations (Organizace)
        $orgs = [];
        $allOrgs = (array) $this->organizations->getAll();
        foreach ($allOrgs as $org) {
            $orgs[$org->id] = $org->name;
        }

        // Uživatelé (Registrovaní zákazníci)
        $users = [];
        $allUsers = (array) $this->users->getAll();
        foreach ($allUsers as $u) {
            $users[$u->id] = trim($u->first_name . ' ' . $u->last_name) . ' (' . $u->email . ')';
        }

        $form->addSelect('organization_id', 'Organizace', $orgs)
            ->setPrompt('Vyberte organizaci')
            ->setRequired('Zvolte prosím organizaci.');

        $form->addSelect('user_id', 'Registrovaný zákazník', $users)
            ->setPrompt('— Žádný (Neregistrovaný host) —');

        $form->addText('customer_name', 'Jméno zákazníka')
            ->setRequired('Zadejte jméno zákazníka.');

        $form->addEmail('customer_email', 'E-mail zákazníka')
            ->setRequired('Zadejte e-mail zákazníka.');

        $form->addText('customer_phone', 'Telefon zákazníka')
            ->setNullable();

        $form->addInteger('people_count', 'Počet osob')
            ->setDefaultValue(1)
            ->setRequired('Zadejte počet osob.');

        $form->addTextArea('note', 'Poznámka od zákazníka')
            ->setNullable();

        $form->addText('start_time', 'Začátek rezervace')
            ->setHtmlType('datetime-local')
            ->setRequired('Zadejte čas začátku.');

        $form->addText('end_time', 'Konec rezervace')
            ->setHtmlType('datetime-local')
            ->setRequired('Zadejte čas konce.');

        $form->addSelect('status', 'Status rezervace', [
            'pending' => 'Čekající',
            'approved' => 'Schváleno',
            'cancelled' => 'Zrušeno',
        ])->setDefaultValue('pending');

        $form->addSubmit('save', 'Uložit rezervaci');
        $form->onSuccess[] = [$this, 'reservationFormSucceeded'];

        return $form;
    }

    /**
     * @param array<string, mixed> $values
     */
    public function reservationFormSucceeded(Form $form, array $values): void
    {
        try {
            $startTime = \Nette\Utils\DateTime::from($values['start_time']);
            $endTime = \Nette\Utils\DateTime::from($values['end_time']);
        } catch (\Exception $e) {
            $form->addError('Neplatný formát data a času.');
            return;
        }

        $data = [
            'organization_id' => (int) $values['organization_id'],
            'user_id' => !empty($values['user_id']) ? (int) $values['user_id'] : null,
            'customer_name' => (string) $values['customer_name'],
            'customer_email' => (string) $values['customer_email'],
            'customer_phone' => is_scalar($values['customer_phone'] ?? null) ? (string) $values['customer_phone'] : '',
            'people_count' => (int) $values['people_count'],
            'note' => is_scalar($values['note'] ?? null) ? (string) $values['note'] : null,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'status' => (string) $values['status'],
        ];

        try {
            if ($this->id !== null) {
                $this->reservations->update($this->id, $data);
                $this->flashMessage('Rezervace byla úspěšně upravena.', 'success');
            } else {
                $this->reservations->create($data);
                $this->flashMessage('Nová rezervace byla úspěšně vytvořena.', 'success');
            }

            $this->redirect('default');
        } catch (Nette\Application\AbortException $e) {
            throw $e;
        } catch (\Exception $e) {
            $form->addError('Chyba při ukládání rezervace: ' . '');
        }
    }

    public function handleDelete(int $id): void
    {
        // Pro obyčejné smazání v systému preferujeme jen změnit stav na zrušeno (bezpečnější pro účetnictví)
        try {
            $this->reservations->update($id, ['status' => 'cancelled']);
            $this->flashMessage('Rezervace byla označena jako zrušená.', 'info');
        } catch (Nette\Application\AbortException $e) {
            throw $e;
        } catch (\Exception $e) {
            $this->flashMessage('Nepodařilo se zrušit rezervaci.', 'error');
        }
        $this->redirect('this');
    }

    public function handleAbsoluteDelete(int $id): void
    {
        try {
            $this->reservations->delete($id);
            $this->flashMessage('Rezervace byla trvale smazána z databáze.', 'success');
        } catch (Nette\Application\AbortException $e) {
            throw $e;
        } catch (\Exception $e) {
            $this->flashMessage('Nepodařilo se smazat rezervaci.', 'error');
        }
        $this->redirect('this');
    }
}
