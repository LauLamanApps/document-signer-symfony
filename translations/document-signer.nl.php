<?php

declare(strict_types=1);

/**
 * Nederlandse labels voor ValidSign- en DocuSign-webhookgebeurtenissen.
 *
 * Symfony maakt van deze geneste array platte sleutels `events.<provider>.<token>`.
 */

return [
    'events' => [
        'validsign' => [
            'DOCUMENT_VIEWED'           => 'Document bekeken',
            'DOCUMENT_SIGNED'           => 'Document ondertekend',
            'EMAIL_BOUNCE'              => 'Notificatie-e-mail teruggekomen',
            'KBA_FAILURE'               => 'Kennisverificatie mislukt',
            'PACKAGE_ACTIVATE'          => 'Pakket geactiveerd',
            'PACKAGE_ARCHIVE'           => 'Pakket gearchiveerd',
            'PACKAGE_ATTACHMENT'        => 'Bijlage geüpload',
            'PACKAGE_COMPLETE'          => 'Pakket voltooid',
            'PACKAGE_CREATE'            => 'Pakket aangemaakt',
            'PACKAGE_DEACTIVATE'        => 'Pakket gedeactiveerd',
            'PACKAGE_DECLINE'           => 'Ondertekenaar heeft het pakket geweigerd',
            'PACKAGE_DELETE'            => 'Pakket verwijderd',
            'PACKAGE_EXPIRE'            => 'Pakket verlopen',
            'PACKAGE_OPT_OUT'           => 'Ondertekenaar heeft zich afgemeld',
            'PACKAGE_READY_FOR_COMPLETE' => 'Pakket wacht op laatste voltooiing',
            'PACKAGE_RESTORE'           => 'Pakket hersteld',
            'PACKAGE_TRASH'             => 'Pakket naar prullenbak verplaatst',
            'ROLE_REASSIGN'             => 'Rol opnieuw toegewezen',
            'SIGNER_COMPLETE'           => 'Ondertekenaar heeft ondertekend',
            'SIGNER_LOCKED'             => 'Ondertekenaar geblokkeerd',
            'TEMPLATE_CREATE'           => 'Sjabloon aangemaakt',
        ],
        'docusign' => [
            'envelope-created'          => 'Envelop aangemaakt',
            'envelope-sent'             => 'Envelop verzonden',
            'envelope-resent'           => 'Envelop opnieuw verzonden',
            'envelope-delivered'        => 'Envelop geopend',
            'envelope-completed'        => 'Envelop voltooid',
            'envelope-declined'         => 'Ontvanger heeft de envelop geweigerd',
            'envelope-voided'           => 'Envelop geannuleerd',
            'envelope-corrected'        => 'Envelop gecorrigeerd',
            'envelope-purge'            => 'Envelop gewist',
            'recipient-sent'            => 'Naar ontvanger verzonden',
            'recipient-resent'          => 'Opnieuw naar ontvanger verzonden',
            'recipient-delivered'       => 'Ontvanger heeft de envelop geopend',
            'recipient-completed'       => 'Ontvanger heeft ondertekend',
            'recipient-declined'        => 'Ontvanger heeft geweigerd te ondertekenen',
            'recipient-authenticationfailed' => 'Authenticatie van ontvanger mislukt',
            'recipient-autoresponded'   => 'E-mail van ontvanger gaf automatisch antwoord',
            'recipient-finish-later'    => 'Ontvanger gaat later verder',
            'recipient-delegate'        => 'Ontvanger heeft ondertekening gedelegeerd',
            'recipient-reassign'        => 'Ontvanger opnieuw toegewezen',
        ],
    ],
];
