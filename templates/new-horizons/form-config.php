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
    'accent_color' => '#792bc5',
    'notification_subject' => 'New launch signup',
    'site_title' => 'New Horizons — A new creation',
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
            'id' => 'email',
            'type' => 'email',
            'label' => 'Email address',
            'placeholder' => 'Email address',
            'options' => [

            ],
            'required' => true,
            'maxLength' => 254
        ],
        [
            'id' => 'name',
            'type' => 'text',
            'label' => 'Full name',
            'placeholder' => 'Your name',
            'options' => [

            ],
            'required' => true,
            'maxLength' => 250
        ],
        [
            'id' => 'phone',
            'type' => 'tel',
            'label' => 'Phone number',
            'placeholder' => 'Your phone number',
            'options' => [

            ],
            'required' => false,
            'maxLength' => 60
        ]
    ]
];
