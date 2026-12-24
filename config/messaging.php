<?php

/*
 * SMS and WhatsApp updates for customers. Everything is off until the .env values
 * are filled in AND an event is switched on in Admin › SMS and WhatsApp.
 */
return [

    'sms' => [
        'enabled' => (bool) env('SMS_ENABLED', false),
        // Set these from the documentation of the chosen Bangladeshi provider.
        'endpoint' => env('SMS_ENDPOINT'),
        'api_key' => env('SMS_API_KEY'),
        'sender_id' => env('SMS_SENDER_ID'),
        'format' => env('SMS_FORMAT', 'form'), // form or json
        'key_in' => env('SMS_KEY_IN', 'body'), // body or bearer
        'number_format' => env('SMS_NUMBER_FORMAT', '8801'), // 8801…, +8801… or 01…
        'fields' => [
            'key' => env('SMS_FIELD_KEY', 'api_key'),
            'to' => env('SMS_FIELD_TO', 'to'),
            'message' => env('SMS_FIELD_MESSAGE', 'message'),
            'sender' => env('SMS_FIELD_SENDER', 'sender_id'),
        ],
        // More fixed fields as a query string, for example "type=unicode&route=1".
        'extra' => env('SMS_EXTRA_FIELDS', ''),
        // How the provider says "accepted": this value in this JSON field, or at the start of a plain text answer.
        'success_field' => env('SMS_SUCCESS_FIELD', ''),
        'success_value' => env('SMS_SUCCESS_VALUE', ''),
    ],

    // Meta WhatsApp Cloud API with approved templates.
    'whatsapp' => [
        'enabled' => (bool) env('WHATSAPP_ENABLED', false),
        'token' => env('WHATSAPP_TOKEN'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'version' => env('WHATSAPP_API_VERSION', 'v27.0'),
        'languages' => ['en' => env('WHATSAPP_LANGUAGE_EN', 'en'), 'bn' => env('WHATSAPP_LANGUAGE_BN', 'bn')],
    ],

    // Days before the due date for the payment reminder.
    'due_reminder_days' => (int) env('MESSAGING_DUE_DAYS', 3),

    // A stop against abuse of the public forms.
    'daily_limit_per_number' => 10,

    // Delivery log entries are deleted after this many days.
    'keep_log_days' => 365,

    /*
     * Every event with its values, in the order a WhatsApp template receives them
     * ({{1}}, {{2}} …). The opt-out link is always the last one.
     */
    'events' => [
        'enquiry_received' => [
            'label' => 'Enquiry received', 'values' => ['name', 'reference'],
            'en' => 'Dear :name, we received your enquiry :reference. We will contact you soon. Eagle Global Hub',
            'bn' => 'প্রিয় :name, আপনার অনুরোধ :reference পেয়েছি। শিগগিরই যোগাযোগ করব। Eagle Global Hub',
        ],
        'enquiry_status' => [
            'label' => 'Enquiry status changed', 'values' => ['name', 'reference', 'status'],
            'en' => 'Dear :name, your enquiry :reference is now: :status. Eagle Global Hub',
            'bn' => 'প্রিয় :name, আপনার অনুরোধ :reference-এর বর্তমান অবস্থা: :status। Eagle Global Hub',
        ],
        'quotation_sent' => [
            'label' => 'Quotation sent', 'values' => ['name', 'number', 'amount', 'date'],
            'en' => 'Dear :name, quotation :number is ready: :amount, valid until :date. Eagle Global Hub',
            'bn' => 'প্রিয় :name, কোটেশন :number তৈরি: :amount, মেয়াদ :date পর্যন্ত। Eagle Global Hub',
        ],
        'invoice_sent' => [
            'label' => 'Invoice sent', 'values' => ['name', 'number', 'amount', 'date'],
            'en' => 'Dear :name, invoice :number is ready: :amount, due by :date. Eagle Global Hub',
            'bn' => 'প্রিয় :name, ইনভয়েস :number তৈরি: :amount, পরিশোধের শেষ তারিখ :date। Eagle Global Hub',
        ],
        'payment_received' => [
            'label' => 'Payment received', 'values' => ['name', 'amount', 'number'],
            'en' => 'Dear :name, we received your payment of :amount. Money receipt :number. Thank you. Eagle Global Hub',
            'bn' => 'প্রিয় :name, আপনার :amount পেমেন্ট পেয়েছি। মানি রিসিট :number। ধন্যবাদ। Eagle Global Hub',
        ],
        'payment_due' => [
            'label' => 'Payment due soon', 'values' => ['name', 'number', 'amount', 'date'],
            'en' => 'Dear :name, :amount is due on :date for invoice :number. Already paid? Please ignore this. Eagle Global Hub',
            'bn' => 'প্রিয় :name, ইনভয়েস :number-এর :amount পরিশোধের শেষ তারিখ :date। পরিশোধ করে থাকলে বার্তাটি উপেক্ষা করুন। Eagle Global Hub',
        ],
        'refund_paid' => [
            'label' => 'Refund paid', 'values' => ['name', 'amount', 'reference'],
            'en' => 'Dear :name, your refund of :amount has been paid. Reference :reference. Eagle Global Hub',
            'bn' => 'প্রিয় :name, আপনার :amount ফেরত দেওয়া হয়েছে। রেফারেন্স :reference। Eagle Global Hub',
        ],
        'appointment' => [
            'label' => 'Appointment booked or changed', 'values' => ['name', 'status', 'when'],
            'en' => 'Dear :name, your appointment is :status: :when (Dhaka time). Eagle Global Hub',
            'bn' => 'প্রিয় :name, আপনার অ্যাপয়েন্টমেন্ট :status: :when (ঢাকা সময়)। Eagle Global Hub',
        ],
        'application_status' => [
            'label' => 'Student application status changed', 'values' => ['name', 'reference', 'status'],
            'en' => 'Dear :name, your study application :reference is now: :status. Eagle Global Hub',
            'bn' => 'প্রিয় :name, আপনার ভর্তির আবেদন :reference-এর বর্তমান অবস্থা: :status। Eagle Global Hub',
        ],
    ],
];
