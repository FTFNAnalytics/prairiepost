<?php
/**
 * Regina Record — launch pack (brand build, Dec 2026).
 * Seeded once by `PP_SITE=regina-record php tools/seed-launch.php`.
 *
 * Capital-city paper for Regina, operating under the Living Skies Ledger
 * provincial umbrella. Identity: Wascana Slate #1A2B3C, Queen City Crimson
 * #8C2332, Tyndall Stone #C8B898, Wascana Teal #236B73, Limestone Paper
 * #FAF8F4, and Stone Wash #EFECE4; the Wascana Dome & Civic Seal; Playfair
 * Display nameplate paired with Inter headlines, Newsreader body, and IBM
 * Plex Mono civic metadata.
 *
 * Domains: reginarecord.ca (primary) and reginarecord.com — confirm
 * registration and DNS before live launch.
 *
 * INAUGURAL SERVICE CONTENT ONLY — six signed launch notes ABOUT the paper;
 * zero invented news. Explicit `regina-` slug prefix throughout.
 */

return [

    'domains' => ['reginarecord.ca', 'www.reginarecord.ca', 'reginarecord.com', 'www.reginarecord.com'],

    'desks' => [
        ['name' => 'Regina',   'slug' => 'local-news', 'color' => '#1A2B3C', 'description' => 'City hall, transit, neighbourhoods, policing, schools and daily civic life in the Queen City.'],
        ['name' => 'Politics', 'slug' => 'politics',   'color' => '#8C2332', 'description' => 'Provincial politics from Wascana Park and how decisions at the Legislature land on Regina.'],
        ['name' => 'Business', 'slug' => 'business',   'color' => '#1A2B3C', 'description' => 'Downtown revitalization, housing, retail corridors, Crown employers and local enterprise.'],
        ['name' => 'Sports',   'slug' => 'sports',     'color' => '#236B73', 'description' => 'The Roughriders, the Pats, the Cougars & Rams, and Regina\'s community rinks and fields.'],
        ['name' => 'Culture',  'slug' => 'culture',    'color' => '#1A2B3C', 'description' => 'Cathedral arts, the MacKenzie, Globe Theatre, live music and Queen City food and makers.'],
        ['name' => 'Opinion',  'slug' => 'opinion',    'color' => '#8C2332', 'description' => 'Signed columns and letters from Regina readers, always labelled.'],
    ],

    'settings' => [
        'site_title'         => 'Regina Record',
        'tagline'            => 'The Queen City. On the record.',
        'meta_description'   => 'Regina Record is an independent digital newsroom for Regina, Saskatchewan — city council, Wascana politics, local business, Riders & Pats sports, and culture.',
        'footer_line'        => 'Independent civic reporting for Regina — from Cathedral and Lakeview to North Central, Warehouse District and Harbour Landing.',
        'contact_email'      => 'tips@reginarecord.ca',
        'newsletter_heading' => 'The Wascana Morning',
        'newsletter_copy'    => 'Regina\'s civic news every weekday morning — council agendas, downtown, traffic, sports and what matters around the Queen City.',
        'regions'            => json_encode([
            'regina'       => 'Regina',
            'regina-metro' => 'Regina Metro & White City',
            'quappelle'    => 'Qu\'Appelle Valley',
        ]),
    ],

    'sources' => [
        ['CBC Saskatchewan', 'https://www.cbc.ca/webfeed/rss/rss-canada-saskatchewan', 'regina'],
        ['Global Regina',    'https://globalnews.ca/regina/feed/',                     'regina'],
        ['City of Regina',   'https://www.regina.ca/news/rss/',                        'regina'],
    ],

    'stories' => [
        [
            'title'     => 'The Queen City. On the record.',
            'slug'      => 'regina-first-editorial',
            'desk'      => 'opinion',
            'byline'    => 'The Editorial Board',
            'lede'      => 'Regina Record launches as an independent daily newsroom focused squarely on Henry Baker Hall, Wascana Park, and the neighbourhoods that make this city work.',
            'body'      => '<p>A capital city deserves a paper that reads the council packet before Wednesday\'s vote and follows up six months after the ribbon is cut. Regina Record opens with that exact mandate: clear, documented local journalism for the Queen City.</p><p>Our seal draws the Tyndall-stone dome above Wascana Lake\'s reflection because Regina\'s story lives where civic institutions meet everyday neighbourhoods — from Cathedral Village and Heritage to Lakeview, Rosemont, Eastview and Harbour Landing.</p><p>We will keep three promises in plain sight: public agendas and primary records before commentary; dated corrections at the top of any story where we get a fact wrong; and signed opinion strictly separated from reporting. Reach the newsroom anytime at <a href="mailto:tips@reginarecord.ca">tips@reginarecord.ca</a>.</p>',
            'featured'  => 1,
            'published' => '2026-12-02 17:00:00',
            'tags'      => 'From the Record',
        ],
        [
            'title'     => 'How Regina Record covers City Hall and the neighbourhoods',
            'slug'      => 'regina-how-we-work',
            'desk'      => 'local-news',
            'byline'    => 'The Newsroom',
            'lede'      => 'A look inside our six desks — from municipal budgets and transit to Mosaic Stadium and the Warehouse District.',
            'body'      => '<p>Regina is our local front door: city council, executive committee, planning commission, transit, policing, libraries and school boards. Politics covers the Legislature across Wascana Lake with an eye on how provincial decisions land on the capital. Business follows downtown, housing, local employers and civic infrastructure. Sports covers the Riders, the Pats, U of R athletics and community leagues. Culture tracks galleries, stages and festivals. Opinion is always signed and labelled.</p><p>This inaugural edition introduces the paper honestly rather than manufacturing stories. Daily local reporting begins as the newsroom files.</p>',
            'published' => '2026-12-02 16:40:00',
            'tags'      => 'From the Record',
        ],
        [
            'title'     => 'Riders, Pats, Cougars & community rinks: our Regina sports beat',
            'slug'      => 'regina-sports-desk-note',
            'desk'      => 'sports',
            'byline'    => 'The Newsroom',
            'lede'      => 'From Mosaic Stadium and the Brandt Centre to neighborhood outdoor rinks, Regina Record covers sport as a hometown beat.',
            'body'      => '<p>Game day in Regina runs through every corner of the city, whether it is thirty thousand fans filing into Mosaic Stadium, winter nights at the Brandt Centre, U of R Cougars and Rams matchups, or Saturday morning minor hockey.</p><p>Leagues, coaches, athletic directors and community associations across Regina: send schedules, results and contacts to <a href="mailto:tips@reginarecord.ca">tips@reginarecord.ca</a>.</p>',
            'published' => '2026-12-02 16:20:00',
            'tags'      => 'From the Record',
        ],
        [
            'title'     => 'Downtown, Scarth Street and the local business record',
            'slug'      => 'regina-business-desk-note',
            'desk'      => 'business',
            'byline'    => 'The Newsroom',
            'lede'      => 'Housing starts, commercial permits, Crown offices and independent storefronts: how our Business desk covers Regina\'s economy.',
            'body'      => '<p>Regina\'s economy is shaped by both its major institutional employers and the independent shops, builders and restaurants along Dewdney, Scarth Street, 13th Avenue and Albert. Our Business desk follows development filings, municipal tax policy and local openings and closures with transparent numbers.</p>',
            'published' => '2026-12-02 16:00:00',
            'tags'      => 'From the Record',
        ],
        [
            'title'     => 'From Globe Theatre to Cathedral Village: our Culture desk opens',
            'slug'      => 'regina-culture-desk-note',
            'desk'      => 'culture',
            'byline'    => 'The Newsroom',
            'lede'      => 'Regina\'s galleries, stages, festivals and independent venues deserve steady reporting — not just weekend calendar listings.',
            'body'      => '<p>From the MacKenzie Art Gallery and Globe Theatre to the Regina Folk Festival, Cathedral Village Arts Festival and local music rooms, Regina produces far more culture than outsiders realize. Tell our Culture desk what is coming up at <a href="mailto:tips@reginarecord.ca">tips@reginarecord.ca</a>.</p>',
            'published' => '2026-12-02 15:40:00',
            'tags'      => 'From the Record',
        ],
        [
            'title'     => 'News tips, corrections and how to reach Regina Record',
            'slug'      => 'regina-service-note',
            'desk'      => 'local-news',
            'byline'    => 'The Newsroom',
            'lede'      => 'Our standing service notice: how to send a tip, how we handle confidential sources, and how corrections run.',
            'body'      => '<p>Send tips, documents and community notices to <a href="mailto:tips@reginarecord.ca">tips@reginarecord.ca</a>. Every email is read by the newsroom. Tell us up front if you need to stay unnamed so we can explain how we protect confidential sources before anything is published.</p><p>Corrections: when we get something wrong, the correction runs dated at the top of the story and remains part of the permanent record. Put "Correction" in the subject line and our editors will verify and update promptly.</p>',
            'published' => '2026-12-02 15:20:00',
            'tags'      => 'From the Record',
        ],
    ],
];
