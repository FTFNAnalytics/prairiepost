<?php
/**
 * Le Memphré — launch pack (foundation, Nov 2026; brand guidelines
 * applied 28 Nov 2026). Seeded once by
 * `PP_SITE=memphre php tools/seed-launch.php`, at launch. Never before:
 * see DEPLOY-MEMPHRE.md.
 *
 * The owner's guidelines and draft site are in English; these words are
 * their lines in French (the tagline is the guidelines' subtitle, the
 * footer line the draft site's), and the footprint is theirs: Sherbrooke
 * and the Eastern Townships. The owner's answers of 30 Nov 2026: the paper
 * launches in French, and goes bilingual later; the serpent stays as
 * built; the domain is lememphre.ca, the one the package's addresses use.
 *
 * THE INAUGURAL EDITION is six launch notes, one per desk: the editorial
 * board's opening piece on Idées and a method note on each other desk.
 * Every one is about the paper itself, true by construction: no events,
 * votes, figures or human bylines, and links only to pages this paper
 * serves (CLAUDE.md debt item 1). Each is dated when the seeder runs.
 *
 * Covers: Sherbrooke and the Eastern Townships (Estrie), Magog and Lake Memphrémagog among them. Named for Memphré, the lake's legendary serpent.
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
    'domains' => ['lememphre.ca', 'www.lememphre.ca'],

    'desks' => [
        ['name' => 'Actualités', 'slug' => 'actualites', 'color' => '#1A747C', 'description' => 'Sherbrooke, Magog et les municipalités des Cantons-de-l’Est : les villes, les quartiers et les gens qui y vivent.'],
        ['name' => 'Économie', 'slug' => 'economie', 'color' => '#1A747C', 'description' => 'Les commerces, le tourisme et les entreprises de la région.'],
        ['name' => 'Environnement', 'slug' => 'environnement', 'color' => '#1A747C', 'description' => 'Les lacs, les rivières et les forêts de l’Estrie : la qualité de l’eau, la faune et le territoire.'],
        ['name' => 'Culture', 'slug' => 'culture-qc', 'color' => '#1A747C', 'description' => 'Les scènes, les festivals et les artistes de Sherbrooke et des Cantons-de-l’Est.'],
        ['name' => 'Sports', 'slug' => 'sports-qc', 'color' => '#1A747C', 'description' => 'Les équipes, les athlètes et le plein air de la région.'],
        ['name' => 'Idées', 'slug' => 'idees', 'color' => '#1A747C', 'description' => 'Chroniques et lettres signées, toujours identifiées comme opinions.'],
    ],

    'settings' => [
        'site_title' => 'Le Memphré',
        'tagline' => 'L’actualité de Sherbrooke et des Cantons-de-l’Est',
        'meta_description' => 'Le Memphré est un média d’information locale indépendant consacré à Sherbrooke et aux Cantons-de-l’Est : les villes, les lacs, l’économie et la culture de l’Estrie.',
        'footer_line' => 'L’information indépendante de Sherbrooke et des Cantons-de-l’Est.',
        'newsletter_heading' => 'L’infolettre du Memphré',
        'newsletter_copy' => 'La une du Memphré dans votre boîte courriel chaque matin de semaine : ce que Sherbrooke et les Cantons-de-l’Est ont décidé, construit et débattu.',
        'regions' => json_encode([
            'sherbrooke' => 'Sherbrooke',
            'magog' => 'Magog et le lac',
            'estrie' => 'Estrie',
        ], JSON_UNESCAPED_UNICODE),
    ],

    /* The dashboard's story-idea feed (write-nothing wire pull). Each
       answered with RSS on 28 Nov 2026; the Sherbrooke Record's with 10
       items. */
    'sources' => [
        ['Radio-Canada · Estrie', 'https://ici.radio-canada.ca/info/rss/regions/estrie/en-continu', 'estrie'],
        ['Le Reflet du Lac', 'https://www.lerefletdulac.com/feed/', 'magog'],
        ['Sherbrooke Record', 'https://www.sherbrookerecord.com/feed/', 'sherbrooke'],
    ],

    /* L’édition inaugurale : six notes de lancement sur le journal lui-même,
       de la plus récente à la plus ancienne, datées au moment du seed. */
    'stories' => [
        [
            'title'     => 'Un journal pour Sherbrooke et les Cantons-de-l’Est',
            'slug'      => 'memphre-premier-editorial',
            'desk'      => 'idees',
            'byline'    => 'Le comité de rédaction',
            'lede'      => 'Le Memphré naît comme le journal de Sherbrooke et des Cantons-de-l’Est. Voici à quoi cela engage la rédaction.',
            'body'      => '<p>Le journal tire son nom de Memphré, le serpent légendaire du lac Memphrémagog. Il couvre Sherbrooke, Magog et le lac, et les municipalités des Cantons-de-l’Est&nbsp;: les villes et leurs conseils, l’économie de la région, ses lacs et ses forêts, sa culture et ses sports.</p><p>Nous partons des documents plutôt que des impressions, nous nommons nos sources chaque fois que c’est possible, et chaque chiffre dit d’où il vient. Quand nous nous trompons, la correction paraît en tête de l’article, datée; notre <a href="/corrections">page des corrections</a> les rassemble toutes.</p><p>Les textes d’opinion, celui-ci compris, sont toujours signés et toujours identifiés comme tels. Et la rédaction veut vous entendre&nbsp;: les pistes envoyées par notre <a href="/tips">formulaire</a> arrivent directement à la rédaction, et le formulaire ne garde que ce que vous écrivez.</p>',
            'featured'  => 1,
            'published' => $ago('-5 minutes'),
            'tags'      => 'Le Memphré',
        ],
        [
            'title'     => 'Comment fonctionne Le Memphré',
            'slug'      => 'memphre-notre-fonctionnement',
            'desk'      => 'actualites',
            'byline'    => 'La rédaction',
            'lede'      => 'Un guide des rubriques du journal et des règles qui s’appliquent à chaque article.',
            'body'      => '<p>Actualités est la une de la région&nbsp;: Sherbrooke, Magog et les municipalités des Cantons-de-l’Est, leurs conseils, leurs quartiers et les gens qui y vivent. Économie couvre la façon dont la région gagne sa vie. Environnement suit les lacs, les rivières et les forêts de l’Estrie. Culture prend au sérieux les scènes, les festivals et les artistes. Sports va des équipes de la région au plein air. Idées publie des textes signés et identifiés, toujours.</p><p>Les règles sont les mêmes dans chaque rubrique&nbsp;: les documents d’abord, des sources nommées chaque fois que possible, et une frontière nette entre l’information et l’opinion. Les heures affichées sur Le Memphré sont à l’heure de l’Est.</p><p>Cette première édition parle du journal plutôt que de la région. Une présentation honnête vaut mieux que des nouvelles fabriquées, et le reportage commence avec les premiers articles de la rédaction.</p>',
            'published' => $ago('-25 minutes'),
            'tags'      => 'Le Memphré',
        ],
        [
            'title'     => 'Comment l’Estrie gagne sa vie',
            'slug'      => 'memphre-rubrique-economie',
            'desk'      => 'economie',
            'byline'    => 'La rédaction',
            'lede'      => 'Ce que couvre la rubrique Économie, et comment elle travaille.',
            'body'      => '<p>La rubrique Économie suit la façon dont Sherbrooke et les Cantons-de-l’Est gagnent leur vie&nbsp;: les commerces des rues principales, le tourisme autour des lacs, et les entreprises petites et grandes de la région.</p><p>Nous travaillons à partir des documents déposés, des états financiers publiés et de sources nommées. Une annonce d’entreprise devient une nouvelle quand des documents l’appuient, et l’article distingue toujours ce que l’entreprise affirme de ce que les documents établissent. Chaque chiffre dit d’où il vient.</p><p>Si votre entreprise, ou votre emploi, fait partie d’une histoire que cette rubrique devrait raconter, notre <a href="/tips">formulaire</a> joint directement la rédaction.</p>',
            'published' => $ago('-45 minutes'),
            'tags'      => 'Le Memphré',
        ],
        [
            'title'     => 'Les lacs, les rivières et les forêts',
            'slug'      => 'memphre-rubrique-environnement',
            'desk'      => 'environnement',
            'byline'    => 'La rédaction',
            'lede'      => 'Comment la rubrique Environnement couvre l’eau, la faune et le territoire de l’Estrie.',
            'body'      => '<p>La rubrique Environnement suit les lacs, les rivières et les forêts de l’Estrie&nbsp;: la qualité de l’eau, la faune, et les décisions qui touchent le territoire.</p><p>Nous rapportons les mesures publiées avec leur source, et nous expliquons ce qu’elles veulent dire et ce qu’elles ne disent pas. Quand une décision touche un lac ou une forêt, l’article dit qui l’a prise, sur la foi de quels documents, et ce qu’elle change.</p><p>Vous avez remarqué quelque chose sur votre lac ou votre rivière? Écrivez-nous par notre <a href="/tips">formulaire</a>.</p>',
            'published' => $ago('-65 minutes'),
            'tags'      => 'Le Memphré',
        ],
        [
            'title'     => 'Les scènes de Sherbrooke et des Cantons-de-l’Est',
            'slug'      => 'memphre-rubrique-culture',
            'desk'      => 'culture-qc',
            'byline'    => 'La rédaction',
            'lede'      => 'Comment la rubrique Culture couvre les scènes, les festivals et les artistes de la région.',
            'body'      => '<p>La rubrique Culture prend au sérieux les scènes, les festivals, les livres et les artistes de Sherbrooke et des Cantons-de-l’Est.</p><p>Nous annonçons ce qui s’en vient, nous rendons compte de ce qui a eu lieu, et nous expliquons les décisions qui façonnent la vie culturelle&nbsp;: le financement, les salles, et qui peut y avoir accès. Une critique est toujours signée et identifiée comme telle.</p><p>Un spectacle, une exposition ou un artiste mérite l’attention de la rubrique? Écrivez-nous par notre <a href="/tips">formulaire</a>.</p>',
            'published' => $ago('-85 minutes'),
            'tags'      => 'Le Memphré',
        ],
        [
            'title'     => 'Des équipes au plein air',
            'slug'      => 'memphre-rubrique-sports',
            'desk'      => 'sports-qc',
            'byline'    => 'La rédaction',
            'lede'      => 'Comment la rubrique Sports couvre les équipes, les athlètes et le plein air de la région.',
            'body'      => '<p>La rubrique Sports couvre les équipes et les athlètes de Sherbrooke et des Cantons-de-l’Est, et le plein air qui fait partie de la vie de la région, des sentiers aux plans d’eau.</p><p>Les résultats sont rapportés tels qu’ils ont été consignés, et la rubrique raconte les histoires qui les entourent&nbsp;: les bénévoles qui font vivre les ligues, les athlètes en pleine ascension, et les décisions sur les installations et le financement qui déterminent qui peut jouer.</p><p>Une équipe ou un athlète dont la rubrique devrait entendre parler? Faites-le-nous savoir par notre <a href="/tips">formulaire</a>.</p>',
            'published' => $ago('-105 minutes'),
            'tags'      => 'Le Memphré',
        ],
    ],
];
