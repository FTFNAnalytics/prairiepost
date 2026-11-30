<?php
/**
 * Citadel Courier — launch pack (foundation, Nov 2026; brand package
 * applied 28 Nov 2026). Seeded once by
 * `PP_SITE=citadel-courier php tools/seed-launch.php`, at launch. Never
 * before: see DEPLOY-CITADEL.md.
 *
 * The tagline is the package's homepage line under the wordmark and the
 * footer line its homepage footer; the footprint is its README's, "Halifax
 * and Nova Scotia". The desk colour is its Nova Scotia Blue. The owner's
 * answers of 30 Nov 2026: the paper reports on Halifax and Nova Scotia,
 * overlapping The Easterly is fine, and the newsletter needs no name of
 * its own ("Sign up for our newsletter").
 *
 * THE INAUGURAL EDITION is six launch notes, one per desk: the editorial
 * board's opening piece on Opinion and a method note on each other desk.
 * Every one is about the paper itself, true by construction: no events,
 * votes, figures or human bylines, and links only to pages this paper
 * serves (CLAUDE.md debt item 1). Each is dated when the seeder runs.
 *
 * Covers: Halifax and Nova Scotia. Named for the Halifax Citadel, the star-shaped fort on the hill above the harbour.
 *
 * Domains: unregistered when this was written (RDAP, 28 Nov 2026).
 * The owner registers them before any launch; a different hostname
 * in the brand package is a question for the owner, not a fix to apply.
 *
 * Desk self-sufficiency: every desk the pack lists already exists
 * network-wide; all are listed so the pack stands alone. palette.json
 * labels them for this paper (desk_labels).
 */

$ago = fn (string $offset): string => date('Y-m-d H:i:s', strtotime($offset));

return [

    /* Every public hostname this paper answers on. The seeder writes these
       into the domains table, which bootstrap resolves tenants from. */
    'domains' => ['citadelcourier.ca', 'www.citadelcourier.ca'],

    'desks' => [
        ['name' => 'Local News', 'slug' => 'local-news', 'color' => '#0047B6', 'description' => 'Halifax and the communities around the harbour: neighbourhoods, housing, transit and the people who live here.'],
        ['name' => 'City Hall', 'slug' => 'city-hall', 'color' => '#0047B6', 'description' => 'Halifax Regional Council and its committees, read from the agenda and the record.'],
        ['name' => 'Politics', 'slug' => 'politics', 'color' => '#0047B6', 'description' => 'Province House and the government of Nova Scotia, and what their decisions mean for Halifax and the province.'],
        ['name' => 'Business', 'slug' => 'business', 'color' => '#0047B6', 'description' => 'The port, the trades and the shops: how Halifax and Nova Scotia make their living.'],
        ['name' => 'Sports', 'slug' => 'sports', 'color' => '#0047B6', 'description' => 'The teams and athletes of Halifax and Nova Scotia, from the junior rinks to the pitch.'],
        ['name' => 'Opinion', 'slug' => 'opinion', 'color' => '#0047B6', 'description' => 'Signed columns and letters, always labelled as opinion.'],
    ],

    'settings' => [
        'site_title' => 'Citadel Courier',
        'tagline' => 'Halifax • Nova Scotia',
        'meta_description' => 'Citadel Courier covers Halifax and Nova Scotia: the city, council, Province House, the port and the people around the harbour.',
        'footer_line' => 'News that matters, from where you live.',
        'newsletter_heading' => 'Sign up for our newsletter',
        'newsletter_copy' => 'The Courier\'s front page in your inbox: what Halifax and Nova Scotia decided, built and argued about.',
        'regions' => json_encode([
            'halifax' => 'Halifax',
            'nova-scotia' => 'Nova Scotia',
        ], JSON_UNESCAPED_UNICODE),
    ],

    /* The dashboard's story-idea feed (write-nothing wire pull). Each
       answered with RSS on 28 Nov 2026. */
    'sources' => [
        ['CBC Nova Scotia', 'https://www.cbc.ca/webfeed/rss/rss-canada-novascotia', 'nova-scotia'],
        ['Global Halifax', 'https://globalnews.ca/halifax/feed/', 'halifax'],
        ['Halifax Examiner', 'https://www.halifaxexaminer.ca/feed/', 'halifax'],
    ],

    /* The inaugural edition: six launch notes about the paper itself,
       newest first, dated at seed time. */
    'stories' => [
        [
            'title'     => 'A newspaper for Halifax and Nova Scotia',
            'slug'      => 'citadel-first-editorial',
            'desk'      => 'opinion',
            'byline'    => 'The Editorial Board',
            'lede'      => 'Citadel Courier opens as a newspaper for Halifax and the province around it. Here is what that commits this newsroom to.',
            'body'      => '<p>This paper takes its name from the Halifax Citadel, the fort on the hill above the harbour. A citadel is built to see a long way, and that is the job: to watch Halifax and Nova Scotia closely, and to tell readers plainly what we find.</p><p>Citadel Courier covers the city and its council, Province House and the government of Nova Scotia, the port and the people who work it, and the communities across the province. We work from records before characterizations, name our sources wherever we can, and say where every number comes from. When we get something wrong, the correction runs at the top of the story, dated; our <a href="/corrections">corrections page</a> lists them all.</p><p>Opinion, this page included, is always signed and always labelled. And the newsroom wants to hear from you: tips sent through our <a href="/tips">tips form</a> go straight to the newsroom, and the form keeps only what you type.</p>',
            'featured'  => 1,
            'published' => $ago('-5 minutes'),
            'tags'      => 'From Citadel Courier',
        ],
        [
            'title'     => 'How Citadel Courier works',
            'slug'      => 'citadel-how-we-work',
            'desk'      => 'local-news',
            'byline'    => 'The Newsroom',
            'lede'      => 'A guide to this paper\'s desks and the rules every story files under.',
            'body'      => '<p>Halifax is the city desk: the neighbourhoods around the harbour, housing, transit and the people who live here. City Hall reads Halifax Regional Council and its committees from the agenda and the record. Province follows Province House and the government of Nova Scotia. Business covers how Halifax and the province make their living, from the port to the trades and the shops. Sports runs from the junior rinks to the pitch. Opinion is signed and labelled, always.</p><p>The rules are the same at every desk: documents and records first, named sources wherever possible, and a clear line between reporting and opinion. Times on Citadel Courier are Atlantic time.</p><p>This first edition is about the paper rather than the city. An honest introduction beats manufactured news, and the reporting starts as the newsroom files.</p>',
            'published' => $ago('-25 minutes'),
            'tags'      => 'From Citadel Courier',
        ],
        [
            'title'     => 'City Hall, read from the record',
            'slug'      => 'citadel-city-hall-desk',
            'desk'      => 'city-hall',
            'byline'    => 'The Newsroom',
            'lede'      => 'How this desk covers Halifax Regional Council and its committees.',
            'body'      => '<p>City Hall starts with the agenda and ends with the record. Before a meeting, this desk reads what council and its committees are being asked to decide. After it, the story says what was decided, who moved it, how the vote went, and what the staff report says it will cost.</p><p>Where a decision changes a street, a bus route or a tax bill, the story says so in plain words, and links to the source document wherever the city publishes one. When council defers or amends an item, we report that too: the record is the story, including the parts that stall.</p><p>If you know of a council matter that deserves a closer look, send it through our <a href="/tips">tips form</a>.</p>',
            'published' => $ago('-45 minutes'),
            'tags'      => 'From Citadel Courier',
        ],
        [
            'title'     => 'Province House, on the record',
            'slug'      => 'citadel-province-desk',
            'desk'      => 'politics',
            'byline'    => 'The Newsroom',
            'lede'      => 'How this desk covers the legislature and the government of Nova Scotia.',
            'body'      => '<p>The Province desk follows Province House and the government of Nova Scotia: bills and the votes on them, budgets and what they fund, and the decisions that reach Halifax and the communities beyond it.</p><p>The desk reports what a government said and what it did, and keeps the two apart. Spending is reported with where the figure comes from. Claims made in the legislature are checked against the record before they are repeated as fact.</p><p>Every political column on this site sits on the Opinion desk, signed and labelled. News stories on this desk carry no party\'s view but the record\'s.</p>',
            'published' => $ago('-65 minutes'),
            'tags'      => 'From Citadel Courier',
        ],
        [
            'title'     => 'How Halifax and Nova Scotia make their living',
            'slug'      => 'citadel-business-desk',
            'desk'      => 'business',
            'byline'    => 'The Newsroom',
            'lede'      => 'What the Business desk covers, and how it reports.',
            'body'      => '<p>Business follows how Halifax and Nova Scotia make their living: the port and the ships that use it, the trades, the employers large and small, and the shops on the main streets.</p><p>The desk reports from filings, published accounts and named sources. A company\'s announcement is news when the record behind it is, and a story says which is which. Figures always say where they came from.</p><p>If your business, or your job, is part of a story this desk should be telling, our <a href="/tips">tips form</a> reaches the newsroom directly.</p>',
            'published' => $ago('-85 minutes'),
            'tags'      => 'From Citadel Courier',
        ],
        [
            'title'     => 'From the junior rinks to the pitch',
            'slug'      => 'citadel-sports-desk',
            'desk'      => 'sports',
            'byline'    => 'The Newsroom',
            'lede'      => 'How the Sports desk covers the teams and athletes of Halifax and Nova Scotia.',
            'body'      => '<p>Sports covers the teams and athletes of Halifax and Nova Scotia, from the junior rinks and school fields to the clubs that play in front of the whole city.</p><p>Results are reported as they are recorded, and the desk tells the stories behind them: the volunteers who keep leagues running, the athletes on their way up, and the decisions about facilities and funding that shape who gets to play.</p><p>Know a team or an athlete this desk should hear about? Send it through our <a href="/tips">tips form</a>.</p>',
            'published' => $ago('-105 minutes'),
            'tags'      => 'From Citadel Courier',
        ],
    ],
];
