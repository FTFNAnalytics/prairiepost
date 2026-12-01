<?php
/**
 * Terminal City Times — launch pack (foundation build, Sep 2026; on
 * Toronto Telegraph's design since 1 Dec 2026, by the owner's order).
 * Seeded once by `PP_SITE=terminal-city-times php tools/seed-launch.php`,
 * at launch: see DEPLOY-TERMINALCITY.md.
 *
 * "Terminal City" is Vancouver's railway-era nickname: the end of
 * steel, where the line meets the Pacific. The paper is the city's
 * broadsheet of record; The Burrard Brief is its quick-read sibling.
 *
 * THE INAUGURAL EDITION is six launch notes, one per desk: the editorial
 * board's opening piece on Opinion and a method note on each other desk.
 * Every one is about the paper itself, true by construction: no events,
 * votes, figures or human bylines, and links only to pages this paper
 * serves (CLAUDE.md debt item 1). Each is dated when the seeder runs.
 *
 * No contact_email: tips go through /tips, and the domain has no mail.
 *
 * Desk self-sufficiency: all six desks exist network-wide (Portage's
 * first seed created `arts` on 29 Sep); all are listed so the pack
 * stands alone.
 */

$ago = fn (string $offset): string => date('Y-m-d H:i:s', strtotime($offset));

return [

    /* Every public hostname this paper answers on. The seeder writes these
       into the domains table, which bootstrap resolves tenants from. */
    'domains' => ['terminalcitytimes.ca', 'www.terminalcitytimes.ca'],

    'desks' => [
        ['name' => 'Local News', 'slug' => 'local-news', 'color' => '#8C2F1B', 'description' => 'Vancouver from the waterfront up: neighbourhoods, housing, and the people the city is built of.'],
        ['name' => 'City Hall',  'slug' => 'city-hall',  'color' => '#8C2F1B', 'description' => 'Council, the park board and the budget, read from the record.'],
        ['name' => 'Business',   'slug' => 'business',   'color' => '#8C2F1B', 'description' => 'The port, the towers, and the ledger of a trading city.'],
        ['name' => 'Arts',       'slug' => 'arts',       'color' => '#8C2F1B', 'description' => 'Stages, galleries, screens and the writers\' rooms of the West Coast.'],
        ['name' => 'Sports',     'slug' => 'sports',     'color' => '#8C2F1B', 'description' => 'The Canucks, the Lions, the Whitecaps, and every rink and pitch in between.'],
        ['name' => 'Opinion',    'slug' => 'opinion',    'color' => '#8C2F1B', 'description' => 'Signed columns and letters, always labelled. The editorial position is the board\'s alone.'],
    ],

    'settings' => [
        'site_title'         => 'Terminal City Times',
        'tagline'            => 'News from the end of steel',
        'meta_description'   => 'Terminal City Times is Vancouver\'s broadsheet of record — city hall, the port, the arts and the neighbourhoods, reported where the line meets the Pacific.',
        'footer_line'        => 'Vancouver\'s broadsheet of record, printed where the line ends.',
        'newsletter_heading' => 'The Morning Departure',
        'newsletter_copy'    => 'The Times\' front page in your inbox every weekday morning — what Vancouver decided, built and argued about, before the first SeaBus sails.',
        'regions'            => json_encode([
            'vancouver' => 'Vancouver',
            'bc'        => 'British Columbia',
        ]),
    ],

    /* The dashboard's story-idea feed (write-nothing wire pull). Each
       answered with RSS on 1 Dec 2026. */
    'sources' => [
        ['The Tyee',             'https://thetyee.ca/rss2.xml',            'vancouver'],
        ['Vancouver Is Awesome', 'https://www.vancouverisawesome.com/rss', 'vancouver'],
        ['Global BC',            'https://globalnews.ca/bc/feed/',         'bc'],
    ],

    /* The inaugural edition: six launch notes about the paper itself,
       newest first, dated at seed time. */
    'stories' => [
        [
            'title'     => 'A broadsheet for the end of steel',
            'slug'      => 'terminal-city-first-editorial',
            'desk'      => 'opinion',
            'byline'    => 'The Editorial Board',
            'lede'      => 'Terminal City Times opens as a newspaper of record for Vancouver. Here is what that commits this newsroom to.',
            'body'      => '<p>Terminal City was Vancouver\'s nickname from the days the transcontinental railway ended here: the end of steel, where the line meets the Pacific. This paper takes the name because it is about this city, read closely and from the record.</p><p>Terminal City Times covers Vancouver: its council and its budget, the port and the people who work it, its neighbourhoods and its housing, its stages and its teams. We work from records before characterizations, name our sources wherever we can, and say where every number comes from. When we get something wrong, the correction runs at the top of the story, dated; our <a href="/corrections">corrections page</a> lists them all.</p><p>Opinion, this page included, is always signed and always labelled. And the newsroom wants to hear from you: tips sent through our <a href="/tips">tips form</a> go straight to the newsroom, and the form keeps only what you type.</p>',
            'featured'  => 1,
            'published' => $ago('-5 minutes'),
            'tags'      => 'From Terminal City Times',
        ],
        [
            'title'     => 'How Terminal City Times works',
            'slug'      => 'terminal-city-how-we-work',
            'desk'      => 'local-news',
            'byline'    => 'The Newsroom',
            'lede'      => 'A guide to this paper\'s desks and the rules every story files under.',
            'body'      => '<p>Local News is the city\'s front page: the neighbourhoods, the housing and the people Vancouver is built of. City Hall reads council and its committees from the agenda and the record. Business &amp; Markets covers how a trading city makes its living, from the port to the towers to the shops. Arts takes the city\'s stages, galleries, screens and writers seriously. Sports runs from the professional clubs to the community game. Opinion is signed and labelled, always.</p><p>The rules are the same at every desk: documents and records first, named sources wherever possible, and a clear line between reporting and opinion. Times on Terminal City Times are Vancouver time.</p><p>This first edition is about the paper rather than the city. An honest introduction beats manufactured news, and the reporting starts as the newsroom files.</p>',
            'published' => $ago('-25 minutes'),
            'tags'      => 'From Terminal City Times',
        ],
        [
            'title'     => 'City Hall, from the agenda to the record',
            'slug'      => 'terminal-city-city-hall-desk',
            'desk'      => 'city-hall',
            'byline'    => 'The Newsroom',
            'lede'      => 'How this desk covers Vancouver city council and its committees.',
            'body'      => '<p>City Hall starts with the agenda and ends with the record. Before a meeting, this desk reads what council and its committees are being asked to decide. After it, the story says what was decided, who moved it, how the vote went, and what the staff report says it will cost.</p><p>Where a decision changes a street, a bus route, a zoning rule or a tax bill, the story says so in plain words, and links to the source document wherever the city publishes one. When council defers or amends an item, the desk reports that too: the record is the story, including the parts that stall.</p><p>If you know of a council matter that deserves a closer look, send it through our <a href="/tips">tips form</a>.</p>',
            'published' => $ago('-45 minutes'),
            'tags'      => 'From Terminal City Times',
        ],
        [
            'title'     => 'How a trading city makes its living',
            'slug'      => 'terminal-city-business-desk',
            'desk'      => 'business',
            'byline'    => 'The Newsroom',
            'lede'      => 'What the Business & Markets desk covers, and how it reports.',
            'body'      => '<p>Business &amp; Markets follows how Vancouver makes its living: the port and what moves through it, the towers and the land under them, the employers large and small, and the shops on the high streets.</p><p>The desk reports from filings, published accounts and named sources. A company\'s announcement is news when the record behind it is, and a story says which is which. Figures always say where they came from.</p><p>If your business, or your job, is part of a story this desk should be telling, our <a href="/tips">tips form</a> reaches the newsroom directly.</p>',
            'published' => $ago('-65 minutes'),
            'tags'      => 'From Terminal City Times',
        ],
        [
            'title'     => 'The city\'s stages, galleries and screens',
            'slug'      => 'terminal-city-arts-desk',
            'desk'      => 'arts',
            'byline'    => 'The Newsroom',
            'lede'      => 'How the Arts desk covers Vancouver\'s culture.',
            'body'      => '<p>The Arts desk takes Vancouver\'s culture seriously: its stages and galleries, its screens and studios, and the writers who work here.</p><p>The desk previews what is coming, reports what happened, and explains the decisions that shape the city\'s cultural life: funding, venues and who gets to use them. Reviews are always signed and labelled as reviews, and listings say where they came from.</p><p>Artists, venues and organizers: send what is coming up through our <a href="/tips">tips form</a>.</p>',
            'published' => $ago('-85 minutes'),
            'tags'      => 'From Terminal City Times',
        ],
        [
            'title'     => 'From the big clubs to the community game',
            'slug'      => 'terminal-city-sports-desk',
            'desk'      => 'sports',
            'byline'    => 'The Newsroom',
            'lede'      => 'How the Sports desk covers the city\'s teams and athletes.',
            'body'      => '<p>Sports covers the teams and athletes of Vancouver, from the professional clubs that play in front of the whole city to the community leagues on its rinks, courts and pitches.</p><p>Results are reported as they are recorded, and the desk tells the stories behind them: the volunteers who keep leagues running, the athletes on their way up, and the decisions about facilities and funding that shape who gets to play.</p><p>Know a team or an athlete this desk should hear about? Send it through our <a href="/tips">tips form</a>.</p>',
            'published' => $ago('-105 minutes'),
            'tags'      => 'From Terminal City Times',
        ],
    ],
];
