<?php
/**
 * Living Skies Ledger — launch pack (brand build, Dec 2026).
 * Seeded once by `PP_SITE=living-skies-ledger php tools/seed-launch.php`.
 *
 * Province-wide flagship for Saskatchewan, paralleling the Bison Bulletin
 * in Manitoba. Identity: Cypress Green #0A4A2E, Harvest Gold #D49B1A, Big
 * Sky Cobalt #1E568A, Western Red Lily #9E2A2B, Linen Cloud #F8F7F2, and
 * Wheat Wash #F2ECD9; the Saskatchewan Horizon Seal (2/3 living sky, 1/3
 * survey-grid prairie); Source Serif 4 authority paired with Source Sans 3
 * and IBM Plex Mono ledger telemetry.
 *
 * Domains: livingskiesledger.ca (primary) and livingskiesledger.com —
 * confirm registration and DNS before live launch.
 *
 * INAUGURAL SERVICE CONTENT ONLY — six signed launch notes ABOUT the paper
 * (mission, provincial beat coverage, desk methods, how to reach the
 * newsroom); zero invented news. Explicit `lsl-` slug prefix throughout.
 */

return [

    'domains' => ['livingskiesledger.ca', 'www.livingskiesledger.ca', 'livingskiesledger.com', 'www.livingskiesledger.com'],

    'desks' => [
        ['name' => 'Saskatchewan',        'slug' => 'local-news',  'color' => '#0A4A2E', 'description' => 'Province-wide reporting from Estevan to La Ronge, Lloydminster to Yorkton.'],
        ['name' => 'Legislature',         'slug' => 'politics',    'color' => '#0A4A2E', 'description' => 'The Legislative Assembly in Regina, Crown corporations, budgets and provincial policy.'],
        ['name' => 'Agriculture',         'slug' => 'agriculture', 'color' => '#8F6008', 'description' => 'Seeding, harvest, grain movement, canola & pulse markets, water and rural municipalities.'],
        ['name' => 'Resources & Economy', 'slug' => 'business',    'color' => '#1E568A', 'description' => 'Potash, uranium, energy, Crown utilities, rail logistics and Saskatchewan\'s working economy.'],
        ['name' => 'Communities',         'slug' => 'communities', 'color' => '#0A4A2E', 'description' => 'Small towns, northern hamlets, health care, schools and the people holding Saskatchewan together.'],
        ['name' => 'Opinion',             'slug' => 'opinion',     'color' => '#9E2A2B', 'description' => 'Signed columns and letters from across the province, always labelled.'],
    ],

    'settings' => [
        'site_title'         => 'Living Skies Ledger',
        'tagline'            => 'Across Saskatchewan. On the ledger.',
        'meta_description'   => 'Living Skies Ledger is an independent provincial newsroom covering Saskatchewan — Legislature, agriculture, potash, energy, communities and rural affairs.',
        'footer_line'        => 'Independent provincial journalism for all of Saskatchewan — from the Cypress Hills to the Athabasca Basin.',
        'contact_email'      => 'tips@livingskiesledger.ca',
        'newsletter_heading' => 'The Grid Road Brief',
        'newsletter_copy'    => 'Saskatchewan\'s provincial news every weekday morning — Legislature, markets, crop reports and rural communities before the day gets moving.',
        'regions'            => json_encode([
            'saskatoon'    => 'Saskatoon & Central',
            'regina'       => 'Regina & Qu\'Appelle',
            'southwest'    => 'Southwest & Cypress',
            'southeast'    => 'Southeast & Parkland',
            'northwest'    => 'Northwest & Battlefords',
            'northern-sk'  => 'Northern Saskatchewan',
        ]),
    ],

    'sources' => [
        ['CBC Saskatchewan',    'https://www.cbc.ca/webfeed/rss/rss-canada-saskatchewan', 'saskatoon'],
        ['Global Saskatoon',    'https://globalnews.ca/saskatoon/feed/',                  'saskatoon'],
        ['Global Regina',       'https://globalnews.ca/regina/feed/',                     'regina'],
        ['SaskToday',           'https://www.sasktoday.ca/rss',                           'saskatoon'],
    ],

    'stories' => [
        [
            'title'     => 'Across Saskatchewan. On the ledger.',
            'slug'      => 'lsl-first-editorial',
            'desk'      => 'opinion',
            'byline'    => 'The Editorial Board',
            'lede'      => 'Living Skies Ledger opens to cover the entire province as one connected beat — cities, rural municipalities, Crown utilities, and northern communities alike.',
            'body'      => '<p>A Saskatchewan ledger is a plain book: it records what came in, what went out, and who signed for it. Our masthead puts two-thirds sky above a converging grid road because that is how this province actually works — vast distances tied together by highways, rail lines, potash corridors, and communities that notice when decisions made in one corner land in another.</p><p>Provincial reporting fails when it treats Saskatchewan as only its two largest cities, or only its legislative scrum. This paper commits to the whole map: the Legislature in Regina, the research corridor in Saskatoon, the potash belt and Bakken patch, the RMs and grain terminals, and the northern lakes and highways beyond Prince Albert.</p><p>Hold us to three standards: primary filings and budgets before spin, dated corrections at the top of any story where we miss, and signed opinion kept strictly separate from news. Tips sent to <a href="mailto:tips@livingskiesledger.ca">tips@livingskiesledger.ca</a> are read by the newsroom.</p>',
            'featured'  => 1,
            'published' => '2026-12-02 17:00:00',
            'tags'      => 'From the Ledger',
        ],
        [
            'title'     => 'How Living Skies Ledger covers the province',
            'slug'      => 'lsl-how-we-work',
            'desk'      => 'local-news',
            'byline'    => 'The Newsroom',
            'lede'      => 'A guide to our six provincial desks, how we source every story from public records, and how we work alongside our sister city paper in Regina.',
            'body'      => '<p>Saskatchewan is the front door for breaking provincial news. Legislature tracks bills, Crown corporation financials, and public accounts. Agriculture follows seeding, harvest, rail movement, crop insurance and water management. Resources &amp; Economy covers potash, uranium, energy and labour. Communities reaches into small towns and northern hamlets. Opinion is always signed and labelled.</p><p>Every desk follows one rulebook: agendas, statutes, filings and named sources first, with numbers that state where they came from. This first edition introduces the paper rather than inventing local news; live reporting begins as the newsroom files.</p>',
            'published' => '2026-12-02 16:40:00',
            'tags'      => 'From the Ledger',
        ],
        [
            'title'     => 'Agriculture, grain and water: why farm reporting sits on page one',
            'slug'      => 'lsl-agriculture-desk-note',
            'desk'      => 'agriculture',
            'byline'    => 'The Newsroom',
            'lede'      => 'In Saskatchewan, agriculture is not a niche trade beat — it is the province\'s weather, rail network, rural tax base and export spine.',
            'body'      => '<p>When moisture runs short in the southwest, when rail car turnarounds slip in January, or when canola and lentil tariffs shift overseas, the shock moves from the yard straight into municipal budgets and main-street storefronts across the province.</p><p>Our Agriculture desk tracks crop reports, rail metrics, watershed boards, and farm-gate economics using primary data — and invites producers, agronomists, RM councillors and elevator operators to reach us at <a href="mailto:tips@livingskiesledger.ca">tips@livingskiesledger.ca</a>.</p>',
            'published' => '2026-12-02 16:20:00',
            'tags'      => 'From the Ledger',
        ],
        [
            'title'     => 'Potash, uranium, Crowns and the real provincial ledger',
            'slug'      => 'lsl-economy-desk-note',
            'desk'      => 'business',
            'byline'    => 'The Newsroom',
            'lede'      => 'How our Resources & Economy desk reads provincial budgets, Crown utility rate filings, and resource royalty reports.',
            'body'      => '<p>Saskatchewan\'s public finances ride on potash royalties, uranium production, oil and gas, agriculture exports, and the balance sheets of SaskPower, SaskEnergy, SaskTel and SGI. Covering them clearly means reading the actual filings rather than repeating news releases.</p><p>Every economic story we publish states its source documents and explains what the figures mean for households, ratepayers and workers across the province.</p>',
            'published' => '2026-12-02 16:00:00',
            'tags'      => 'From the Ledger',
        ],
        [
            'title'     => 'Reading the Legislature without the noise',
            'slug'      => 'lsl-legislature-desk-note',
            'desk'      => 'politics',
            'byline'    => 'The Newsroom',
            'lede'      => 'Bills, committee transcripts, provincial auditor reports and order-in-council filings come first on our Legislature desk.',
            'body'      => '<p>Question period clips rarely tell readers what actually changed in law or spending. Our Legislature desk starts with the text of bills, Public Accounts volumes, Provincial Auditor chapters and Orders in Council — showing who voted for what and what it costs.</p>',
            'published' => '2026-12-02 15:40:00',
            'tags'      => 'From the Ledger',
        ],
        [
            'title'     => 'Tips, corrections and reaching our newsroom from anywhere in 306 or 639',
            'slug'      => 'lsl-service-note',
            'desk'      => 'communities',
            'byline'    => 'The Newsroom',
            'lede'      => 'How to send a tip from any town or RM in Saskatchewan, how corrections are published, and what we protect.',
            'body'      => '<p>Whether you live in Swift Current, Moose Jaw, Prince Albert, Yorkton, Weyburn, Estevan, North Battleford, Meadow Lake, La Ronge or an RM in between, send news tips and public notices to <a href="mailto:tips@livingskiesledger.ca">tips@livingskiesledger.ca</a>.</p><p>If you need to speak off the record or remain unnamed, tell us before sharing details so we can agree on ground rules. When we get a fact wrong, the correction runs dated at the top of the story and stays on the record.</p>',
            'published' => '2026-12-02 15:20:00',
            'tags'      => 'From the Ledger',
        ],
    ],
];
