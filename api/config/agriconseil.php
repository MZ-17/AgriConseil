<?php

/* Réglages propres à AgriConseil (les valeurs modifiables par l'administrateur sont dans la table parametres). */
return [
    'sms' => [
        'driver' => env('SMS_DRIVER', 'fake'),   // fake | twilio
        'twilio' => [
            'sid' => env('TWILIO_SID'),
            'token' => env('TWILIO_TOKEN'),
            'from' => env('TWILIO_FROM'),
        ],
    ],

    'auth' => [
        'code_validite_minutes' => 10,
        'code_tentatives_max' => 5,
        'connexions_par_minute' => 5,
        'codes_sms_par_heure' => 3,
    ],
];
