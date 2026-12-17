<?php
/** Private form configuration. Recipient details & secret keys are not included in HTML or JS. */
declare(strict_types=1);
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}
return [
    'notify_enabled' => true,
    'recipient_email' => '',
    'sender_email' => '',
    'email_transport' => 'smtp',
    'smtp' => [
        'host' => '',
        'port' => 587,
        'encryption' => 'starttls',
        'auth' => true,
        'username' => '',
        'password' => ''
    ],
    'captcha' => [
        'provider' => 'none',
        'site_key' => '',
        'secret_key' => ''
    ],
    'referral_base' => 124,
    'social_proof_enabled' => false,
    'social_proof_start' => 0,
    'welcome_email' => [
        'enabled' => false,
        'subject' => 'You\'re on the list! Here is your VIP access',
        'heading' => 'You\'re officially on the list',
        'body' => 'Thank you for joining early. Save this email for your launch perks and priority invitation.'
    ],
    'incentive' => [
        'mode' => 'none',
        'code' => 'FOUNDER20',
        'url' => '',
        'cta_label' => 'Claim early-access perk'
    ],
    'referral_enabled' => false,
    'accent_color' => '#19191e',
    'notification_subject' => 'New launch signup',
    'site_title' => 'Vector Labs — Coming soon',
    'consent_required' => false,
    'consent_text' => 'I agree to receive launch updates.',
    'consent' => [
        'required' => false,
        'text' => 'I agree to receive launch updates.',
        'privacy_title' => 'Privacy Policy',
        'privacy_link' => '',
        'terms_title' => 'Terms of Service',
        'terms_link' => '',
        'doc_version' => ''
    ],
    'fields' => [
        [
            'id' => 'name',
            'type' => 'text',
            'label' => 'Your name',
            'placeholder' => 'Your name',
            'options' => [

            ],
            'required' => true,
            'maxLength' => 250
        ],
        [
            'id' => 'email',
            'type' => 'email',
            'label' => 'Email address',
            'placeholder' => 'Email address',
            'options' => [

            ],
            'required' => true,
            'maxLength' => 254
        ]
    ]
];
