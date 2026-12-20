<?php

return [
    // The one public address of the site. Requests to www or with a trailing
    // slash are redirected here, and canonical/og:url always use it.
    'host' => env('SEO_HOST', 'topcare.lv'),
    'base_url' => 'https://'.env('SEO_HOST', 'topcare.lv'),

    'og_image' => '/images/og-image.jpg',

    'soro' => [
        'api' => 'https://app.trysoro.com/api/embed/196e495d-baa3-42d0-8199-d834317c2cf0',
        'cache_minutes' => 60,
    ],

    'organization' => [
        'name' => 'Top Care Group',
        'legal_name' => 'SIA Top Care Group',
        'reg_no' => '40203667648',
        'telephone' => '+37128842265',
        'email' => 'topcare.lv@gmail.com',
        'street' => 'Raiņa iela 79-48',
        'city' => 'Jūrmala',
        'postal_code' => 'LV-2011',
        'same_as' => [
            'https://www.instagram.com/topcare_sia/',
            'https://www.facebook.com/share/18fJLEnPnF/?mibextid=wwXIfr',
        ],
        'services' => [
            'Bruģēšana un bruģa ieklāšana',
            'Renovācijas un iekšdarbi',
            'Fasāžu un koka konstrukciju atjaunošana',
            'Jumtu un augstuma darbi',
            'Teritorijas labiekārtošana',
            'Īpašumu uzturēšana',
            'Mobilā malkas skaldīšana',
        ],
    ],

    'pages' => [
        '/' => [
            'page_slug' => 'sakums',
            'title' => 'Top Care Group | Būvniecība, renovācija un bruģēšana visā Latvijā',
            'description' => 'SIA Top Care Group nodrošina būvniecības, renovācijas, bruģēšanas un īpašumu uzturēšanas pakalpojumus privātpersonām, uzņēmumiem un namu apsaimniekotājiem visā Latvijā.',
            'h1' => 'Uzticams partneris būvniecībā, renovācijā un īpašumu uzturēšanā',
            'changefreq' => 'weekly',
            'priority' => '1.0',
        ],
        '/pakalpojumi' => [
            'page_slug' => 'pakalpojumi',
            'title' => 'Pakalpojumi | Renovācija, fasādes, jumti un bruģēšana | Top Care Group',
            'description' => 'Top Care Group pakalpojumi: renovācija un iekšdarbi, fasāžu atjaunošana, jumtu darbi, bruģēšana, labiekārtošana un īpašumu uzturēšana visā Latvijā.',
            'h1' => 'Pakalpojumi dažāda mēroga objektiem',
            'changefreq' => 'monthly',
            'priority' => '0.9',
        ],
        '/pakalpojumi/brugesana' => [
            'title' => 'Bruģēšana un bruģa ieklāšana visā Latvijā | Top Care Group',
            'description' => 'Bruģa ieklāšana pagalmiem, piebraucamajiem ceļiem un stāvlaukumiem: pamatnes izbūve, apmales, drenāža. Bezmaksas apskate un precīza tāme par m².',
            'h1' => 'Bruģēšana un bruģa ieklāšana visā Latvijā',
            'changefreq' => 'monthly',
            'priority' => '0.9',
        ],
        '/kalkulators' => [
            'title' => 'Būvdarbu izmaksu kalkulators 2027 | Cenas par m² | Top Care Group',
            'description' => 'Aprēķiniet bruģēšanas, fasādes, jumta, vannas istabas un remonta darbu izmaksas tiešsaistē: 288 darbu cenas no Top Care 2027. gada cenrāža. Nosūtiet aprēķinu un saņemiet tāmi.',
            'h1' => 'Būvdarbu un remonta izmaksu kalkulators',
            'changefreq' => 'monthly',
            'priority' => '0.9',
        ],
        '/galerija' => [
            'page_slug' => 'galerija',
            'title' => 'Galerija | Paveiktie darbi un darba process | Top Care Group',
            'description' => 'Apskatiet Top Care Group paveiktos darbus, darba procesu un ikdienu objektos visā Latvijā.',
            'h1' => 'Darbi un ikdienas process',
            'changefreq' => 'monthly',
            'priority' => '0.7',
        ],
        '/par-mums' => [
            'page_slug' => 'par-mums',
            'title' => 'Par mums | Pieredzējusi būvniecības komanda visā Latvijā | Top Care Group',
            'description' => 'Top Care Group ir Latvijas uzņēmums ar pieredzējušu komandu, kas strādā pie būvniecības, renovācijas un īpašumu uzturēšanas projektiem visā Latvijā.',
            'h1' => 'Top Care Group',
            'changefreq' => 'monthly',
            'priority' => '0.6',
        ],
        '/pirms-pec' => [
            'page_slug' => 'pirms-pec',
            'title' => 'Pirms un pēc | Fasāžu un jumtu darbu rezultāti | Top Care Group',
            'description' => 'Apskatiet Top Care Group paveikto fasāžu un jumtu darbu rezultātus pirms un pēc darbu izpildes.',
            'h1' => 'Redzami rezultāti reālos objektos',
            'changefreq' => 'monthly',
            'priority' => '0.7',
        ],
        '/blogs' => [
            'title' => 'Blogs | Jaunumi un noderīgi raksti | Top Care Group',
            'description' => 'Padomi, aktualitātes un noderīga informācija par būvniecību, renovāciju un īpašumu uzturēšanu.',
            'h1' => 'Jaunumi un noderīgi raksti',
            'changefreq' => 'weekly',
            'priority' => '0.7',
        ],
        '/kontakti' => [
            'page_slug' => 'kontakti',
            'title' => 'Kontakti | Saņemiet piedāvājumu | Top Care Group',
            'description' => 'Sazinieties ar Top Care Group par būvniecības, renovācijas, bruģēšanas, jumtu, fasāžu un īpašumu uzturēšanas darbiem visā Latvijā. Tālr. +371 28842265.',
            'h1' => 'Top Care Group',
            'changefreq' => 'yearly',
            'priority' => '0.6',
        ],
        '/privatuma-politika' => [
            'page_slug' => 'privatuma-politika',
            'title' => 'Privātuma politika | Top Care Group',
            'description' => 'Privātuma politika un informācija par personas datu apstrādi uzņēmumā SIA Top Care Group.',
            'h1' => 'Privātuma politika',
            'changefreq' => 'yearly',
            'priority' => '0.2',
        ],
    ],
];
