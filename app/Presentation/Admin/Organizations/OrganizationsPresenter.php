<?php

declare(strict_types=1);

namespace App\Presentation\Admin\Organizations;

use App\Presentation\Accessory\RequireAdminRole;
use App\Presentation\Accessory\RequireLoggedUser;
use Nette;
use App\Model\OrganizationsFacade;
use App\Model\UserFacade;
use Nette\Application\UI\Form;
use Nette\Database\Table\ActiveRow;
use Nette\Utils\Strings;

final class OrganizationsPresenter extends Nette\Application\UI\Presenter
{
    use RequireLoggedUser;
    use RequireAdminRole;

    private ?int $id = null;

    public function __construct(
        private OrganizationsFacade $organizations,
        private UserFacade $users
    ) {
        parent::__construct();
    }

    public function renderDefault(): void
    {
        $this->template->organizations = $this->organizations->getAll();
    }

    public function actionEdit(?int $id = null): void
    {
        $this->id = $id;

        if ($this->id !== null) {
            /** @var ActiveRow|null $org */
            $org = $this->organizations->getById($this->id);
            if (!$org) {
                $this->flashMessage('Organizace nebyla nalezena.', 'error');
                $this->redirect('default');
            }

            $data = $org->toArray();
            $data['primary_color'] = !empty($org->theme_color)
                ? (string) $org->theme_color : '#2563eb';

            // Předvyplnění formuláře
            $this['organizationForm']->setDefaults($data);
        }
    }

    public function renderEdit(): void
    {
        $this->template->id = $this->id;
    }

    protected function createComponentOrganizationForm(): Form
    {
        $form = new Form();

        $form->addText('name', 'Název')
            ->setRequired('Zadejte prosím název organizace.');

        // V administraci chceme rovnou vyplnit vše potřebné pro novou DB
        $form->addEmail('email', 'E-mail')
            ->setNullable();

        $form->addText('phone', 'Telefon')
            ->setNullable();

        $form->addTextArea('description', 'Popis (volitelné)')
            ->setNullable();

        $form->addText('slug', 'URL adresa (Slug)')
            ->setNullable();

        $form->addText('theme_color', 'Barva tématu')
            ->setHtmlType('color')
            ->setDefaultValue('#2563eb');

        // Automatické schvalování
        $form->addCheckbox('auto_approve_reservations', 'Automaticky schvalovat rezervace');

        // Manažer Dropdown
        $managers = $this->users->getManagersPairs();
        $form->addSelect('manager_id', 'Odpovědný manažer', $managers)
            ->setPrompt('Vyberte manažera')
            ->setRequired('Vyberte prosím manažera, který bude organizaci spravovat.');

        $form->addSubmit('save', 'Uložit organizaci');
        $form->onSuccess[] = [$this, 'organizationFormSucceeded'];

        return $form;
    }

    /**
     * @param array<string, mixed> $values
     */
    public function organizationFormSucceeded(Form $form, array $values): void
    {
        // 1. Zajištění bezpečného slugu pro URL
        $slug = is_scalar($values['slug'] ?? null) && $values['slug'] !== ''
            ? (string) $values['slug']
            : (string) $values['name'];

        $safeSlug = Strings::webalize($slug);

        $data = [
            'name' => (string) $values['name'],
            'email' => is_scalar($values['email'] ?? null) ? (string) $values['email'] : null,
            'phone' => is_scalar($values['phone'] ?? null) ? (string) $values['phone'] : null,
            'description' => is_scalar($values['description'] ?? null) ? (string) $values['description'] : null,
            'slug' => $safeSlug,
            'theme_color' => is_scalar($values['theme_color'] ?? null) ? (string) $values['theme_color'] : '#2563eb',
            'auto_approve_reservations' => !empty($values['auto_approve_reservations']) ? 1 : 0,
            'manager_id' => (int) $values['manager_id'],
        ];

        try {
            $this->organizations->save($data, $this->id);

            if ($this->id) {
                $this->flashMessage('Organizace byla úspěšně upravena.', 'success');
            } else {
                $this->flashMessage('Organizace byla úspěšně vytvořena.', 'success');
            }

            $this->redirect('default');
        } catch (Nette\Application\AbortException $e) {
            throw $e;
        } catch (\Exception $e) {
            $form->addError('Chyba při ukládání organizace: ' . '');
        }
    }

    public function handleDelete(int $id): void
    {
        try {
            $this->organizations->delete($id);
            $this->flashMessage('Organizace byla úspěšně smazána.', 'success');
        } catch (Nette\Application\AbortException $e) {
            throw $e;
        } catch (\Exception $e) {
            $this->flashMessage('Organizaci nelze smazat, pravděpodobně obsahuje rezervace.', 'error');
        }

        $this->redirect('this');
    }
}
