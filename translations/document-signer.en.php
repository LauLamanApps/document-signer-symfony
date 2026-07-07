<?php

declare(strict_types=1);

/**
 * Human-readable labels for ValidSign and DocuSign webhook events (English).
 *
 * Symfony flattens this nested array to `events.<provider>.<token>` keys, which
 * is what {@see \LauLamanApps\DocumentSigner\Symfony\Translation\EventTranslator}
 * looks up (`events.validsign.PACKAGE_COMPLETE`, `events.docusign.envelope-completed`).
 */

return [
    'events' => [
        'validsign' => [
            'DOCUMENT_VIEWED'            => 'Document viewed',
            'DOCUMENT_SIGNED'           => 'Document signed',
            'EMAIL_BOUNCE'              => 'Notification email bounced',
            'KBA_FAILURE'               => 'Knowledge-based authentication failed',
            'PACKAGE_ACTIVATE'          => 'Package activated',
            'PACKAGE_ARCHIVE'           => 'Package archived',
            'PACKAGE_ATTACHMENT'        => 'Attachment uploaded',
            'PACKAGE_COMPLETE'          => 'Package complete',
            'PACKAGE_CREATE'            => 'Package created',
            'PACKAGE_DEACTIVATE'        => 'Package deactivated',
            'PACKAGE_DECLINE'           => 'Signer declined the package',
            'PACKAGE_DELETE'            => 'Package deleted',
            'PACKAGE_EXPIRE'            => 'Package expired',
            'PACKAGE_OPT_OUT'           => 'Signer opted out of the package',
            'PACKAGE_READY_FOR_COMPLETE' => 'Package awaiting final completion',
            'PACKAGE_RESTORE'           => 'Package restored',
            'PACKAGE_TRASH'             => 'Package moved to trash',
            'ROLE_REASSIGN'             => 'Role reassigned',
            'SIGNER_COMPLETE'           => 'Signer finished signing',
            'SIGNER_LOCKED'             => 'Signer locked out',
            'TEMPLATE_CREATE'           => 'Template created',
        ],
        'docusign' => [
            'envelope-created'          => 'Envelope created',
            'envelope-sent'             => 'Envelope sent',
            'envelope-resent'           => 'Envelope resent',
            'envelope-delivered'        => 'Envelope opened',
            'envelope-completed'        => 'Envelope completed',
            'envelope-declined'         => 'Recipient declined the envelope',
            'envelope-voided'           => 'Envelope voided',
            'envelope-corrected'        => 'Envelope corrected',
            'envelope-purge'            => 'Envelope purged',
            'recipient-sent'            => 'Sent to recipient',
            'recipient-resent'          => 'Resent to recipient',
            'recipient-delivered'       => 'Recipient opened the envelope',
            'recipient-completed'       => 'Recipient finished signing',
            'recipient-declined'        => 'Recipient declined to sign',
            'recipient-authenticationfailed' => 'Recipient authentication failed',
            'recipient-autoresponded'   => 'Recipient email auto-responded',
            'recipient-finish-later'    => 'Recipient chose to finish later',
            'recipient-delegate'        => 'Recipient delegated signing',
            'recipient-reassign'        => 'Recipient reassigned',
        ],
    ],
];
