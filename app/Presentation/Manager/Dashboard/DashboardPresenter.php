<?php

declare(strict_types=1);

namespace App\Presentation\Manager\Dashboard;

use App\Presentation\Accessory\RequireLoggedUser;
use App\Presentation\Accessory\RequireManagerRole;
use Nette;
use App\Model\OrganizationsFacade;

final class DashboardPresenter extends Nette\Application\UI\Presenter
{
    use RequireLoggedUser;
    use RequireManagerRole;

    public function __construct(
        private OrganizationsFacade $organizationFacade
    ) {
        parent::__construct();
    }

    protected function startup(): void
    {
        parent::startup();

        // Zabezpečení - sem smí jen přihlášený uživatel s rolí manager nebo admin
        if (!$this->getUser()->isLoggedIn()) {
            $this->redirect(':Front:Sign:in');
        }

        if (!$this->getUser()->isInRole('manager') && !$this->getUser()->isInRole('admin')) {
            $this->flashMessage('Nemáte oprávnění k přístupu do této sekce.', 'error');
            $this->redirect(':Front:Home:default');
        }
    }

    public function renderDefault(): void
    {
        $managerId = (int) $this->getUser()->getId();

        // Získáme organizace pro aktuálního manažera čistě přes Fasádu
        $this->template->organizations = $this->organizationFacade->getOrganizationsByManager($managerId);
    }
}
