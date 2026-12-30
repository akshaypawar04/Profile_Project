<?php
function ce_service_catalogue(): array
{
    static $services = [
        'CE-CATERING-01' => ['category' => 'CATERING', 'name' => 'Maharashtrian Traditional Thali', 'description' => 'A regional thali with familiar Maharashtrian favourites.', 'menu' => 'Puran poli, bharli vangi, amti, rice, bhakri, koshimbir and shrikhand.', 'diet' => 'Vegetarian', 'minimum_guests' => 30, 'included' => ['Buffet service', 'Seasonal accompaniments', 'Drinking water'], 'unit' => 'per plate', 'image' => null],
        'CE-CATERING-02' => ['category' => 'CATERING', 'name' => 'Punjabi Special', 'description' => 'A generous North Indian menu with vegetarian and non-vegetarian choices.', 'menu' => 'Paneer tikka, dal makhani, butter chicken, naan, jeera rice and gulab jamun.', 'diet' => 'Vegetarian and non-vegetarian options', 'minimum_guests' => 30, 'included' => ['Buffet service', 'Vegetarian and non-vegetarian counters', 'Drinking water'], 'unit' => 'per plate', 'image' => null],
        'CE-CATERING-03' => ['category' => 'CATERING', 'name' => 'South Indian Special', 'description' => 'A regional spread of South Indian snacks, mains and accompaniments.', 'menu' => 'Idli, medu vada, dosa, sambar, coconut chutney, lemon rice and payasam.', 'diet' => 'Vegetarian', 'minimum_guests' => 30, 'included' => ['Buffet service', 'Chutney selection', 'Drinking water'], 'unit' => 'per plate', 'image' => null],
        'CE-CATERING-04' => ['category' => 'CATERING', 'name' => 'Gujarati Thali', 'description' => 'A balanced Gujarati thali with sweet, savoury and seasonal dishes.', 'menu' => 'Undhiyu, dal, kadhi, roti, khichdi, farsan, pickle and shrikhand.', 'diet' => 'Vegetarian', 'minimum_guests' => 30, 'included' => ['Buffet service', 'Farsan and accompaniments', 'Drinking water'], 'unit' => 'per plate', 'image' => null],
        'CE-CATERING-05' => ['category' => 'CATERING', 'name' => 'Rajasthani Royal Thali', 'description' => 'A colourful Rajasthani-inspired thali of regional classics.', 'menu' => 'Dal baati churma, gatte ki sabzi, ker sangri, bajra roti and malpua.', 'diet' => 'Vegetarian', 'minimum_guests' => 30, 'included' => ['Buffet service', 'Regional breads', 'Drinking water'], 'unit' => 'per plate', 'image' => null],
        'CE-CATERING-06' => ['category' => 'CATERING', 'name' => 'Premium Vegetarian Buffet', 'description' => 'A premium vegetarian buffet with seasonal starters and mains.', 'menu' => 'Paneer tikka, seasonal kebabs, paneer curry, dal, breads, pulao and dessert.', 'diet' => 'Vegetarian', 'minimum_guests' => 50, 'included' => ['Starter and main-course counters', 'Breads and rice', 'Dessert and buffet service'], 'unit' => 'per plate', 'image' => null],
        'CE-CATERING-07' => ['category' => 'CATERING', 'name' => 'Premium Non-Vegetarian Buffet', 'description' => 'A premium buffet featuring non-vegetarian favourites and accompaniments.', 'menu' => 'Chicken tikka, seekh kebab, chicken curry, biryani, breads and dessert.', 'diet' => 'Non-vegetarian', 'minimum_guests' => 50, 'included' => ['Non-vegetarian starters and mains', 'Rice and breads', 'Dessert and buffet service'], 'unit' => 'per plate', 'image' => null],
        'CE-CATERING-08' => ['category' => 'CATERING', 'name' => 'Chinese Cuisine', 'description' => 'An Indo-Chinese selection with vegetarian and non-vegetarian choices.', 'menu' => 'Spring rolls, chilli paneer or chicken, noodles, fried rice and seasonal dessert.', 'diet' => 'Vegetarian and non-vegetarian options', 'minimum_guests' => 30, 'included' => ['Starter counter', 'Noodle and rice counter', 'Buffet service'], 'unit' => 'per plate', 'image' => null],
        'CE-CATERING-09' => ['category' => 'CATERING', 'name' => 'Italian Cuisine', 'description' => 'A relaxed Italian-inspired menu for a reception or private celebration.', 'menu' => 'Bruschetta, pasta, baked vegetables, garlic bread, salad and tiramisu.', 'diet' => 'Vegetarian and non-vegetarian options', 'minimum_guests' => 30, 'included' => ['Starter selection', 'Pasta and sides', 'Buffet service'], 'unit' => 'per plate', 'image' => null],
        'CE-CATERING-10' => ['category' => 'CATERING', 'name' => 'Street Food Counter', 'description' => 'A lively counter of familiar Indian street-food favourites.', 'menu' => 'Pani puri, dahi puri, pav bhaji, chaat and seasonal chutneys.', 'diet' => 'Vegetarian', 'minimum_guests' => 30, 'included' => ['Live counter staff', 'Serving ware', 'Fresh chutneys and toppings'], 'unit' => 'per plate', 'image' => null],
        'CE-CATERING-11' => ['category' => 'CATERING', 'name' => 'Live Food Counter', 'description' => 'Made-to-order dishes prepared at a staffed live counter.', 'menu' => 'Choose a live dosa, pasta or grill counter with freshly prepared toppings.', 'diet' => 'Vegetarian and non-vegetarian options', 'minimum_guests' => 50, 'included' => ['Live cooking station', 'Chef and service staff', 'Selected toppings'], 'unit' => 'per plate', 'image' => null],
        'CE-CATERING-12' => ['category' => 'CATERING', 'name' => 'Dessert and Ice Cream', 'description' => 'A dessert counter with chilled and classic sweet selections.', 'menu' => 'Seasonal ice creams, gulab jamun, brownies, fruit and toppings.', 'diet' => 'Vegetarian', 'minimum_guests' => 30, 'included' => ['Dessert counter', 'Serving staff', 'Selected toppings'], 'unit' => 'per plate', 'image' => null],
        'CE-CATERING-13' => ['category' => 'CATERING', 'name' => 'Luxury Wedding Buffet', 'description' => 'A celebratory multi-counter buffet with vegetarian and non-vegetarian dishes.', 'menu' => 'Welcome drinks, kebabs, regional mains, biryani, breads and assorted desserts.', 'diet' => 'Vegetarian and non-vegetarian options', 'minimum_guests' => 75, 'included' => ['Welcome drink counter', 'Starter and main-course counters', 'Dessert and buffet service'], 'unit' => 'per plate', 'image' => null],
        'CE-CATERING-14' => ['category' => 'CATERING', 'name' => 'Breakfast Special', 'description' => 'A breakfast spread for morning ceremonies and gatherings.', 'menu' => 'Poha, upma, idli, dosa, fresh fruit, tea and coffee.', 'diet' => 'Vegetarian', 'minimum_guests' => 30, 'included' => ['Breakfast buffet', 'Tea and coffee service', 'Drinking water'], 'unit' => 'per plate', 'image' => null],
        'CE-CATERING-15' => ['category' => 'CATERING', 'name' => 'Multi-Cuisine Package', 'description' => 'A flexible spread combining Indian and international favourites.', 'menu' => 'Seasonal starters, Indian mains, noodles or pasta, breads, rice and dessert.', 'diet' => 'Vegetarian and non-vegetarian options', 'minimum_guests' => 50, 'included' => ['Multiple cuisine counters', 'Buffet service', 'Dessert selection'], 'unit' => 'per plate', 'image' => null],

        'CE-PHOTOGRAPHY-01' => ['category' => 'PHOTOGRAPHY', 'name' => 'Traditional Photography', 'description' => 'Classic event photography focused on key rituals, people and moments.', 'duration' => 'Up to 6 hours', 'crew' => '2 photographers', 'included' => ['Edited high-resolution photographs', 'Online gallery', 'Ceremony and group portraits'], 'unit' => 'per event', 'image' => 'IMG_6981.JPG'],
        'CE-PHOTOGRAPHY-02' => ['category' => 'PHOTOGRAPHY', 'name' => 'Candid Photography', 'description' => 'Natural, unscripted photographs of guests and celebration moments.', 'duration' => 'Up to 6 hours', 'crew' => '2 photographers', 'included' => ['Candid event coverage', 'Edited high-resolution photographs', 'Online gallery'], 'unit' => 'per event', 'image' => 'IMG_6984.JPG'],
        'CE-PHOTOGRAPHY-03' => ['category' => 'PHOTOGRAPHY', 'name' => 'Cinematic Videography', 'description' => 'A cinematic film of the event, edited to capture its key moments.', 'duration' => 'Up to 6 hours', 'crew' => '2-person video crew', 'included' => ['Event video capture', 'Edited highlight film', 'Digital delivery'], 'unit' => 'per event', 'image' => 'IMG_6999.JPG'],
        'CE-PHOTOGRAPHY-04' => ['category' => 'PHOTOGRAPHY', 'name' => 'Pre-Wedding Shoot', 'description' => 'A couple portrait session at one agreed location before the wedding.', 'duration' => 'Up to 4 hours', 'crew' => '1 photographer', 'included' => ['Location planning', 'Edited digital photographs', 'Online gallery'], 'unit' => 'per shoot', 'image' => 'IMG_7002.JPG'],
        'CE-PHOTOGRAPHY-05' => ['category' => 'PHOTOGRAPHY', 'name' => 'Post-Wedding Shoot', 'description' => 'A relaxed portrait session for newlyweds after the wedding.', 'duration' => 'Up to 4 hours', 'crew' => '1 photographer', 'included' => ['Portrait session', 'Edited digital photographs', 'Online gallery'], 'unit' => 'per shoot', 'image' => 'IMG_7006.JPG'],
        'CE-PHOTOGRAPHY-06' => ['category' => 'PHOTOGRAPHY', 'name' => 'Drone Photography', 'description' => 'Aerial event coverage, subject to location, weather and flight permissions.', 'duration' => 'Up to 2 hours', 'crew' => '1 licensed drone operator', 'included' => ['Aerial stills and clips', 'Edited digital files', 'Site and permission check'], 'unit' => 'per event', 'image' => 'IMG_7020.JPG'],
        'CE-PHOTOGRAPHY-07' => ['category' => 'PHOTOGRAPHY', 'name' => 'Couple Photoshoot', 'description' => 'A guided portrait session for a couple at a chosen location.', 'duration' => 'Up to 3 hours', 'crew' => '1 photographer', 'included' => ['Pose guidance', 'Edited digital photographs', 'Online gallery'], 'unit' => 'per shoot', 'image' => 'IMG_7023.JPG'],
        'CE-PHOTOGRAPHY-08' => ['category' => 'PHOTOGRAPHY', 'name' => 'Birthday Photoshoot', 'description' => 'Portraits and celebration coverage for a birthday gathering.', 'duration' => 'Up to 4 hours', 'crew' => '1 photographer', 'included' => ['Cake and portrait moments', 'Edited digital photographs', 'Online gallery'], 'unit' => 'per event', 'image' => 'IMG_7032.JPG'],
        'CE-PHOTOGRAPHY-09' => ['category' => 'PHOTOGRAPHY', 'name' => 'Baby Photoshoot', 'description' => 'A gentle, family-focused portrait session for a baby.', 'duration' => 'Up to 3 hours', 'crew' => '1 photographer', 'included' => ['Baby and family portraits', 'Edited digital photographs', 'Comfort breaks during the session'], 'unit' => 'per shoot', 'image' => 'IMG_9871.JPG'],
        'CE-PHOTOGRAPHY-10' => ['category' => 'PHOTOGRAPHY', 'name' => 'Outdoor Photography', 'description' => 'Natural-light photography at an outdoor venue or agreed location.', 'duration' => 'Up to 5 hours', 'crew' => '1 photographer', 'included' => ['Outdoor event coverage', 'Edited digital photographs', 'Online gallery'], 'unit' => 'per event', 'image' => 'IMG_9880.JPG'],
        'CE-PHOTOGRAPHY-11' => ['category' => 'PHOTOGRAPHY', 'name' => 'Studio Photography', 'description' => 'A controlled-light portrait session in a photography studio.', 'duration' => 'Up to 3 hours', 'crew' => '1 photographer', 'included' => ['Studio portrait session', 'Edited digital photographs', 'Basic lighting setup'], 'unit' => 'per shoot', 'image' => 'IMG_9882.JPG'],
        'CE-PHOTOGRAPHY-12' => ['category' => 'PHOTOGRAPHY', 'name' => 'Instant Photo Booth', 'description' => 'A staffed event photo booth with instant prints for guests.', 'duration' => 'Up to 4 hours', 'crew' => '1 booth attendant', 'included' => ['Booth camera and lighting', 'On-site print station', 'Basic photo props'], 'unit' => 'per event', 'image' => 'IMG_9887.JPG'],
        'CE-PHOTOGRAPHY-13' => ['category' => 'PHOTOGRAPHY', 'name' => 'Premium Wedding Album', 'description' => 'A curated, professionally printed album from selected wedding photographs.', 'duration' => 'One album project', 'crew' => 'Photographer-led editing', 'included' => ['Photo selection consultation', 'Album layout and proof', 'One printed album'], 'unit' => 'per album', 'image' => 'IMG_9890.JPG'],
        'CE-PHOTOGRAPHY-14' => ['category' => 'PHOTOGRAPHY', 'name' => 'Highlight Video', 'description' => 'A short edited film featuring the highlights of an event.', 'duration' => 'Up to 5 hours of capture', 'crew' => '1 videographer', 'included' => ['Event video capture', 'Edited highlight video', 'Digital delivery'], 'unit' => 'per video', 'image' => 'IMG_9909.JPG'],
        'CE-PHOTOGRAPHY-15' => ['category' => 'PHOTOGRAPHY', 'name' => 'Complete Event Coverage', 'description' => 'Combined still-photo and video coverage for the main event.', 'duration' => 'Up to 8 hours', 'crew' => '2 photographers and 1 videographer', 'included' => ['Traditional and candid photography', 'Event video and highlight edit', 'Online gallery and digital delivery'], 'unit' => 'per event', 'image' => 'IMG_9911.JPG'],

        'CE-ADDITIONAL-01' => ['category' => 'ADDITIONAL', 'name' => 'DJ Night', 'description' => 'A DJ-led music set for a lively evening celebration.', 'included' => ['DJ performance', 'Music playlist coordination', 'Basic DJ console'], 'unit' => 'per event', 'image' => null],
        'CE-ADDITIONAL-02' => ['category' => 'ADDITIONAL', 'name' => 'Professional Sound System', 'description' => 'Sound equipment sized for the agreed venue and guest count.', 'included' => ['Speakers and mixer', 'Microphones', 'On-site sound technician'], 'unit' => 'per event', 'image' => null],
        'CE-ADDITIONAL-03' => ['category' => 'ADDITIONAL', 'name' => 'Luxury Lighting', 'description' => 'Decorative and stage lighting planned to suit the event space.', 'included' => ['Lighting fixtures', 'Basic control console', 'Setup and operator'], 'unit' => 'per event', 'image' => 'cs_dj-sound2.jpg'],
        'CE-ADDITIONAL-04' => ['category' => 'ADDITIONAL', 'name' => 'LED Wall Setup', 'description' => 'A configured LED display for event visuals and presentations.', 'included' => ['LED panels', 'Playback connection', 'Installation and technician'], 'unit' => 'per setup', 'image' => null],
        'CE-ADDITIONAL-05' => ['category' => 'ADDITIONAL', 'name' => 'Floral Decoration', 'description' => 'Fresh-flower accents arranged for the selected event area.', 'included' => ['Floral arrangement', 'Setup at agreed locations', 'Colour coordination'], 'unit' => 'per setup', 'image' => 'cs_wedding_flower.JPG'],
        'CE-ADDITIONAL-06' => ['category' => 'ADDITIONAL', 'name' => 'Balloon Decoration', 'description' => 'A coordinated balloon installation for an entrance or celebration area.', 'included' => ['Balloon arch or backdrop', 'Colour selection', 'Installation and removal'], 'unit' => 'per setup', 'image' => 'cs_eno1.JPG'],
        'CE-ADDITIONAL-07' => ['category' => 'ADDITIONAL', 'name' => 'Stage Decoration', 'description' => 'A styled stage backdrop and coordinated focal-point decor.', 'included' => ['Stage backdrop', 'Decorative accents', 'Setup and dismantling'], 'unit' => 'per stage', 'image' => 'cs_themeparty2.jpg'],
        'CE-ADDITIONAL-08' => ['category' => 'ADDITIONAL', 'name' => 'Mandap Decoration', 'description' => 'A ceremony mandap styled with coordinated fabric and floral accents.', 'included' => ['Mandap backdrop styling', 'Floral accents', 'Installation before ceremony'], 'unit' => 'per mandap', 'image' => 'cs_wedding_mandap.JPG'],
        'CE-ADDITIONAL-09' => ['category' => 'ADDITIONAL', 'name' => 'Welcome Gate Decoration', 'description' => 'A decorated entrance feature to welcome guests to the venue.', 'included' => ['Entrance frame decor', 'Floral or fabric accents', 'Setup at agreed location'], 'unit' => 'per gate', 'image' => 'cs_wedding_mandap1.JPG'],
        'CE-ADDITIONAL-10' => ['category' => 'ADDITIONAL', 'name' => 'Professional Anchoring', 'description' => 'An experienced host to guide the programme and guest announcements.', 'included' => ['Host for the agreed schedule', 'Programme coordination', 'Wireless microphone'], 'unit' => 'per event', 'image' => null],
        'CE-ADDITIONAL-11' => ['category' => 'ADDITIONAL', 'name' => 'Live Music Arrangement', 'description' => 'A live music performance arranged for the event programme.', 'included' => ['Live performers', 'Set-list coordination', 'Basic performance sound check'], 'unit' => 'per performance', 'image' => 'cs_dj-sound.JPG'],
        'CE-ADDITIONAL-12' => ['category' => 'ADDITIONAL', 'name' => 'Smoke and Special Effects', 'description' => 'A coordinated effects setup, subject to venue approval and safety rules.', 'included' => ['Selected effect equipment', 'Trained operator', 'Venue safety check'], 'unit' => 'per event', 'image' => null],
        'CE-ADDITIONAL-13' => ['category' => 'ADDITIONAL', 'name' => 'Bridal Entry Decoration', 'description' => 'A decorated entry moment planned around the ceremony schedule.', 'included' => ['Entry-path accents', 'Coordinated lighting', 'Setup and timing coordination'], 'unit' => 'per entry', 'image' => 'cs_wedding7.JPG'],
        'CE-ADDITIONAL-14' => ['category' => 'ADDITIONAL', 'name' => 'Wedding Car Decoration', 'description' => 'A vehicle-safe floral and ribbon arrangement for the wedding car.', 'included' => ['Exterior-safe decoration', 'Floral and ribbon accents', 'Installation before departure'], 'unit' => 'per vehicle', 'image' => null],
        'CE-ADDITIONAL-15' => ['category' => 'ADDITIONAL', 'name' => 'Invitation Card Design', 'description' => 'A custom digital invitation design prepared to the event brief.', 'included' => ['One invitation design concept', 'Two revision rounds', 'Print-ready digital file'], 'unit' => 'per design', 'image' => null],
        'CE-ADDITIONAL-16' => ['category' => 'ADDITIONAL', 'name' => 'Venue Booking', 'description' => 'Venue sourcing and reservation coordination. Hire fees are quoted separately.', 'included' => ['Venue shortlist', 'Site visit', 'Booking coordination'], 'unit' => 'per event', 'image' => 'banquet.webp'],
        'CE-ADDITIONAL-17' => ['category' => 'ADDITIONAL', 'name' => 'Makeup Artist', 'description' => 'An on-site makeup session and finishing touches for one guest.', 'included' => ['Look consultation', 'On-site makeup', 'Final touch-up'], 'unit' => 'per event', 'image' => 'ceremony.webp'],
        'CE-ADDITIONAL-18' => ['category' => 'ADDITIONAL', 'name' => 'Event Coordination', 'description' => 'A dedicated coordinator manages your event programme.', 'included' => ['Planning call', 'Running order', 'On-site coordinator'], 'unit' => 'per event', 'image' => 'aisle.webp'],
    ];

    return $services;
}

function ce_service_info(string $code): ?array
{
    $catalogue = ce_service_catalogue();
    return $catalogue[$code] ?? null;
}

/** Prefer managed content over the original seed's generic description and picture. */
function ce_service_for_item(array $item): ?array
{
    $code = (string)$item['unique_code'];
    $info = ce_service_info($code);
    $category = $item['category_code'] ?? $info['category'] ?? '';
    if (!isset(ce_service_categories()[$category])) return null;

    $description = trim((string)($item['detailed_description'] ?? ''));
    $isSeed = !empty($item['demo_catalogue']) && $info && str_contains($description, 'concept with coordinated planning');
    $info ??= [
        'category' => $category,
        'unit' => $category === 'CATERING' ? 'per plate' : 'per event',
        'description' => $description,
        'included' => [],
        'minimum_guests' => 1,
        'image' => match ($category) {
            'CATERING' => 'cuisine.webp', 'PHOTOGRAPHY' => 'ceremony.webp', default => 'evening.webp'
        },
    ];
    $info['name'] = $item['name'];
    if (!$isSeed) {
        if ($description !== '') $info['description'] = $description;
        if (!empty($item['included_services'])) {
            $info['included'] = preg_split('/[,\r\n]+\s*/u', $item['included_services'], -1, PREG_SPLIT_NO_EMPTY);
        }
        if (!empty($item['pricing_unit'])) $info['unit'] = $item['pricing_unit'];
    }
    $image = basename((string)($item['image'] ?? ''));
    if ((!$isSeed || preg_match('/^[0-9a-f]{32}\./', $image)) && $image !== 'light.jpg'
        && preg_match('/\.(jpe?g|png|webp)$/iD', $image) && is_file(__DIR__.'/../images/'.$image)) {
        $info['image'] = $image;
    }
    $info['unique_code'] = $code;
    return $info;
}

function ce_service_categories(): array
{
    return [
        'CATERING' => ['title' => 'Catering', 'intro' => 'Explore regional menus, buffet packages and live counters.', 'url' => 'catering.php'],
        'PHOTOGRAPHY' => ['title' => 'Photography', 'intro' => 'Compare event photography, video and portrait coverage.', 'url' => 'photography.php'],
        'ADDITIONAL' => ['title' => 'Additional Services', 'intro' => 'Complete your event with production, decor and specialist services.', 'url' => 'additional_services.php'],
    ];
}

function ce_service_image_src(array $service): string
{
    if (!empty($service['image']) && is_file(__DIR__ . '/../images/' . $service['image'])) {
        return 'images/' . rawurlencode($service['image']);
    }

    return 'service_image.php?code=' . rawurlencode((string)$service['unique_code']) . '&v=4';
}

function ce_service_is_illustration(array $service): bool
{
    return empty($service['image']) || !is_file(__DIR__ . '/../images/' . $service['image']);
}

function ce_service_display_name(array $item): string
{
    $info = ce_service_for_item($item);
    return $info['name'] ?? (string)$item['name'];
}

function ce_service_rupees(float $amount): string
{
    $precision = abs($amount - round($amount)) < 0.00001 ? 0 : 2;
    return number_format($amount, $precision);
}
