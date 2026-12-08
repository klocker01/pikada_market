<?php

/*
|--------------------------------------------------------------------------
| Demo catalog data (ALL FICTIONAL)
|--------------------------------------------------------------------------
| Games, publishers, developers, sellers and software below are invented
| for this demo. Platform names (Steam, Xbox...) are real but used only as
| plain-text labels, without logos.
|
| This file only holds data. The logic that turns it into database rows
| (prices, offers, keys) lives in CatalogSeeder.php.
| Prices are in euros here, for readability; the seeder converts them to cents.
*/

return [

    'categories' => [
        ['slug' => 'games', 'name' => 'Games', 'icon' => 'gamepad'],
        ['slug' => 'dlc', 'name' => 'DLC & Add-ons', 'icon' => 'puzzle'],
        ['slug' => 'gift-cards', 'name' => 'Gift Cards', 'icon' => 'gift'],
        ['slug' => 'in-game-currency', 'name' => 'In-Game Currency', 'icon' => 'coins'],
        ['slug' => 'software', 'name' => 'Software', 'icon' => 'monitor'],
    ],

    'platforms' => [
        'steam' => 'Steam',
        'playstation' => 'PlayStation',
        'xbox' => 'Xbox',
        'nintendo' => 'Nintendo',
        'ea-app' => 'EA app',
        'ubisoft-connect' => 'Ubisoft Connect',
        'gog' => 'GOG',
        'epic-games' => 'Epic Games',
        'battle-net' => 'Battle.net',
        'windows' => 'Windows',
    ],

    // slug => [name, weight]. The weight = how often games get this region.
    'regions' => [
        'global' => ['Global', 55],
        'europe' => ['Europe', 25],
        'north-america' => ['North America', 10],
        'united-kingdom' => ['United Kingdom', 5],
        'latin-america' => ['Latin America', 5],
    ],

    'sellers' => [
        ['name' => 'PixelVault', 'rating' => 99.4, 'sales_count' => 48210],
        ['name' => 'KeyHaven', 'rating' => 98.9, 'sales_count' => 31877],
        ['name' => 'GameNest Deals', 'rating' => 97.6, 'sales_count' => 12940],
        ['name' => 'LootLine', 'rating' => 99.1, 'sales_count' => 22508],
        ['name' => 'CodeCrate', 'rating' => 96.8, 'sales_count' => 8731],
        ['name' => 'NovaKeys', 'rating' => 98.2, 'sales_count' => 15402],
        ['name' => 'BytePort', 'rating' => 95.9, 'sales_count' => 4120],
        ['name' => 'QuestMarket', 'rating' => 97.9, 'sales_count' => 19665],
    ],

    'games' => [
        ['name' => 'Starfall Odyssey', 'publisher' => 'Nebula Forge', 'developer' => 'Lumen Works', 'released' => '2025-03-14', 'msrp' => 59.99, 'platforms' => ['steam', 'playstation', 'xbox'],
            'description' => 'Captain a battered starship across a living galaxy, recruit an unlikely crew and decide the fate of a dying empire.'],
        ['name' => 'Neon Drift: Overdrive', 'publisher' => 'Voltline Games', 'developer' => 'Afterglow Studio', 'released' => '2024-09-20', 'msrp' => 39.99, 'platforms' => ['steam', 'xbox', 'playstation'],
            'description' => 'Tear through rain-soaked megacity streets in tuned street racers and climb the underground racing league.'],
        ['name' => 'Ironclad Legions', 'publisher' => 'Bastion Interactive', 'developer' => 'Iron Gate Works', 'released' => '2023-05-11', 'msrp' => 49.99, 'platforms' => ['steam', 'gog'],
            'description' => 'Command steam-powered armies in huge real-time battles and rebuild a war-torn continent.'],
        ['name' => 'Hollow Crown', 'publisher' => 'Grimlight Publishing', 'developer' => 'Ashen Hall', 'released' => '2025-10-02', 'msrp' => 69.99, 'platforms' => ['steam', 'playstation', 'xbox'],
            'description' => 'A brutal dark-fantasy action RPG where every boss is a forgotten king guarding a shard of the crown.'],
        ['name' => 'Echoes of Valhar', 'publisher' => 'Northwind Games', 'developer' => 'Runestone Studio', 'released' => '2022-11-18', 'msrp' => 49.99, 'platforms' => ['steam', 'epic-games', 'playstation'],
            'description' => 'Explore a frozen, Nordic-inspired world, forge legendary weapons and shape the sagas of your clan.'],
        ['name' => 'Pixel Pirates', 'publisher' => 'Tiny Harbor', 'developer' => 'Bitwave Collective', 'released' => '2021-06-08', 'msrp' => 19.99, 'platforms' => ['steam', 'nintendo', 'xbox'],
            'description' => 'Sail a pixel-art ocean with up to four friends, hunt treasure and fight sea monsters together.'],
        ['name' => 'Frostbound', 'publisher' => 'Polar Bear Games', 'developer' => 'Whiteout Studio', 'released' => '2024-01-25', 'msrp' => 29.99, 'platforms' => ['steam', 'gog', 'xbox'],
            'description' => 'Survive an endless winter: build a shelter, manage your heat and lead the last settlement through the storm.'],
        ['name' => 'Shadow Protocol', 'publisher' => 'Blackline Entertainment', 'developer' => 'Ghost Unit Studio', 'released' => '2025-04-30', 'msrp' => 59.99, 'platforms' => ['steam', 'ubisoft-connect', 'playstation', 'xbox'],
            'description' => 'Infiltrate high-security facilities as an elite agent, using gadgets, silence and perfect timing.'],
        ['name' => 'Kingdom of Ash and Ember', 'publisher' => 'Crownfall Media', 'developer' => 'Emberworks', 'released' => '2023-08-17', 'msrp' => 44.99, 'platforms' => ['steam', 'epic-games'],
            'description' => 'Rule a fantasy kingdom rising from the ashes of a dragon war, through diplomacy, intrigue or fire.'],
        ['name' => 'Galactic Freight Simulator', 'publisher' => 'Cargo Bay Games', 'developer' => 'Orbit Logistics', 'released' => '2024-06-12', 'msrp' => 24.99, 'platforms' => ['steam'],
            'description' => 'Haul cargo between space stations, upgrade your freighter and build an interstellar trading company.'],
        ['name' => 'Mystic Meadows', 'publisher' => 'Sunpetal Games', 'developer' => 'Cozy Acorn', 'released' => '2023-03-09', 'msrp' => 19.99, 'platforms' => ['steam', 'nintendo', 'playstation'],
            'description' => 'Grow magical crops, befriend forest spirits and turn an overgrown farm into a thriving village.'],
        ['name' => 'Turbo Kart Mayhem', 'publisher' => 'Bounce Arcade', 'developer' => 'Rocket Wheel', 'released' => '2022-07-21', 'msrp' => 29.99, 'platforms' => ['nintendo', 'playstation', 'xbox'],
            'description' => 'Chaotic kart racing with power-ups, shortcuts and 8-player split-screen madness.'],
        ['name' => 'Dead Signal', 'publisher' => 'Static Mind Publishing', 'developer' => 'Lowlight Games', 'released' => '2024-10-31', 'msrp' => 39.99, 'platforms' => ['steam', 'playstation', 'xbox'],
            'description' => 'A lone radio operator picks up a signal from a research station that went silent ten years ago.'],
        ['name' => 'Skyforge Tactics', 'publisher' => 'Highwind Games', 'developer' => 'Anvil Peak', 'released' => '2025-02-06', 'msrp' => 34.99, 'platforms' => ['steam', 'gog', 'nintendo'],
            'description' => 'Lead a squad of airship knights in turn-based battles across floating islands.'],
        ['name' => 'Ocean Depths', 'publisher' => 'Blue Abyss Interactive', 'developer' => 'Coral Lab', 'released' => '2023-11-14', 'msrp' => 24.99, 'platforms' => ['steam', 'epic-games', 'playstation'],
            'description' => 'Dive into an alien ocean, map uncharted trenches and discover creatures no one has seen.'],
        ['name' => 'Last Stand: Outpost', 'publisher' => 'Bulwark Games', 'developer' => 'Fortline', 'released' => '2022-02-15', 'msrp' => 14.99, 'platforms' => ['steam', 'xbox'],
            'description' => 'Defend the last human outpost from endless waves with towers, traps and heroes.'],
        ['name' => 'Chrono Breakers', 'publisher' => 'Paradox Loop Media', 'developer' => 'Second Hand Studio', 'released' => '2025-08-21', 'msrp' => 49.99, 'platforms' => ['steam', 'playstation', 'xbox', 'nintendo'],
            'description' => 'Rewind time in the middle of combat to undo mistakes and break impossible puzzles.'],
        ['name' => 'Desert Run', 'publisher' => 'Mirage Motors', 'developer' => 'Dune Works', 'released' => '2024-04-04', 'msrp' => 39.99, 'platforms' => ['steam', 'ea-app', 'xbox'],
            'description' => 'Race off-road across a massive desert festival map in trucks, buggies and rally cars.'],
        ['name' => 'Rune Hunters', 'publisher' => 'Glyph Games', 'developer' => 'Rune Forge', 'released' => '2023-09-28', 'msrp' => 19.99, 'platforms' => ['steam', 'gog', 'nintendo'],
            'description' => 'Every run is different: combine magic runes into powerful builds and descend into the endless crypt.'],
        ['name' => 'Apex Striker 26', 'publisher' => 'Goalpost Sports', 'developer' => 'Pitch Perfect Studio', 'released' => '2025-09-26', 'msrp' => 69.99, 'platforms' => ['ea-app', 'playstation', 'xbox'],
            'description' => 'The new season of the fast-paced football series, with 600 fictional clubs and online leagues.'],
        ['name' => 'Hoop Legends 26', 'publisher' => 'Courtside Games', 'developer' => 'Fullcourt Studio', 'released' => '2025-09-05', 'msrp' => 59.99, 'platforms' => ['steam', 'playstation', 'xbox'],
            'description' => 'Build your legend from street courts to the championship in a realistic basketball sim.'],
        ['name' => 'Iron Wings', 'publisher' => 'Skyline Simulations', 'developer' => 'Aileron Studio', 'released' => '2022-10-13', 'msrp' => 49.99, 'platforms' => ['steam', 'xbox'],
            'description' => 'Fly historic and modern aircraft over hand-crafted landscapes with full cockpit controls.'],
        ['name' => 'Cyber Samurai', 'publisher' => 'Katana Byte', 'developer' => 'Neon Blade Studio', 'released' => '2024-12-05', 'msrp' => 59.99, 'platforms' => ['steam', 'epic-games', 'playstation'],
            'description' => 'A cybernetic ronin slices through a neon-lit city controlled by rogue corporations.'],
        ['name' => 'Lost Lanterns', 'publisher' => 'Paper Moon Games', 'developer' => 'Lantern Light', 'released' => '2021-12-02', 'msrp' => 14.99, 'platforms' => ['steam', 'nintendo'],
            'description' => 'Guide floating lanterns through a dreamy watercolor world full of light-based puzzles.'],
        ['name' => 'Wild Frontier', 'publisher' => 'Dustbowl Interactive', 'developer' => 'Six Shooter Studio', 'released' => '2023-06-22', 'msrp' => 59.99, 'platforms' => ['steam', 'playstation', 'xbox'],
            'description' => 'Ride across a vast frontier as an outlaw trying to leave the gang life behind.'],
        ['name' => 'Frontline Zero', 'publisher' => 'Vanguard Games', 'developer' => 'Zero Hour Studio', 'released' => '2025-01-16', 'msrp' => 39.99, 'platforms' => ['steam', 'battle-net', 'xbox'],
            'description' => 'Squad-based 64-player battles with destructible maps and vehicles on land, sea and air.'],
        ['name' => 'Dungeon Bakery', 'publisher' => 'Crumb Games', 'developer' => 'Muffin Knight', 'released' => '2024-02-29', 'msrp' => 17.99, 'platforms' => ['steam', 'nintendo'],
            'description' => 'Run a bakery for adventurers: bake by day, gather ingredients in dungeons by night.'],
        ['name' => 'Mech Arena Titans', 'publisher' => 'Steelcore Interactive', 'developer' => 'Titanworks', 'released' => '2024-08-08', 'msrp' => 29.99, 'platforms' => ['steam', 'playstation', 'xbox'],
            'description' => 'Customize giant battle mechs and fight in fast online arena matches.'],
        ['name' => 'The Silent Archive', 'publisher' => 'Inkwell Publishing', 'developer' => 'Quiet Room Games', 'released' => '2022-04-19', 'msrp' => 24.99, 'platforms' => ['steam', 'gog'],
            'description' => 'Uncover the secrets of a library where the books rewrite themselves every night.'],
        ['name' => 'Starlight Racers', 'publisher' => 'Comet Games', 'developer' => 'Aurora Speed', 'released' => '2021-03-18', 'msrp' => 19.99, 'platforms' => ['steam', 'xbox', 'nintendo'],
            'description' => 'Anti-gravity racing at 1,000 km/h on tracks built around stars and planets.'],
    ],

    // 'base' = the game the DLC belongs to (publisher/developer are copied from it).
    'dlcs' => [
        ['name' => 'Starfall Odyssey: Void Expansion', 'base' => 'Starfall Odyssey', 'msrp' => 19.99, 'platforms' => ['steam', 'playstation']],
        ['name' => 'Hollow Crown: Ashen Throne', 'base' => 'Hollow Crown', 'msrp' => 24.99, 'platforms' => ['steam']],
        ['name' => 'Echoes of Valhar: Fjords of Fire', 'base' => 'Echoes of Valhar', 'msrp' => 14.99, 'platforms' => ['steam']],
        ['name' => 'Shadow Protocol: Season Pass', 'base' => 'Shadow Protocol', 'msrp' => 29.99, 'platforms' => ['steam', 'xbox']],
        ['name' => "Pixel Pirates: Kraken's Cove", 'base' => 'Pixel Pirates', 'msrp' => 7.99, 'platforms' => ['steam', 'nintendo']],
        ['name' => 'Frostbound: Polar Nights', 'base' => 'Frostbound', 'msrp' => 9.99, 'platforms' => ['steam']],
        ['name' => 'Apex Striker 26: Ultimate Team Pack', 'base' => 'Apex Striker 26', 'msrp' => 19.99, 'platforms' => ['playstation', 'xbox']],
        ['name' => 'Chrono Breakers: Paradox Pack', 'base' => 'Chrono Breakers', 'msrp' => 12.99, 'platforms' => ['steam']],
        ['name' => 'Mystic Meadows: Moonlit Garden', 'base' => 'Mystic Meadows', 'msrp' => 6.99, 'platforms' => ['nintendo']],
        ['name' => 'Wild Frontier: Gold Rush', 'base' => 'Wild Frontier', 'msrp' => 14.99, 'platforms' => ['steam']],
    ],

    // Wallet top-up cards: platform => card values in euros.
    'gift_cards' => [
        'steam' => [10, 20, 50],
        'playstation' => [20, 50],
        'xbox' => [15, 25],
        'nintendo' => [15, 50],
    ],

    'currencies' => [
        ['name' => 'Starfall Odyssey 1,200 Star Crystals', 'base' => 'Starfall Odyssey', 'platform' => 'steam', 'msrp' => 9.99],
        ['name' => 'Starfall Odyssey 5,000 Star Crystals', 'base' => 'Starfall Odyssey', 'platform' => 'steam', 'msrp' => 34.99],
        ['name' => 'Frontline Zero 2,400 Zero Points', 'base' => 'Frontline Zero', 'platform' => 'battle-net', 'msrp' => 19.99],
        ['name' => 'Mech Arena Titans 1,000 Titan Cores', 'base' => 'Mech Arena Titans', 'platform' => 'playstation', 'msrp' => 9.99],
        ['name' => 'Mech Arena Titans 1,000 Titan Cores', 'base' => 'Mech Arena Titans', 'platform' => 'xbox', 'msrp' => 9.99],
        ['name' => 'Apex Striker 26 2,800 Striker Coins', 'base' => 'Apex Striker 26', 'platform' => 'ea-app', 'msrp' => 24.99],
        ['name' => 'Pixel Pirates 500 Doubloons', 'base' => 'Pixel Pirates', 'platform' => 'nintendo', 'msrp' => 4.99],
        ['name' => 'Turbo Kart Mayhem 1,500 Turbo Tokens', 'base' => 'Turbo Kart Mayhem', 'platform' => 'nintendo', 'msrp' => 12.99],
    ],

    'software' => [
        ['name' => 'ShieldWall Antivirus 2027 (1 Device, 1 Year)', 'publisher' => 'ShieldWall Labs', 'msrp' => 39.99,
            'description' => 'Real-time protection against viruses, ransomware and phishing for one Windows PC.'],
        ['name' => 'OfficeNest Suite 2026 Home', 'publisher' => 'Nestware', 'msrp' => 119.99,
            'description' => 'Documents, spreadsheets and presentations in one lifetime-license office suite.'],
        ['name' => 'PixelForge Photo Editor Pro', 'publisher' => 'Forge Creative', 'msrp' => 79.99,
            'description' => 'Layer-based photo editing with AI-free, old-school precision tools.'],
        ['name' => 'VPNGuard 12 Months (5 Devices)', 'publisher' => 'Guardline Security', 'msrp' => 59.99,
            'description' => 'Encrypt your connection on up to five devices with servers in 40 countries.'],
        ['name' => 'CleanSweep PC Optimizer', 'publisher' => 'Sparkle Software', 'msrp' => 29.99,
            'description' => 'Find and remove junk files, broken shortcuts and startup clutter.'],
        ['name' => 'CodeCanvas IDE Personal', 'publisher' => 'Canvas Dev Tools', 'msrp' => 89.99,
            'description' => 'A fast code editor with debugging, git integration and 50+ languages.'],
    ],
];
