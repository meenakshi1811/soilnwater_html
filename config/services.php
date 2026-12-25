<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'message' => [
        'api_key' => env('MESSAGE_API_KEY'),
        'username' => env('MESSAGE_USERNAME'),
        'sender' => env('MESSAGE_SENDER'),  
        'smstype' => env('MESSAGE_SMSTYPE'),
        'peid' => env('MESSAGE_PEID'),
    ],

    // Push notifications to the app (Firebase Cloud Messaging): the path of the Firebase project's
    // service account key file (kept outside public/), e.g. storage/app/firebase-credentials.json
    'firebase' => [
        'credentials' => env('FIREBASE_CREDENTIALS'),
        'project_id' => env('FIREBASE_PROJECT_ID'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
        'maps_api_key' => env('GOOGLE_MAPS_API_KEY'),
    ],
    'email' => [
        'admin_email' => env('ADMIN_EMAIL'),
    ],

    // Google Analytics and Microsoft Clarity (App\Support\Analytics): left unset, on for the live
    // site and off on staging.* and localhost; true / false forces them on or off
    'analytics' => [
        'enabled' => env('ANALYTICS_ENABLED'),
    ],

    // The XML sitemap (php artisan sitemap:generate): the canonical site address its URLs use;
    // left unset, APP_URL (always https), e.g. https://soilnwater.in
    'sitemap' => [
        'url' => env('SITEMAP_URL'),
    ],

    // The Education Hub's "Who are you?" pages (education-hub/students, /teachers, /institutions):
    // the link of each one's video (e.g. on YouTube); until there is one its card says "Coming soon"
    'education_hub' => [
        'videos' => [
            'students' => env('EDU_HUB_VIDEO_STUDENTS'),
            'teachers' => env('EDU_HUB_VIDEO_TEACHERS'),
            'institutions' => env('EDU_HUB_VIDEO_INSTITUTIONS'),
        ],
    ],

];
