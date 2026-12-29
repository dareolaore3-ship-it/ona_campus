<?php

/*
| Product identity for the commercial platform. Institution-specific names,
| colours and logos live on each institution record (universities table);
| these values are only the product-level fallback.
*/
return [
    'name' => env('BRAND_NAME', 'Ona Campus'),
    'short' => env('BRAND_SHORT', 'Ona'),
    'tagline' => env('BRAND_TAGLINE', 'The connected campus platform for African institutions'),
    'support_email' => env('BRAND_SUPPORT_EMAIL'),
];
