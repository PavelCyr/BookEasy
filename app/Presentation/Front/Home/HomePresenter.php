<?php

namespace App\Presentation\Front\Home;

use App\Model\ReservationsFacade;
use App\Presentation\Accessory\PublicConsts;
use Nette;

final class HomePresenter extends Nette\Application\UI\Presenter
{
    public function __construct(
        private ReservationsFacade $reservationsFacade
    ) {
    }

    public function renderDefault(): void
    {
        $this->setView('home');
        $this->template->resCount = $this->countTodaysReservations();
        $this->template->orgCount = $this->countOrganizations();
        $this->template->domain = PublicConsts::DOMAIN;
    }

    public function countTodaysReservations(): int
    {
        return $this->reservationsFacade->countTodaysReservations();
    }

    public function countOrganizations(): int
    {
        return $this->reservationsFacade->countOrganizations();
    }
}
