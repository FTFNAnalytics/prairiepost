<?php
/**
 * The Winnipeg Watchman — launch pack (Dec 2026).
 * Seeded once by `PP_SITE=winnipeg-watchman php tools/seed-launch.php`.
 *
 * Identity: Patinated Copper-Teal #1B3B3F, Nightwatch Slate #0F2427,
 * Golden Boy Brass #C88A2E, Tyndall Slate #3B5B63, and Limestone Wash
 * #F4F2EC — inspired by the Manitoba Legislative Building dome, Golden
 * Boy, and Tyndall limestone. Watchman Lantern & Forks crest.
 *
 * INAUGURAL SERVICE CONTENT ONLY — six launch notes ABOUT the paper,
 * true by construction; no invented local events, votes or figures.
 */

return [

    /* CONFIRM THE REGISTERED DOMAIN before live nginx/Certbot launch. */
    'domains' => ['winnipegwatchman.ca', 'www.winnipegwatchman.ca'],

    'desks' => [
        ['name' => 'City Hall', 'slug' => 'city-hall', 'color' => '#1B3B3F', 'description' => '510 Main Street, council committees, recorded votes, and bylaws.'],
        ['name' => 'Courts',    'slug' => 'courts',    'color' => '#3B5B63', 'description' => 'Winnipeg courts, policing oversight, and public-safety filings.'],
        ['name' => 'Business',  'slug' => 'business',  'color' => '#C88A2E', 'description' => 'Public money, tenders, audits, and Winnipeg economic reporting.'],
        ['name' => 'Housing',   'slug' => 'housing',   'color' => '#1B3B3F', 'description' => 'Rent, development approvals, zoning, and neighbourhood growth.'],
        ['name' => 'Transit',   'slug' => 'transit',   'color' => '#3B5B63', 'description' => 'Winnipeg Transit, bridges, roads, and active transportation.'],
        ['name' => 'Opinion',   'slug' => 'opinion',   'color' => '#C88A2E', 'description' => 'Signed commentary and letters, always clearly labelled.'],
    ],

    'settings' => [
        'automated_byline'   => 'Watchman Newsroom',
        'site_title'         => 'The Winnipeg Watchman',
        'tagline'            => 'Eyes on the Forks. Accountable to Winnipeg.',
        'meta_description'   => 'The Winnipeg Watchman is an independent civic watchdog newsroom for Winnipeg: City Hall, courts and police, public money, housing, and transit.',
        'footer_line'        => 'Independent civic watchdog reporting for Winnipeg and Manitoba. On the record.',
        'contact_email'      => 'tips@winnipegwatchman.ca',
        'newsletter_heading' => 'The Morning Watch',
        'newsletter_copy'    => 'City Hall agendas, public-money filings, courts, housing, and transit — in your inbox every weekday morning.',
        'regions'            => json_encode([
            'winnipeg' => 'Winnipeg',
            'manitoba' => 'Manitoba',
        ]),
    ],

    'sources' => [
        ['CBC Manitoba',    'https://www.cbc.ca/webfeed/rss/rss-canada-manitoba', 'manitoba'],
        ['Global Winnipeg', 'https://globalnews.ca/winnipeg/feed/',               'winnipeg'],
    ],

    'stories' => [
        [
            'title'     => "Eyes on the Forks. Watching the city's business.",
            'slug'      => 'watchman-first-editorial',
            'desk'      => 'opinion',
            'byline'    => 'The Editorial Board',
            'lede'      => 'The Winnipeg Watchman launches as an independent civic watchdog newsroom focused on City Hall, public money, courts, housing, and transit.',
            'body'      => '<p>Every city needs a newsroom willing to sit through the committee agenda, read the tender appendix, and keep a public record after the press conference ends. That is the entire premise of The Winnipeg Watchman.</p><p>Our crest pairs a brass watchman\'s lantern with the twin chevrons of The Forks — the meeting place of the Red and Assiniboine rivers. Our beat is Winnipeg\'s public institutions: 510 Main Street, the courts, policing, public budgets, housing approvals, and the transit and infrastructure residents rely on daily.</p><p>Hold us to three straightforward standards. Tips sent to <a href="mailto:tips@winnipegwatchman.ca">tips@winnipegwatchman.ca</a> are read by the newsroom. When we make an error, the correction runs prominently and dated at the top of the story. And opinion is always signed and separated from reporting.</p>',
            'featured'  => 1,
            'published' => '2026-12-17 17:00:00',
            'tags'      => 'From the Watchman',
        ],
        [
            'title'     => 'How the Watchman covers 510 Main Street',
            'slug'      => 'watchman-city-hall-desk',
            'desk'      => 'city-hall',
            'byline'    => 'Watchman Newsroom',
            'lede'      => 'Agendas, standing committees, recorded votes, and the paper trail behind every major bylaw in Winnipeg.',
            'body'      => '<p>Most consequential decisions in Winnipeg are shaped long before a final council vote — in standing policy committees, executive policy committee meetings, and administrative reports published in advance.</p><p>The City Hall desk tracks those primary filings first, cites where every figure comes from, and stays with major decisions through implementation rather than stopping at the announcement.</p>',
            'published' => '2026-12-17 16:40:00',
            'tags'      => 'From the Watchman',
        ],
        [
            'title'     => 'Following public money across Winnipeg',
            'slug'      => 'watchman-public-money-desk',
            'desk'      => 'business',
            'byline'    => 'Watchman Newsroom',
            'lede'      => 'Infrastructure tenders, capital budgets, reserve funds, utility rates, and audit reports — grounded in primary records.',
            'body'      => '<p>The Public Money desk examines how Winnipeg raises and spends tax dollars and utility fees. From multi-year capital forecasts to sole-source contracts and auditor reports, our reporting starts with the official numbers and puts them in plain English for taxpayers.</p>',
            'published' => '2026-12-17 16:20:00',
            'tags'      => 'From the Watchman',
        ],
        [
            'title'     => 'Our standards for courts and accountability reporting',
            'slug'      => 'watchman-courts-standards',
            'desk'      => 'courts',
            'byline'    => 'Watchman Newsroom',
            'lede'      => 'Named sources, verified court filings, and a strict line between confirmed facts and allegations.',
            'body'      => '<p>Justice and public-safety reporting carries real weight. The Courts &amp; Police desk relies on open court records, official tribunal rulings, and verified documents, distinguishing clearly between unproven allegations and proven findings.</p>',
            'published' => '2026-12-17 16:00:00',
            'tags'      => 'From the Watchman',
        ],
        [
            'title'     => 'Covering housing and transit where Winnipeg lives',
            'slug'      => 'watchman-housing-transit-desk',
            'desk'      => 'housing',
            'byline'    => 'Watchman Newsroom',
            'lede'      => 'Zoning changes, infill debates, rent pressures, bridges, and the bus network that connects every quadrant of the city.',
            'body'      => '<p>How Winnipeg builds homes and moves people are two halves of the same civic story. Our Housing and Transit desks follow development applications, infrastructure maintenance, transit reliability, and winter accessibility across every neighbourhood.</p>',
            'published' => '2026-12-17 15:40:00',
            'tags'      => 'From the Watchman',
        ],
        [
            'title'     => 'Send a confidential tip to the Watchman newsroom',
            'slug'      => 'watchman-tips-and-corrections',
            'desk'      => 'city-hall',
            'byline'    => 'Watchman Newsroom',
            'lede'      => 'How to reach our reporters, share public-interest records, or request a correction.',
            'body'      => '<p>Have a document, meeting item, or public-interest story we should examine? Email <a href="mailto:tips@winnipegwatchman.ca">tips@winnipegwatchman.ca</a> or use our unlogged <a href="/tips">news tips page</a>. If you need to speak confidentially, say so before sharing identifying details.</p><p>Correction requests go to the same address with "Correction" in the subject line. Verified errors are corrected promptly and transparently.</p>',
            'published' => '2026-12-17 15:20:00',
            'tags'      => 'From the Watchman',
        ],
    ],
];
