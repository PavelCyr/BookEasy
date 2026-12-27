<?php

declare(strict_types=1);

namespace App\Presentation\Front\Reservation;

use App\Model\OrganizationsFacade;
use App\Model\ReservationsFacade;
use App\Model\ReservationMailer;
use Nette;
use Nette\Application\UI\Form;
use Nette\Database\Table\ActiveRow;
use Nette\Utils\DateTime;

final class ReservationPresenter extends Nette\Application\UI\Presenter
{
    /** @persistent */
    public ?int $orgId = null;

    /** @persistent */
    public ?string $selectedDate = null;

    private ?ActiveRow $organization = null;

    public function __construct(
        private OrganizationsFacade $organizationsFacade,
        private ReservationsFacade $reservationsFacade,
        private ReservationMailer $reservationMailer
    ) {
        parent::__construct();
    }

    public function actionCreate(string $slug): void
    {
        $org = $this->organizationsFacade->getBySlug($slug);
        $this->organization = $org;

        if (!$this->organization) {
            $this->error('Organization not found.');
        }

        $id = $this->organization->id ?? 0;
        $this->orgId = is_scalar($id) ? (int) $id : 0;
    }

    public function renderCreate(string $slug): void
    {
        $this->template->organization = $this->organization;
        $this->template->themeColor = !empty($this->organization->theme_color)
            ? $this->organization->theme_color : '#2563eb';
        $this->template->selectedDate = $this->selectedDate;

        // 1. Vygenerování 14 dnů
        $dates = [];
        $now = new DateTime();
        for ($i = 0; $i < 14; $i++) {
            $d = (clone $now)->modify("+$i days");
            $dates[] = [
                'full' => $d->format('Y-m-d'),
                'dayNum' => $d->format('d'),
                'dayName' => $d->format('D'),
                'isToday' => $i === 0,
            ];
        }
        $this->template->dateList = $dates;

        // 2. Logika pro postranní panel (hodiny)
        $bookingFields = $this->organizationsFacade->getOpeningHours($this->orgId ?? 0);
        $sidebarHours = [];
        $weekDays = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

        foreach ($weekDays as $day) {
            $slots = $bookingFields[$day] ?? [];
            if ($slots !== []) {
                $starts = array_column($slots, 'start');
                $ends = array_column($slots, 'end');
                array_multisort($starts, SORT_ASC, $slots);

                $sidebarHours[$day] = [
                    'isOpen' => true,
                    'start' => min($starts),
                    'end' => max($ends)
                ];
            } else {
                $sidebarHours[$day] = ['isOpen' => false];
            }
        }
        $this->template->sidebarHours = $sidebarHours;

        // 3. Logika pro časy v daný den
        $slotsData = [];
        if ($this->selectedDate) {
            try {
                $dateObj = DateTime::from($this->selectedDate);
                $dayName = strtolower($dateObj->format('l'));

                $possibleSlots = $bookingFields[$dayName] ?? [];

                $existingReservations = $this->reservationsFacade->getValidByOrganizationAndDate(
                    $this->orgId ?? 0,
                    $dateObj->format('Y-m-d')
                );

                foreach ($possibleSlots as $slot) {
                    $isTaken = false;
                    $slotStart = $slot['start'];

                    foreach ($existingReservations as $res) {
                        if (
                            !$res->start_time instanceof \DateTimeInterface
                            || !$res->end_time instanceof \DateTimeInterface
                        ) {
                            continue;
                        }

                        $resStart = $res->start_time->format('H:i');
                        $resEnd = $res->end_time->format('H:i');

                        if ($slotStart >= $resStart && $slotStart < $resEnd) {
                            $isTaken = true;
                            break;
                        }
                    }

                    $slotsData[] = [
                        'time' => $slotStart,
                        'isTaken' => $isTaken
                    ];
                }
            } catch (\Exception $e) {
                return;
            }
        }
        $this->template->slotsData = $slotsData;
    }

    // --- NETTE AJAX SIGNAL ---
    public function handleSelectDate(string $date): void
    {
        $this->selectedDate = $date;

        if ($this->isAjax()) {
            $this->redrawControl('dateCards');
            $this->redrawControl('timeSlots');
        } else {
            $this->redirect('this');
        }
    }

    /**
     * @param array<string, mixed> $values
     */
    public function processReservation(Form $form, array $values): void
    {
        $selectedSlotsStr = (string) $this->getHttpRequest()->getPost('selected_slots');
        $selectedTimes = array_filter(array_map('trim', explode(',', $selectedSlotsStr)));

        $dateStr = (string) $this->getHttpRequest()->getPost('date');

        if (!$dateStr) {
            $form->addError('Nejprve vyberte datum rezervace.');
            return;
        }
        if (count($selectedTimes) === 0) {
            $form->addError('Vyberte prosím termín.');
            return;
        }
        if (count($selectedTimes) > 3) {
            $form->addError('Můžete vybrat maximálně 3 bloky.');
            return;
        }

        usort($selectedTimes, fn($a, $b) => strtotime($a) <=> strtotime($b));

        try {
            $dateObj = Nette\Utils\DateTime::from($dateStr);
        } catch (\Exception $e) {
            $form->addError('Neplatný formát data.');
            return;
        }

        $dayName = strtolower($dateObj->format('l'));
        $bookingFields = $this->organizationsFacade->getOpeningHours($this->orgId ?? 0);
        $daySlots = $bookingFields[$dayName] ?? [];

        $slotMap = [];
        foreach ($daySlots as $s) {
            if (isset($s['start']) && isset($s['end'])) {
                $slotMap[$s['start']] = $s['end'];
            }
        }

        $startTimeStr = $selectedTimes[array_key_first($selectedTimes)];
        $lastTimeStr = end($selectedTimes);

        if (!isset($slotMap[$lastTimeStr])) {
            $form->addError("Vybrán neplatný časový blok.");
            return;
        }

        $finalEndTimeStr = $slotMap[$lastTimeStr];

        $org = $this->organizationsFacade->getById($this->orgId ?? 0);
        $initialStatus = ($org && $org->auto_approve_reservations) ? 'approved' : 'pending';

        try {
            $newReservation = $this->reservationsFacade->create([
                'organization_id' => $this->orgId,
                'user_id' => $this->getUser()->isLoggedIn() ? $this->getUser()->getId() : null,
                'customer_name' => (string) $values['customer_name'],
                'customer_email' => (string) $values['customer_email'],
                'customer_phone' => (string) $values['customer_phone'],
                'people_count' => (int) $values['people_count'],
                'note' => is_scalar($values['note'] ?? null) ? (string) $values['note'] : null,
                'start_time' => Nette\Utils\DateTime::from($dateStr . ' ' . $startTimeStr),
                'end_time' => Nette\Utils\DateTime::from($dateStr . ' ' . $finalEndTimeStr),
                'status' => $initialStatus,
            ]);

            // Oprava chyby: PHPStan ví, že create() vrací ActiveRow.
            // Proto se ptáme už jen na to, zda existuje organizace.
            try {
                if ($org) {
                    $this->reservationMailer->sendCreationToCustomer($newReservation, $org);

                    $managerEmail = $this->organizationsFacade->getManagerEmail((int) $org->manager_id);
                    if ($managerEmail) {
                        $this->reservationMailer->sendCreationToManager($newReservation, $org, $managerEmail);
                    }
                }

                $this->flashMessage('Rezervace byla úspěšně vytvořena!', 'success');
                $this->selectedDate = null;
                $this->redirect('this');
            } catch (\Exception $e) {
                //$form->addError('Rezervace byla vytvořena, ale došlo k chybě při odesílání emailu.');
            }
        } catch (Nette\Application\AbortException $e) {
            //throw $e;
        } catch (\Exception $e) {
            //$form->addError('Chyba při zpracování rezervace: ' . '');
            //bdump($e->getCode());
        }
    }

    protected function createComponentReservationForm(): Form
    {
        $form = new Form();

        $form->addText('customer_name', 'Jméno a příjmení')
            ->setRequired('Vyplňte prosím své jméno.');

        $form->addEmail('customer_email', 'E-mail')
            ->setRequired('Zadejte platný email.');

        $form->addText('customer_phone', 'Telefon')
            ->setRequired('Zadejte prosím své telefonní číslo.');

        $form->addInteger('people_count', 'Počet osob')
            ->setDefaultValue(1)
            ->setRequired('Zadejte prosím počet osob.')
            ->addRule($form::MIN, 'Počet osob musí být alespoň %d.', 1);

        $form->addTextArea('note', 'Poznámka (volitelné)')
            ->setNullable();

        // Oprava chyby s vlastnostmi IIdentity:
        // Použijeme SimpleIdentity a vytáhneme data pomocí getData()
        if ($this->getUser()->isLoggedIn()) {
            $identity = $this->getUser()->getIdentity();
            if ($identity instanceof \Nette\Security\SimpleIdentity) {
                $data = $identity->getData();

                $firstName = is_scalar($data['first_name'] ?? '') ? (string) $data['first_name'] : '';
                $lastName = is_scalar($data['last_name'] ?? '') ? (string) $data['last_name'] : '';
                $nameFallback = trim($firstName . ' ' . $lastName);

                $form->setDefaults([
                    'customer_name' => is_scalar($data['name'] ?? null) ? $data['name'] : $nameFallback,
                    'customer_email' => is_scalar($data['email'] ?? null) ? $data['email'] : '',
                    'customer_phone' => is_scalar($data['phone'] ?? null) ? $data['phone'] : '',
                ]);
            }
        }

        $form->addSubmit('submit', 'Potvrdit rezervaci');
        $form->onSuccess[] = [$this, 'processReservation'];
        return $form;
    }
}
