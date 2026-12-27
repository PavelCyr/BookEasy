<?php

declare(strict_types=1);

namespace App\Presentation\Front\Legal;

use App\Presentation\Accessory\PublicConsts;
use Nette;
use Nette\Application\Attributes\Persistent;
use Nette\Application\UI\Presenter;

/**
 * Presenter for displaying legal documents such as GDPR, Terms of Service and Privacy Policy.
 *
 * @property string $backlink Stores the previous page hash to redirect back after successful login.
 */
final class LegalPresenter extends Presenter
{
    /**
     * Stores the previous page hash to redirect back after successful login.
     *
     * @var string
     */
    #[Persistent]
    public string $backlink = '';

    public function renderGdpr(): void
    {
        $this->setView('gdpr');
    }

    public function renderTermsOfService(): void
    {
        $this->setView('termsOfService');
    }

    public function renderPrivacyPolicy(): void
    {
        $this->setView('privacyPolicy');
        $this->template->supportMail = PublicConsts::SUPPORT_EMAIL;
    }
}
