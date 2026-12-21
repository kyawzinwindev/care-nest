<?php

return [

    // Printed at the top of medical records.
    'name' => env('CLINIC_NAME', 'CareNest Medical Clinic'),
    'contact' => env('CLINIC_CONTACT', '123 Health Avenue, Silom, Bangkok 10500 | Tel: +66 2 123 4567 | info@carenest.com'),

    // Shown to patients as contact buttons. Leave a value empty to hide its button.
    'phone' => env('CLINIC_PHONE'),
    'email' => env('CLINIC_EMAIL'),
    'messenger_url' => env('CLINIC_MESSENGER_URL'),

    // Lets reviewers book without paying. On a site where APP_ENV is production it also needs
    // demo_in_production, which is only for public showcases and never for a real clinic.
    'demo_mode' => (bool) env('CLINIC_DEMO_MODE', false),
    'demo_in_production' => (bool) env('CLINIC_DEMO_IN_PRODUCTION', false),

    /*
    | Schedules store the clinic's local wall-clock date and time. This timezone decides
    | whether a slot has started, what "today" is, and how staff see timestamps.
    | Timestamps themselves are still stored in UTC (app.timezone).
    */

    'timezone' => env('CLINIC_TIMEZONE', 'Asia/Bangkok'),

    /*
    | How patients pay. A method is only offered once its details are set, and online
    | booking is closed while neither is. The PromptPay ID is a Thai mobile number,
    | a 13-digit national or tax ID, or a 15-digit e-wallet ID.
    */

    'payment' => [
        'bank_name' => env('CLINIC_BANK_NAME'),
        'account_name' => env('CLINIC_BANK_ACCOUNT_NAME'),
        'account_number' => env('CLINIC_BANK_ACCOUNT_NUMBER'),
        'promptpay_id' => env('CLINIC_PROMPTPAY_ID'),
    ],

    // Force every staff member to set up an authenticator app. When off, it is optional.
    'require_staff_mfa' => (bool) env('CLINIC_REQUIRE_STAFF_MFA', false),

    'booking' => [
        // Unreviewed bookings one patient may hold at a time.
        'max_pending_per_patient' => (int) env('CLINIC_MAX_PENDING_BOOKINGS', 3),

        // Notice a patient must give to cancel a confirmed visit online. Staff are not limited.
        'cancellation_notice_hours' => (int) env('CLINIC_CANCELLATION_NOTICE_HOURS', 24),

        // Cancel bookings the clinic has not reviewed after this many hours. 0 turns this off.
        'pending_expiry_hours' => (int) env('CLINIC_PENDING_EXPIRY_HOURS', 0),
    ],

];
