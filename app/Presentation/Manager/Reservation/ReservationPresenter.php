<?php

declare(strict_types=1);

namespace App\Presentation\Manager\Reservation;

use App\Model\OrganizationsFacade;
use App\Model\ReservationsFacade;
use App\Presentation\Accessory\RequireLoggedUser;
use App\Presentation\Accessory\RequireManagerRole;
use Nette;
use Nette\Application\UI\Presenter;
use Nette\Database\Table\ActiveRow;
use App\Model\ReservationMailer;

final class ReservationPresenter extends Presenter
{
    use RequireLoggedUser;
    use RequireManagerRole;

    private ?ActiveRow $organization = null;

    public function __construct(
        private OrganizationsFacade $organizationsFacade,
        private ReservationsFacade $reservationsFacade,
        private ReservationMailer $reservationMailer,
    ) {
    }

    public function startup(): void
    {
        parent::startup();

        // Zabezpečení: Uživatel musí být přihlášen
        if (!$this->getUser()->isLoggedIn()) {
            $this->redirect(':Front:Sign:in');
        }
    }

    public function actionDefault(int $id): void
    {
        $this->organization = $this->organizationsFacade->getById($id);

        if (!$this->organization) {
            $this->flashMessage('Organizace nebyla nalezena.', 'error');
            $this->redirect('Dashboard:default');
        }

        // Zabezpečení: Pouze manažer (vlastník) může spravovat své rezervace
        if ($this->organization->manager_id !== (int) $this->getUser()->getId()) {
            $this->flashMessage('Nemáte oprávnění spravovat rezervace pro tuto organizaci.', 'error');
            $this->redirect('Dashboard:default');
        }
    }

    public function renderDefault(int $id): void
    {
        $this->template->organization = $this->organization;

        // Načtení všech rezervací pro danou organizaci
        $this->template->reservations = $this->reservationsFacade->getReservationsByOrganizationId($id);
    }

    /**
     * Signal pro schválení rezervace
     */
    public function handleApprove(int $resId): void
    {
        $this->updateStatus($resId, 'approved');
    }

    /**
     * Signal pro zamítnutí/zrušení rezervace
     */
    public function handleCancel(int $resId): void
    {
        $this->updateStatus($resId, 'cancelled');
    }

    /**
     * Signal pro úplné smazání rezervace
     */
    public function handleDelete(int $resId): void
    {
        $reservation = $this->getReservation($resId);
        $reservation->delete();
        $this->flashMessage('Rezervace byla trvale smazána.', 'success');

        $organization = $this->organizationsFacade->getById($reservation->organization_id);

        $reservation->update(['status' => 'approved']);

        // Odeslat informační e-mail zákazníkovi
        if ($organization instanceof ActiveRow) {
            try {
                $this->reservationMailer->sendStatusChangeToCustomer($reservation, $organization);
            } catch (\Exception $e) {
                $this->flashMessage(
                    'Rezervace byla smazána,
                     ale nepodařilo se odeslat e-mail zákazníkovi: ' . '',
                    'error'
                );
            }
        } else {
            $this->flashMessage(
                'Rezervace byla smazána,
                 ale organizace nebyla nalezena pro odeslání e-mailu zákazníkovi.',
                'error'
            );
        }
        $this->redirect('this');
    }

    /**
     * Pomocná metoda pro změnu stavu
     */
    private function updateStatus(int $resId, string $status): void
    {
        $reservation = $this->getReservation($resId);
        $reservation->update(['status' => $status]);

        // Český překlad stavu pro flash message
        $statusName = $status === 'approved' ? 'schválena' : 'zrušena';
        $this->flashMessage("Rezervace byla úspěšně $statusName.", 'success');

        $organization = $this->organizationsFacade->
            getById($reservation->organization_id);

        if ($organization instanceof ActiveRow) {
            try {
                $this->reservationMailer->sendStatusChangeToCustomer($reservation, $organization);
            } catch (\Exception $e) {
                $this->flashMessage(
                    'Rezervace byla aktualizována,
                     ale nepodařilo se odeslat e-mail zákazníkovi: ' . '',
                    'error'
                );
            }
        } else {
            $this->flashMessage(
                'Rezervace byla aktualizována,
                 ale organizace nebyla nalezena pro odeslání e-mailu zákazníkovi.',
                'error'
            );
        }

        $this->redirect('this');
    }

    /**
     * Pomocná metoda pro bezpečné získání rezervace
     */
    private function getReservation(int $resId): ActiveRow
    {
        /** @var ActiveRow|null $reservation */
        $reservation = $this->reservationsFacade->getById($resId);

        // Ověření, že rezervace existuje, organizace je načtena a rezervace patří do spravované organizace
        if (!$reservation || !$this->organization || $reservation->organization_id !== $this->organization->id) {
            $this->flashMessage('Rezervace nenalezena nebo nemáte oprávnění k její úpravě.', 'error');
            $this->redirect('this');
        }

        return $reservation;
    }
}
