<?php

declare(strict_types=1);

namespace App\Model;

use Nette\Application\LinkGenerator;
use Nette\Mail\Mailer;
use Nette\Mail\Message;
use Nette\Database\Table\ActiveRow;
use Latte\Engine;

class ReservationMailer
{
    private string $senderEmail = 'avalopez@email.cz'; // Změňte na svůj reálný odesílací e-mail

    public function __construct(
        private Mailer $mailer,
        private LinkGenerator $linkGenerator
    ) {
    }

    /**
     * 1. E-mail pro ZÁKAZNÍKA: Potvrzení o vytvoření rezervace
     */
    public function sendCreationToCustomer(ActiveRow $reservation, ActiveRow $organization): void
    {
        if (empty($reservation->customer_email)) {
            return;
        }

        $latte = new Engine();
        $statusText = $reservation->status === 'approved' ? 'Schváleno' : 'Čeká na schválení';

        $html = $latte->renderToString(__DIR__ . '/../Mail/customer_created.latte', [
            'reservation' => $reservation,
            'organization' => $organization,
            'statusText' => $statusText
        ]);

        $mail = new Message();
        $mail->setFrom($this->senderEmail, $organization->name)
            ->addTo($reservation->customer_email)
            ->setSubject('Vaše rezervace: ' . $organization->name)
            ->setHtmlBody($html);

        try {
            $this->mailer->send($mail);
        } catch (\Exception $e) {
            $this->flashMessage('Rezervace byla vytvořena, ale nepodařilo se odeslat e-mail zákazníkovi', 'error');
        }
    }

    /**
     * 1. E-mail pro MANAŽERA: Upozornění na novou rezervaci
     */
    public function sendCreationToManager(ActiveRow $reservation, ActiveRow $organization, string $managerEmail): void
    {
        $latte = new Engine();

        // Vygenerování absolutního odkazu do administrace manažera
        // UPRAVTE NÁZEV PRESENTERU podle vašeho (např. 'Dashboard:default' nebo 'Manager:Reservation:default')

        $manageLink = $this->linkGenerator->link(':Manager:Dashboard:default');

        $html = $latte->renderToString(__DIR__ . '/../Mail/manager_created.latte', [
            'reservation' => $reservation,
            'organization' => $organization,
            'manageLink' => $manageLink
        ]);

        $mail = new Message();
        $mail->setFrom($this->senderEmail, 'Systém rezervací')
            ->addTo($managerEmail)
            ->setSubject('Nová rezervace - ' . $organization->name)
            ->setHtmlBody($html);

        try {
            $this->mailer->send($mail);
        } catch (\Exception $e) {
            $this->flashMessage(
                'Rezervace byla vytvořena, ale nepodařilo se odeslat e-mail zákazníkovi: ' . '',
                'error'
            );
        }
    }

    /**
     * 2. E-mail pro ZÁKAZNÍKA: Změna stavu (schváleno / zamítnuto)
     */
    public function sendStatusChangeToCustomer(ActiveRow $reservation, ActiveRow $organization): void
    {
        if (empty($reservation->customer_email)) {
            return;
        }

        $latte = new Engine();

        $czStatuses = [
            'pending' => 'Čeká na schválení',
            'approved' => 'Schválena',
            'cancelled' => 'Zrušena/Zamítnuta'
        ];
        $statusText = $czStatuses[$reservation->status] ?? $reservation->status;

        $html = $latte->renderToString(__DIR__ . '/../Mail/customer_status.latte', [
            'reservation' => $reservation,
            'organization' => $organization,
            'statusText' => $statusText
        ]);

        $mail = new Message();
        $mail->setFrom($this->senderEmail, $organization->name)
            ->addTo($reservation->customer_email)
            ->setSubject('Aktualizace stavu rezervace - ' . $organization->name)
            ->setHtmlBody($html);

        try {
            $this->mailer->send($mail);
        } catch (\Exception $e) {
            $this->flashMessage(
                'Rezervace byla vytvořena, ale nepodařilo se odeslat e-mail zákazníkovi: ' . '',
                'error'
            );
        }
    }
}
