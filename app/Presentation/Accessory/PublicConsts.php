<?php

//presenter for public constants
declare(strict_types=1);

namespace App\Presentation\Accessory;

final class PublicConsts
{
    public const DOMAIN = 'bookeasy.fun';
    public const SUPPORT_EMAIL = 'support@bookeasy.com';

    public const PROJECT_NAME = 'BookEasy';

    // Kontaktní údaje
    public const CONTACT_EMAIL = 'podpora@bookeasy.cz';
    public const CONTACT_PHONE = '+420 123 456 789';

    // Sídlo / Adresa
    public const ADDRESS_STREET = 'Studentská 123/4';
    public const ADDRESS_CITY = '110 00 Praha 1';
    public const ADDRESS_COUNTRY = 'Česká republika';

    // Firemní údaje (volitelné, pro formálnost)
    public const COMPANY_NAME = 'BookEasy (Studentský projekt)';
    public const COMPANY_ID = 'IČO: 12345678';
}
