<?php
/**
 * Les Chutes — launch pack (foundation, Nov 2026; brand package applied
 * 28 Nov 2026). Seeded once by `PP_SITE=chutes php tools/seed-launch.php`,
 * at launch. Never before: see DEPLOY-CHUTES.md.
 *
 * The owner's answers of 30 Nov 2026: the paper covers eastern Quebec in
 * general, the capital included; the domain is leschutes.com, the one the
 * package's guide prints; the newsletter is "The Undercurrent" in French,
 * Le Courant de fond. The desk colour is the package's Bleu Québec.
 *
 * THE INAUGURAL EDITION is six launch notes, one per desk: the editorial
 * board's opening piece on Idées and a method note on each other desk.
 * Every one is about the paper itself, true by construction: no events,
 * votes, figures or human bylines, and links only to pages this paper
 * serves (CLAUDE.md debt item 1). Each is dated when the seeder runs.
 *
 * Covers: eastern Quebec, the capital included. Named for Montmorency Falls, 83 m high. Plural on purpose: "La Chute" sounds like Lachute.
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
    'domains' => ['leschutes.com', 'www.leschutes.com'],

    'desks' => [
        ['name' => 'Actualités', 'slug' => 'actualites', 'color' => '#325EA8', 'description' => 'L’est du Québec, de la capitale et de Lévis jusqu’à la Gaspésie et à la Côte-Nord : le logement, le transport et les gens qui y vivent.'],
        ['name' => 'Politique', 'slug' => 'politique', 'color' => '#325EA8', 'description' => 'L’Assemblée nationale et les conseils municipaux de l’est du Québec, et ce que leurs décisions changent pour la région.'],
        ['name' => 'Économie', 'slug' => 'economie', 'color' => '#325EA8', 'description' => 'Les ports, la fonction publique, les pêches, la forêt, le tourisme et les entreprises de l’est du Québec.'],
        ['name' => 'Culture', 'slug' => 'culture-qc', 'color' => '#325EA8', 'description' => 'Les scènes, les festivals et les artistes de l’est du Québec.'],
        ['name' => 'Sports', 'slug' => 'sports-qc', 'color' => '#325EA8', 'description' => 'Les équipes et les athlètes de l’est du Québec, de l’aréna au terrain.'],
        ['name' => 'Idées', 'slug' => 'idees', 'color' => '#325EA8', 'description' => 'Chroniques et lettres signées, toujours identifiées comme opinions.'],
    ],

    'settings' => [
        'site_title' => 'Les Chutes',
        'tagline' => 'L’actualité de l’est du Québec',
        'meta_description' => 'Les Chutes couvre l’est du Québec : la capitale et l’Assemblée nationale, Lévis et la Rive-Sud, le Bas-Saint-Laurent, la Gaspésie et la Côte-Nord.',
        'footer_line' => 'Le journal de l’est du Québec, de la falaise au fleuve.',
        'newsletter_heading' => 'Le Courant de fond',
        'newsletter_copy' => 'La une des Chutes dans votre boîte courriel : ce que l’est du Québec a décidé, construit et débattu.',
        'regions' => json_encode([
            'quebec' => 'Québec',
            'capitale-nationale' => 'Capitale-Nationale',
            'est-du-quebec' => 'Est-du-Québec',
        ], JSON_UNESCAPED_UNICODE),
    ],

    /* The dashboard's story-idea feed (write-nothing wire pull). Each
       answered with RSS on 28 Nov 2026; the three eastern regions' with
       50 items each. */
    'sources' => [
        ['Radio-Canada · Québec', 'https://ici.radio-canada.ca/info/rss/regions/quebec/en-continu', 'quebec'],
        ['Le Journal de Québec', 'https://www.journaldequebec.com/rss.xml', 'quebec'],
        ['Monquartier', 'https://monquartier.quebec/feed/', 'quebec'],
        ['Radio-Canada · Bas-Saint-Laurent', 'https://ici.radio-canada.ca/info/rss/regions/bas-saint-laurent/en-continu', 'est-du-quebec'],
        ['Radio-Canada · Gaspésie–Îles-de-la-Madeleine', 'https://ici.radio-canada.ca/info/rss/regions/gaspesie/en-continu', 'est-du-quebec'],
        ['Radio-Canada · Côte-Nord', 'https://ici.radio-canada.ca/info/rss/regions/cote-nord/en-continu', 'est-du-quebec'],
    ],
    /* L’édition inaugurale : six notes de lancement sur le journal lui-même,
       de la plus récente à la plus ancienne, datées au moment du seed. */
    'stories' => [
        [
            'title'     => 'Un journal pour l’est du Québec',
            'slug'      => 'chutes-premier-editorial',
            'desk'      => 'idees',
            'byline'    => 'Le comité de rédaction',
            'lede'      => 'Les Chutes naît comme le journal de l’est du Québec, de la capitale jusqu’à la mer. Voici à quoi cela engage la rédaction.',
            'body'      => '<p>Le nom du journal vient des chutes Montmorency, aux portes de la capitale. Mais Les Chutes couvre tout l’est du Québec&nbsp;: la capitale et l’Assemblée nationale, Lévis et la Rive-Sud, le Bas-Saint-Laurent, la Gaspésie et la Côte-Nord, et les décisions qui touchent une région et concernent toutes les autres.</p><p>Nous partons des documents plutôt que des impressions, nous nommons nos sources chaque fois que c’est possible, et chaque chiffre dit d’où il vient. Quand nous nous trompons, la correction paraît en tête de l’article, datée; notre <a href="/corrections">page des corrections</a> les rassemble toutes.</p><p>Les textes d’opinion, celui-ci compris, sont toujours signés et toujours identifiés comme tels. Et la rédaction veut vous entendre&nbsp;: les pistes envoyées par notre <a href="/tips">formulaire</a> arrivent directement à la rédaction, et le formulaire ne garde que ce que vous écrivez.</p>',
            'featured'  => 1,
            'published' => $ago('-5 minutes'),
            'tags'      => 'Les Chutes',
        ],
        [
            'title'     => 'Comment fonctionne Les Chutes',
            'slug'      => 'chutes-notre-fonctionnement',
            'desk'      => 'actualites',
            'byline'    => 'La rédaction',
            'lede'      => 'Un guide des rubriques du journal et des règles qui s’appliquent à chaque article.',
            'body'      => '<p>Actualités est la une de la région&nbsp;: ce qui se passe dans l’est du Québec, et pourquoi c’est important au-delà de l’endroit où cela se passe. Politique suit l’Assemblée nationale et les conseils municipaux de la région. Économie couvre la façon dont l’est du Québec gagne sa vie, des ports et de la fonction publique aux pêches, à la forêt et au tourisme. Culture prend au sérieux les scènes, les festivals et les artistes. Sports va de l’aréna au terrain. Idées publie des textes signés et identifiés, toujours.</p><p>Les règles sont les mêmes dans chaque rubrique&nbsp;: les documents d’abord, des sources nommées chaque fois que possible, et une frontière nette entre l’information et l’opinion. Les heures affichées sur Les Chutes sont à l’heure de l’Est; les Îles-de-la-Madeleine vivent une heure plus tard, à l’heure de l’Atlantique.</p><p>Cette première édition parle du journal plutôt que de la région. Une présentation honnête vaut mieux que des nouvelles fabriquées, et le reportage commence avec les premiers articles de la rédaction.</p>',
            'published' => $ago('-25 minutes'),
            'tags'      => 'Les Chutes',
        ],
        [
            'title'     => 'La politique, d’après les documents',
            'slug'      => 'chutes-rubrique-politique',
            'desk'      => 'politique',
            'byline'    => 'La rédaction',
            'lede'      => 'Comment la rubrique Politique couvre l’Assemblée nationale et les conseils municipaux de la région.',
            'body'      => '<p>La rubrique Politique suit l’Assemblée nationale, qui siège dans la capitale, et les conseils municipaux de l’est du Québec&nbsp;: les projets de loi et les votes, les budgets et ce qu’ils financent, et les décisions qui atteignent les régions.</p><p>Nous rapportons ce qu’un gouvernement a dit et ce qu’il a fait, et nous gardons les deux séparés. Une dépense est toujours accompagnée de sa source. Une affirmation faite en Chambre est vérifiée dans les documents avant d’être reprise comme un fait.</p><p>Les chroniques politiques paraissent dans la rubrique Idées, signées et identifiées. Les articles de cette rubrique ne portent l’opinion d’aucun parti, seulement celle des documents.</p>',
            'published' => $ago('-45 minutes'),
            'tags'      => 'Les Chutes',
        ],
        [
            'title'     => 'Comment l’est du Québec gagne sa vie',
            'slug'      => 'chutes-rubrique-economie',
            'desk'      => 'economie',
            'byline'    => 'La rédaction',
            'lede'      => 'Ce que couvre la rubrique Économie, et comment elle travaille.',
            'body'      => '<p>La rubrique Économie suit la façon dont l’est du Québec gagne sa vie&nbsp;: les ports, la fonction publique, les pêches, la forêt, le tourisme, et les entreprises petites et grandes de la région.</p><p>Nous travaillons à partir des documents déposés, des états financiers publiés et de sources nommées. Une annonce d’entreprise devient une nouvelle quand des documents l’appuient, et l’article distingue toujours ce que l’entreprise affirme de ce que les documents établissent. Chaque chiffre dit d’où il vient.</p><p>Si votre entreprise, ou votre emploi, fait partie d’une histoire que cette rubrique devrait raconter, notre <a href="/tips">formulaire</a> joint directement la rédaction.</p>',
            'published' => $ago('-65 minutes'),
            'tags'      => 'Les Chutes',
        ],
        [
            'title'     => 'Les scènes de l’est du Québec',
            'slug'      => 'chutes-rubrique-culture',
            'desk'      => 'culture-qc',
            'byline'    => 'La rédaction',
            'lede'      => 'Comment la rubrique Culture couvre les scènes, les festivals et les artistes de la région.',
            'body'      => '<p>La rubrique Culture prend au sérieux les scènes, les festivals, les livres et les artistes de l’est du Québec, de la capitale jusqu’aux régions les plus éloignées.</p><p>Nous annonçons ce qui s’en vient, nous rendons compte de ce qui a eu lieu, et nous expliquons les décisions qui façonnent la vie culturelle&nbsp;: le financement, les salles, et qui peut y avoir accès. Une critique est toujours signée et identifiée comme telle.</p><p>Un spectacle, une exposition ou un artiste mérite l’attention de la rubrique? Écrivez-nous par notre <a href="/tips">formulaire</a>.</p>',
            'published' => $ago('-85 minutes'),
            'tags'      => 'Les Chutes',
        ],
        [
            'title'     => 'De l’aréna au terrain',
            'slug'      => 'chutes-rubrique-sports',
            'desk'      => 'sports-qc',
            'byline'    => 'La rédaction',
            'lede'      => 'Comment la rubrique Sports couvre les équipes et les athlètes de l’est du Québec.',
            'body'      => '<p>La rubrique Sports couvre les équipes et les athlètes de l’est du Québec, des arénas et des terrains d’école jusqu’aux clubs qui jouent devant toute une ville.</p><p>Les résultats sont rapportés tels qu’ils ont été consignés, et la rubrique raconte les histoires qui les entourent&nbsp;: les bénévoles qui font vivre les ligues, les athlètes en pleine ascension, et les décisions sur les installations et le financement qui déterminent qui peut jouer.</p><p>Une équipe ou un athlète dont la rubrique devrait entendre parler? Faites-le-nous savoir par notre <a href="/tips">formulaire</a>.</p>',
            'published' => $ago('-105 minutes'),
            'tags'      => 'Les Chutes',
        ],
    ],
];
