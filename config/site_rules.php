<?php

/*
|--------------------------------------------------------------------------
| What a business website has to show, and what it may not
|--------------------------------------------------------------------------
|
| Read by App\Services\SiteRules. Checked in December 2026; the rules behind each entry:
|
|   fssai      Food Safety and Standards (Licensing and Registration) Regulations: the 14-digit number.
|   rera       RERA Act 2016 s.11(2) and MahaRERA's circular of 8 April 2025: registration number, the project's page
|              (as a QR code too) and the authority's website.
|   finance    SEBI, IRDAI and AMFI registration numbers with the standard warnings and a grievance contact.
|   rates      Maharashtra Clinical Establishments (Registration and Regulation) Bill 2026, clause 11: rates in Marathi,
|              Hindi and English on the premises and the website (passed 17 December 2026; start date to be notified).
|   people     The same clause, and the NMC notice below: name, qualification and registration number.
|   no_reviews NMC guidelines on ethical advertising, 6 October 2026: no patient reviews for promotion, and (no_offers)
|              no discounts or limited-period offers. Advocates: Bar Council of India Rules, Part VI, rule 36.
|   company    Companies (Incorporation) Rules 2014, rule 26: every company with a website, whatever it sells.
|
| Keys are business types (config/business.php). `group:<key>` covers every type of a group.
|
*/

$health = ['clinic', 'dental', 'physio', 'ayurveda', 'diagnostic'];

return [

    'fssai' => ['group:food', 'group:grocery', 'hotel', 'homestay', 'banquet', 'farm_produce', 'dairy_poultry'],

    'rera' => ['builder', 'real_estate'],

    'finance' => ['finance'],

    'rates' => $health,

    'people' => [...$health, 'lawyer'],

    'no_reviews' => [...$health, 'lawyer'],

    'no_offers' => [...$health, 'lawyer'],

    /* Asked for again and again until filled in; the rest are optional. */
    'required' => [
        'fssai' => ['group:food', 'group:grocery'],
        'rera' => ['builder', 'real_estate'],
        'rates' => $health,
        'people' => $health,
    ],

    /*
    | Registrations and certificates an owner may add, whatever the trade (words: web/app/utils/certificates.ts). A pattern
    | is checked when the number has one fixed form; the others are kept as written. FSSAI, RERA, SEBI, IRDAI, AMFI and
    | the CIN have their own fields. `other` has a name of the owner's own.
    */
    'certificates' => [
        'udyam' => '/^UDYAM-[A-Z]{2}-\d{2}-\d{7}$/',
        'gst' => '/^\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/',
        'iec' => '/^[0-9A-Z]{10}$/',
        'shop_act' => null,
        'trade' => null,
        'iso' => null,
        'startup' => null,
        'trademark' => null,
        'drug' => null,
        'ayush' => null,
        'clinic' => null,
        'nabh' => null,
        'nabl' => null,
        'hallmark' => null,
        'bis' => null,
        'agmark' => null,
        'organic' => null,
        'agri' => null,
        'factory' => null,
        'electrical' => null,
        'contractor' => null,
        'education' => null,
        'driving' => null,
        'tourism' => null,
        'security' => null,
        'fire' => null,
        'other' => null,
    ],

];
