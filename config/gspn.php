<?php

/*
|--------------------------------------------------------------------------
| GSPN application settings
|--------------------------------------------------------------------------
|
| Project-specific configuration for the Global Scholars & Professionals
| Network. See docs/GSPN-SPEC.md for the reasoning behind each value.
|
*/

return [

    'name' => 'Adamawa PTDF Scholars and Professionals',

    'short_name' => 'APSP',

    'tagline' => 'Connecting Minds, Expertise and Opportunities',

    // Inbox that receives contact-form enquiries and admin alerts
    'admin_inbox' => env('GSPN_ADMIN_INBOX'),

    // Legal owner of the network, named as data controller in the privacy policy (open item #2 in the spec)
    'data_controller' => env('GSPN_DATA_CONTROLLER', '[Adamawa PTDF legal owner name]'),

    // Address for privacy requests shown on /privacy
    'privacy_email' => env('GSPN_PRIVACY_EMAIL', env('GSPN_ADMIN_INBOX', 'privacy@example.com')),

    // Disk for member uploads (certificates, photos): "local" in dev, "r2" in production
    'files_disk' => env('GSPN_FILES_DISK', 'local'),

    // Privacy policy version stored with every consent record
    'policy_version' => env('GSPN_POLICY_VERSION', '2026-12-01'),

    // Email verification for members AND the admin panel's one-time sign-in code (spec §8).
    // Temporarily OFF while GSPN is tested and through the first weeks in production, so people can
    // sign up and sign in straight away. Set GSPN_REQUIRE_EMAIL_VERIFICATION=true after launch.
    'require_email_verification' => (bool) env('GSPN_REQUIRE_EMAIL_VERIFICATION', false),

    // First Super Admin, created by the SuperAdminSeeder
    'super_admin' => [
        'name' => env('GSPN_SUPER_ADMIN_NAME', 'APSP Admin'),
        'email' => env('GSPN_SUPER_ADMIN_EMAIL'),
        'password' => env('GSPN_SUPER_ADMIN_PASSWORD'),
    ],

    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],

    'resend' => [
        'segments' => [
            'invitees' => env('RESEND_SEGMENT_INVITEES'),
            'members' => env('RESEND_SEGMENT_MEMBERS'),
            'filtered' => env('RESEND_SEGMENT_FILTERED'),
        ],
        // Created in the Resend account by `php artisan newsletter:setup` if the ids above are blank
        'segment_names' => [
            'invitees' => 'Invitees',
            'members' => 'Members',
            'filtered' => 'Filtered',
        ],
        'webhook_secret' => env('RESEND_WEBHOOK_SECRET'),
    ],

    'limits' => [
        'max_sectors' => 3,
        'max_skills' => 20,
        'max_certificates' => 10,
        'certificate_max_kb' => 5120,
        'bio_max' => 600,
        'career_summary_max' => 1500,
    ],

];
