<?php

return [
    // Legacy selection settings retained for compatibility; storefront lists live available inventory.
    'featured_codes' => env('STOREFRONT_FEATURED_CODES', ''),
    'collection_codes' => env('STOREFRONT_COLLECTION_CODES', ''),
    'collection_banner_code' => env('STOREFRONT_COLLECTION_BANNER_CODE', ''),
    'contact_email' => env('STOREFRONT_CONTACT_EMAIL'),
    'delivery_city' => env('STOREFRONT_DELIVERY_CITY', 'Hinthada'),
];
