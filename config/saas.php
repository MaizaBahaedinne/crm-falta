<?php

declare(strict_types=1);

/*
 * Commercialisation SaaS (phase 8). Les montants sont en TND, 3 décimales.
 * Taux de TVA et droit de timbre : à valider avec le comptable.
 */
return [
    // Plan attribué à l'inscription en libre-service (avec sa période d'essai).
    'signup_plan' => env('SAAS_SIGNUP_PLAN', 'pro'),

    // Plan de repli à la fin d'un essai non converti ou d'un abonnement
    // résilié (null = l'agence perd les modules et quotas payants).
    'fallback_plan' => env('SAAS_FALLBACK_PLAN', 'starter'),

    // Facturation de la plateforme
    'tax_rate' => env('SAAS_TAX_RATE', '19.00'),
    'stamp_duty' => env('SAAS_STAMP_DUTY', '1.000'),
    'payment_terms_days' => (int) env('SAAS_PAYMENT_TERMS_DAYS', 15),
    'invoice_prefix' => env('SAAS_INVOICE_PREFIX', 'FS'),

    // Limite IA par défaut des agences sans abonnement (historique).
    'default_ai_requests_per_day' => 20,

    // Coordonnées de l'émetteur des factures SaaS
    'seller' => [
        'name' => env('SAAS_SELLER_NAME', 'Falta Agency'),
        'tax_id' => env('SAAS_SELLER_TAX_ID'),
        'address' => env('SAAS_SELLER_ADDRESS'),
        'email' => env('SAAS_SELLER_EMAIL'),
        'bank' => env('SAAS_SELLER_BANK'),
    ],
];
