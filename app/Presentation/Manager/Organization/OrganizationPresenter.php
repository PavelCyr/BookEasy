<?php

declare(strict_types=1);

namespace App\Presentation\Manager\Organization;

use App\Model\OrganizationsFacade;
use App\Presentation\Accessory\PublicConsts;
use App\Presentation\Accessory\RequireLoggedUser;
use App\Presentation\Accessory\RequireManagerRole;
use Nette;
use Nette\Application\UI\Form;
use Nette\Database\Table\ActiveRow;
use Nette\Utils\Strings;

final class OrganizationPresenter extends Nette\Application\UI\Presenter
{
    use RequireLoggedUser;
    use RequireManagerRole;

    /** @persistent */
    public ?int $id = null;

    private const DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    /** @var array<string, array<int, array<string, string>>> */
    private array $bookingStructure = [];

    public function __construct(
        private OrganizationsFacade $organizationFacade,
    ) {
        parent::__construct();
    }

    public function startup(): void
    {
        parent::startup();

        // Bezpečnostní pojistka pro celou sekci
        if (!$this->getUser()->isLoggedIn()) {
            $this->redirect(':Front:Sign:in');
        }
        if (!$this->getUser()->isInRole('manager') && !$this->getUser()->isInRole('admin')) {
            $this->flashMessage('Do této sekce nemáte přístup.', 'error');
            $this->redirect(':Front:Home:default');
        }

        // Vytvoření prázdné struktury otevírací doby pro bezpečné renderování
        foreach (self::DAYS as $day) {
            $this->bookingStructure[$day] = [];
        }
    }

    public function actionEdit(?int $id = null): void
    {
        $this->id = $id ?? $this->id;

        if ($this->id) {
            /** @var ActiveRow|null $organization */
            $organization = $this->organizationFacade->getById($this->id);
            if (!$organization) {
                $this->flashMessage('Organizace nebyla nalezena.', 'error');
                $this->redirect('Dashboard:default');
            }

            // jestli owner organizace neni prihlaseny user a neni admin, nema pristup
            if ($organization->manager_id !== $this->getUser()->getId() && !$this->getUser()->isInRole('admin')) {
                $this->flashMessage('K úpravě této organizace nemáte oprávnění.', 'error');
                $this->redirect('Dashboard:default');
            }

            // Kontrola oprávnění manažera k úpravě cizí organizace
            if ($organization->manager_id !== $this->getUser()->getId() && !$this->getUser()->isInRole('admin')) {
                $this->flashMessage('K úpravě této organizace nemáte oprávnění.', 'error');
                $this->redirect('Dashboard:default');
            }

            $data = $organization->toArray();
            $data['primary_color'] = !empty($organization->theme_color)
                ? (string) $organization->theme_color : '#2563eb';

            // Načtení hodin přes Fasádu
            $savedFields = $this->organizationFacade->getOpeningHours($this->id);
            foreach (self::DAYS as $day) {
                if (!empty($savedFields[$day])) {
                    $this->bookingStructure[$day] = $savedFields[$day];
                }
            }

            $this['organizationForm']->setDefaults($data);
        }
    }

    public function renderEdit(): void
    {
        $this->template->id = $this->id;
        $this->template->weekDays = self::DAYS;
        $this->template->bookingStructure = $this->bookingStructure;
    }

    public function renderCreate(): void
    {
        $this->template->domain = PublicConsts::DOMAIN;
    }

    protected function createComponentOrganizationForm(): Form
    {
        $form = new Form();

        $form->addText('name', 'Název:')->setRequired('Zadejte prosím název organizace.');
        $form->addEmail('email', 'E-mail:')->setNullable();
        $form->addText('phone', 'Telefon:')->setNullable();
        $form->addTextArea('description', 'Popis:')->setNullable();
        $form->addText('slug', 'URL odkaz (Slug):')->setNullable();
        $form->addText('primary_color', 'Hlavní barva:')->setHtmlType('color')->setDefaultValue('#2563eb');
        $form->addCheckbox('auto_approve_reservations', 'Automaticky schvalovat nové rezervace');

        $form->addSubmit('send', 'Uložit organizaci');
        $form->onSuccess[] = [$this, 'organizationFormSucceeded'];

        return $form;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function organizationFormSucceeded(Form $form, array $data): void
    {
        // Kontrola unikátnosti slugu pro novou organizaci
        if (empty($this->id) && !empty($data['slug'])) {
            $existing = $this->organizationFacade->getBySlug((string) $data['slug']);
            if ($existing) {
                $form->addError('Zadaný URL odkaz již používá jiná organizace. Zvolte prosím jiný.');
                return;
            }
        }

        // Extrakce časů z POSTu pro dynamické řádky
        $post = $this->getHttpRequest()->getPost();
        $rawBooking = (is_array($post) && isset($post['booking_fields'])) ? $post['booking_fields'] : [];
        $cleanBooking = [];

        foreach (self::DAYS as $day) {
            $cleanBooking[$day] = [];
            if (is_array($rawBooking) && !empty($rawBooking[$day]) && is_array($rawBooking[$day])) {
                foreach ($rawBooking[$day] as $slot) {
                    if (!is_array($slot)) {
                        continue;
                    }

                    $start = is_scalar($slot['start'] ?? null) ? (string) $slot['start'] : '';
                    $end = is_scalar($slot['end'] ?? null) ? (string) $slot['end'] : '';

                    if ($start !== '' && $end !== '') {
                        $cleanBooking[$day][] = ['start' => $start, 'end' => $end];
                    }
                }
                // Seřazení chronologicky
                usort($cleanBooking[$day], fn($a, $b) => strcmp((string) $a['start'], (string) $b['start']));
            }
        }

        // Příprava dat pro uložení přes Fasádu
        $slug = is_scalar($data['slug'] ?? null) ? (string) $data['slug'] : (string) $data['name'];

        $saveData = [
            'name' => (string) $data['name'],
            'email' => is_scalar($data['email'] ?? null) ? (string) $data['email'] : null,
            'phone' => is_scalar($data['phone'] ?? null) ? (string) $data['phone'] : null,
            'manager_id' => $this->getUser()->getId(),
            'description' => is_scalar($data['description'] ?? null) ? (string) $data['description'] : null,
            'slug' => Strings::webalize($slug),
            'theme_color' => is_scalar($data['primary_color'] ?? null) ? (string) $data['primary_color'] : '#2563eb',
            'auto_approve_reservations' => !empty($data['auto_approve_reservations']) ? 1 : 0
        ];

        try {
            // Uložení organizace
            $orgId = $this->organizationFacade->save($saveData, $this->id);
            $this->id = $orgId; // Zajištění ID při vytvoření nové

            // Uložení otevírací doby
            $this->organizationFacade->saveOpeningHours($this->id, $cleanBooking);

            $this->flashMessage('Nastavení organizace bylo úspěšně uloženo.', 'success');
            $this->redirect('Organization:edit', ['id' => $this->id]);
        } catch (Nette\Application\AbortException $e) {
            throw $e;
        } catch (\Exception $e) {
            $form->addError('Nepodařilo se uložit organizaci: ' . '');
        }
    }

    public function renderDetails(int $id): void
    {
        $org = $this->organizationFacade->getById($id);

        // jestli prihlaseny user neni owner organizace a neni admin, nema pristup
        if ($org->manager_id !== $this->getUser()->getId() && !$this->getUser()->isInRole('admin')) {
            $this->flashMessage('K této organizaci nemáte oprávnění.', 'error');
            $this->redirect('Dashboard:default');
        }

        $this->template->domain = PublicConsts::DOMAIN;

        if (!$org) {
            $this->flashMessage('Organizace nebyla nalezena.', 'error');
            $this->redirect('Dashboard:default');
        }

        $this->template->organization = $org;
    }

    public function handleDelete(int $id): void
    {
        $managerId = (int) $this->getUser()->getId();
        $organization = $this->organizationFacade->getById($id);

        if (!$organization) {
            $this->flashMessage('Organizace nebyla nalezena.', 'error');
            $this->redirect('Dashboard:default');
        }

        if ($organization->manager_id !== $managerId && !$this->getUser()->isInRole('admin')) {
            $this->flashMessage('K odstranění této organizace nemáte oprávnění.', 'error');
            $this->redirect('Dashboard:default');
        }

        try {
            $this->organizationFacade->delete($id);
            $this->flashMessage('Organizace byla úspěšně smazána.', 'success');
        } catch (Nette\Application\AbortException $e) {
            throw $e;
        } catch (\Exception $e) {
            $this->flashMessage('Organizaci nelze smazat, pravděpodobně obsahuje existující rezervace.', 'error');
        }

        $this->redirect('Dashboard:default');
    }
}
