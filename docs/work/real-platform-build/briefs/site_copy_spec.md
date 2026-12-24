# Starter website copy for Dikho business websites (spec)

Dikho gives small local businesses in India (shops, clinics, salons, classes, garages...) a one-page website.
When a business finishes setup, its website is filled with STARTER copy for its business group, in the owner's
language. The owner can edit everything later. Copy must be:

- REAL and SPECIFIC to the kind of business (what they actually do, what customers actually ask), warm, plain words.
- HONEST: no fake claims, no numbers we cannot know (no "1000+ customers", "best prices in town", "No. 1",
  "20 years", "certified", "100% guaranteed", "free delivery", "lowest price", specific timings, specific prices,
  specific brands, awards). Do not promise things only some businesses offer (home delivery, EMI, 24x7, free trial,
  pick-up) unless softened ("ask us if ... is available"). Avoid superlatives.
- Short: tagline <= 60 chars; about 2-3 sentences; highlight title <= 4 words, text <= 18 words; step title <= 4 words,
  text <= 16 words; FAQ question <= 12 words, answer <= 30 words; service name <= 4 words, detail <= 14 words;
  enquiry_prompt <= 10 words (placeholder in the enquiry box, e.g. "Which phone or repair do you need?").
- Three languages written NATIVELY (not translated literally):
  - `en` = simple Indian English (not Hinglish).
  - `hi` = natural, everyday Hindi in Devanagari (common English loan words like मोबाइल, सर्विस, ऑर्डर, WhatsApp are fine,
    the way people really speak). No heavy Sanskritised words.
  - `mr` = natural, everyday Marathi in Devanagari (same rule). Correct Marathi grammar and case endings.
- Placeholders you MAY use (exactly these, with braces): `{shop}` (business name, Latin script, e.g. "Sai Mobile Point"),
  `{place}` (e.g. "College Road, Nashik" — Latin script; in hi write "{place} में", in mr write "{place} येथे" so the case
  ending never attaches to the place name), `{city}` (e.g. "Nashik"), `{years}` (a number, ONLY in `about_years`).
  `about` MUST contain `{shop}` and `{place}`. `about_years` is ONE sentence that is appended only when the business
  told us its founding year, e.g. en "We have been serving customers here for {years} years."
- The copy for a GROUP must be true for EVERY sub-type in that group (listed below). Where the group copy would clearly be
  wrong for a sub-type (e.g. a vet in "health", a pharmacy vs a doctor), add an override under `types` for that sub-type —
  overrides may replace any of: tagline, about, services, faqs, enquiry_prompt (all three languages each). Add overrides
  for the sub-types that need them most (roughly 2-4 per group; not every sub-type).
- FAQs: 4 real questions customers ask this kind of business (e.g. "Do you repair phones bought elsewhere?"). Answers must
  stay honest without knowing the business: point them to call/WhatsApp to confirm details, e.g. "Yes, we look at most
  brands. Send the model on WhatsApp and we will tell you if we can fix it." Never state a specific timing, price or policy.
- Steps: 4 steps of "how it works" for a customer (e.g. 1 tell us what you need on WhatsApp/call, 2 ..., 4 ...).
- Highlights: 3 reasons people choose a good local business of this kind, written so any decent such business can say
  them truthfully (e.g. "Clear prices before work starts", "Explained in simple words", "Right here in {city}").
- Services: 3-5 typical services/products categories, name + short detail, NO prices.

## Output format (PHP)

Write a PHP file fragment (NOT a full file, no `<?php`, no `return`) containing ONLY array entries keyed by group, in
this exact shape, with single-quoted PHP strings (escape `'` as `\'`), 4-space indentation, trailing commas:

```php
    'food' => [
        'en' => [
            'tagline' => '...',
            'about' => '... {shop} ... {place} ...',
            'about_years' => '... {years} ...',
            'highlights' => [
                ['title' => '...', 'text' => '...'],
                ['title' => '...', 'text' => '...'],
                ['title' => '...', 'text' => '...'],
            ],
            'steps' => [
                ['title' => '...', 'text' => '...'],
                // exactly 4
            ],
            'faqs' => [
                ['q' => '...', 'a' => '...'],
                // exactly 4
            ],
            'services' => [
                ['name' => '...', 'detail' => '...'],
                // 3 to 5
            ],
            'enquiry_prompt' => '...',
        ],
        'hi' => [ /* same keys */ ],
        'mr' => [ /* same keys */ ],
        'types' => [
            'bakery' => [
                'en' => ['tagline' => '...', 'services' => [/* ... */], 'enquiry_prompt' => '...'],
                'hi' => [ /* same keys as en override */ ],
                'mr' => [ /* same keys as en override */ ],
            ],
        ],
    ],
```

After writing, verify the syntax with:
`php -r '$a = eval("return [" . file_get_contents($argv[1]) . "];"); foreach ($a as $g => $x) { foreach (["en","hi","mr"] as $l) { foreach (["tagline","about","about_years","highlights","steps","faqs","services","enquiry_prompt"] as $k) { if (!isset($x[$l][$k])) echo "missing $g.$l.$k\n"; } if (count($x[$l]["highlights"])!==3 || count($x[$l]["steps"])!==4 || count($x[$l]["faqs"])!==4) echo "count $g.$l\n"; if (!str_contains($x[$l]["about"], "{shop}") || !str_contains($x[$l]["about"], "{place}")) echo "placeholder $g.$l\n"; } } echo "groups: ".implode(",", array_keys($a))."\n";' <file>`
and fix anything it reports. It must print only the groups line.

## Groups and their sub-types

food: restaurant (Restaurant), cafe (Café & snacks), sweet_shop (Sweets & farsan), bakery (Bakery & cakes), tiffin (Tiffin & cloud kitchen), juice_icecream (Juice & ice cream), caterer (Caterers)
grocery: kirana_store (Kirana / general store), supermarket (Supermarket), dairy (Dairy & milk), fruits_vegetables (Fruits & vegetables), meat_fish (Chicken, mutton & fish), dry_fruits (Dry fruits & spices)
electronics: mobile_shop (Mobile shop), mobile_repair (Mobile repair), electronics_store (Electronics & appliances), computer_shop (Computers & CCTV), appliance_repair (AC & appliance repair)
retail: clothing (Clothing store), footwear (Footwear), jewellery (Jewellery), boutique_tailor (Boutique & tailor), gifts_stationery (Gifts, toys & stationery), furniture (Furniture & home décor), optical (Optical & eyewear)
beauty: salon (Hair salon), beauty_parlour (Beauty parlour), spa (Spa & massage), makeup_mehendi (Makeup & mehendi artist)
health: clinic (Doctor's clinic), dental (Dental clinic), pharmacy (Medical store), diagnostic (Lab & diagnostics), physio (Physiotherapy), ayurveda (Ayurveda & homeopathy), vet (Pet clinic & pet shop)
education: coaching (Coaching classes), tuition (Tuition), school (School / play school), computer_institute (Computer & skill courses), music_dance (Music, dance & art classes), driving_school (Driving school)
fitness: gym (Gym), yoga (Yoga & Zumba), sports_academy (Sports academy & turf), sports_shop (Sports shop)
auto: car_service (Car garage & service), bike_service (Two-wheeler service), vehicle_dealer (Vehicle showroom & used cars), tyres_batteries (Tyres, batteries & spare parts), car_wash (Car wash & detailing)
hospitality: hotel (Hotel & lodge), homestay (Homestay & resort), hostel_pg (Hostel & PG), banquet (Wedding hall & lawn), travel_agency (Travels, tours & cabs)
construction: builder (Builder & developer), real_estate (Property dealer), building_materials (Hardware, paints & building material), interior (Interior & carpentry), home_repairs (Electrician, plumber & painter), solar_water (Solar & water solutions)
services: ca_tax (CA, tax & accounts), lawyer (Lawyer & legal), finance (Insurance, loans & investments), printing (Printing & xerox), photo_studio (Photo & video studio), events (Events, decor & DJ), home_services (Laundry, cleaning & pest control), agency (Consultant & agency), other (Other business)
agriculture: agri_inputs (Seeds, fertiliser & pesticides), farm_equipment (Tractors, pumps & drip), nursery (Plant nursery), farm_produce (Farm produce & FPO), dairy_poultry (Dairy & poultry farm)
industrial: manufacturer (Manufacturer / factory), wholesaler (Wholesaler & distributor), fabrication (Fabrication & engineering works)

Note on `services` group: it holds very different businesses and `other` (any business). Make the GROUP copy generic
and honest enough for any local business (this is also the fallback for unknown types), and use `types` overrides for
ca_tax, lawyer, printing, photo_studio, events (and others if needed).
Note on `health`: never give medical advice or claims of cure; "consult", "check-up", "explained clearly" are fine.
Note on `construction` / `services.lawyer` / `services.finance`: no promises about approvals, returns, outcomes.
