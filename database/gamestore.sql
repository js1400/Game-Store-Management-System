-- =====================================================================
-- GameStore – Online Game Store Management System (SEPM project)
-- MySQL / MariaDB schema + sample data.  Import with phpMyAdmin (XAMPP).
--   Admin login : admin@gamestore.com  / Admin@123
--   Customer    : player@gamestore.com / Player@123
-- =====================================================================
DROP DATABASE IF EXISTS gamestore;
CREATE DATABASE gamestore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gamestore;

CREATE TABLE users (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(60)  NOT NULL,
    email       VARCHAR(150) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    role        ENUM('customer','admin') NOT NULL DEFAULT 'customer',
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
    id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name  VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE games (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title         VARCHAR(120) NOT NULL,
    description   TEXT NOT NULL,
    price         DECIMAL(8,2) NOT NULL CHECK (price > 0),
    category_id   INT UNSIGNED NOT NULL,
    developer     VARCHAR(100) NOT NULL,
    publisher     VARCHAR(100) NOT NULL,
    release_date  DATE NOT NULL,
    featured      TINYINT(1) NOT NULL DEFAULT 0,
    image         VARCHAR(255) NOT NULL DEFAULT '',
    banner        VARCHAR(255) NOT NULL DEFAULT '',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_games_category (category_id),
    INDEX idx_games_title (title),
    CONSTRAINT fk_games_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE cart (
    id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id   INT UNSIGNED NOT NULL,
    game_id   INT UNSIGNED NOT NULL,
    quantity  TINYINT UNSIGNED NOT NULL DEFAULT 1,
    added_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cart (user_id, game_id),
    CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_cart_game FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE orders (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NOT NULL,
    total           DECIMAL(10,2) NOT NULL,
    status          ENUM('Pending','Processing','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
    payment_method  VARCHAR(20) NOT NULL DEFAULT 'Card',
    card_last4      CHAR(4) NOT NULL DEFAULT '0000',
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_orders_user (user_id),
    INDEX idx_orders_status (status),
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- title is copied at purchase time, so deleting a game never breaks order history
CREATE TABLE order_items (
    id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id  INT UNSIGNED NOT NULL,
    game_id   INT UNSIGNED NULL,
    title     VARCHAR(120) NOT NULL,
    price     DECIMAL(8,2) NOT NULL,
    quantity  TINYINT UNSIGNED NOT NULL DEFAULT 1,
    CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_items_game  FOREIGN KEY (game_id)  REFERENCES games(id)  ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE wishlist (
    id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id   INT UNSIGNED NOT NULL,
    game_id   INT UNSIGNED NOT NULL,
    added_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_wishlist (user_id, game_id),
    CONSTRAINT fk_wish_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_wish_game FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reviews (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    game_id     INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NOT NULL,
    rating      TINYINT UNSIGNED NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment     VARCHAR(1000) NOT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_review (game_id, user_id),
    CONSTRAINT fk_rev_game FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE,
    CONSTRAINT fk_rev_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------- sample data ----------------------------

INSERT INTO users (name, email, password, role, created_at) VALUES
('Store Admin', 'admin@gamestore.com', '$2y$10$/Oim1VHAyaExRTXsKh1RE.Ar8LHZrTKncZk7I2Bfr4pZuhUUQYUxa', 'admin', DATE_SUB(NOW(), INTERVAL 120 DAY)),
('Demo Player', 'player@gamestore.com', '$2y$10$tvz1HsluV1iFsMb7Pbvbl.8w8KYWinyA1L1Bbvs6NFHwVEVUBCr1S', 'customer', DATE_SUB(NOW(), INTERVAL 105 DAY)),
('Maya Fernandes', 'maya@example.com', '$2y$10$tvz1HsluV1iFsMb7Pbvbl.8w8KYWinyA1L1Bbvs6NFHwVEVUBCr1S', 'customer', DATE_SUB(NOW(), INTERVAL 90 DAY)),
('Rohan Iyer', 'rohan@example.com', '$2y$10$tvz1HsluV1iFsMb7Pbvbl.8w8KYWinyA1L1Bbvs6NFHwVEVUBCr1S', 'customer', DATE_SUB(NOW(), INTERVAL 75 DAY)),
('Alex Carter', 'alex@example.com', '$2y$10$tvz1HsluV1iFsMb7Pbvbl.8w8KYWinyA1L1Bbvs6NFHwVEVUBCr1S', 'customer', DATE_SUB(NOW(), INTERVAL 60 DAY));

INSERT INTO categories (name) VALUES ('Action'), ('Adventure'), ('RPG'), ('Strategy'), ('Racing'), ('Simulation'), ('Shooter'), ('Indie');

INSERT INTO games (id, title, description, price, category_id, developer, publisher, release_date, featured, image, banner) VALUES
(1, 'Neon Drifter', 'Slide through rain-soaked megacity highways in a street racing game built around momentum and style. Tune your car in the garage, chase rivals through branching night routes and keep your drift chain alive to unlock hidden shortcuts. A synthwave soundtrack and a 40-track career mode keep the pace relentless.', 29.99, 5, 'Apex Vector Studios', 'Apex Vector Studios', '2026-03-14', 1, 'neon-drifter.svg', 'neon-drifter-banner.svg'),
(2, 'Eclipse Protocol', 'A tactical four-player co-op shooter where every mission is planned, breached and extracted under a ticking clock. Choose from six operatives with distinct gadgets, adapt to AI squads that learn from your habits and replay missions with new modifiers every week.', 39.99, 7, 'Blackline Interactive', 'Blackline Interactive', '2026-09-02', 1, 'eclipse-protocol.svg', 'eclipse-protocol-banner.svg'),
(3, 'Hollow Kingdoms', 'A dark fantasy role-playing game set in a dying realm where every choice reshapes the map. Forge alliances with fallen houses, master a deep skill-weaving combat system and uncover why the kings of the old world went silent. Over sixty hours of story with four distinct endings.', 49.99, 3, 'Mossgate Games', 'Ashen Crown Publishing', '2025-11-20', 1, 'hollow-kingdoms.svg', 'hollow-kingdoms-banner.svg'),
(4, 'Starfall Frontier', 'Build an interstellar empire in this accessible 4X strategy game. Colonise hostile worlds, negotiate with rival factions and design your own fleets from modular ship parts. Matches can be played solo or in fast ninety minute multiplayer sessions.', 34.99, 4, 'Orbital Forge', 'Orbital Forge', '2026-01-18', 0, 'starfall-frontier.svg', 'starfall-frontier-banner.svg'),
(5, 'Iron Meridian', 'Pilot a customisable war-mech across shattered industrial wastelands in this heavy-hitting action game. Swap weapons mid-fight, tear armour plating off enemies and survive boss encounters that fill the screen. Features a full co-op campaign and a ranked duel mode.', 44.99, 1, 'Ferrum Works', 'Ferrum Works', '2026-06-10', 1, 'iron-meridian.svg', 'iron-meridian-banner.svg'),
(6, 'Pixel Harvest', 'A relaxing farming simulation with hand drawn pixel art. Plant crops, raise animals, befriend the villagers of Willowbend and restore the old mill. Seasonal festivals, fishing and a cosy town economy make every in-game day different.', 14.99, 6, 'Lantern Pixel', 'Lantern Pixel', '2025-05-05', 0, 'pixel-harvest.svg', 'pixel-harvest-banner.svg'),
(7, 'Voidrunner', 'A fast roguelike action game where each run drops you into a freshly generated rift. Chain dashes, combine unstable relics and outsmart bosses that rewrite the rules of the arena. Easy to start, very hard to put down.', 24.99, 1, 'Nullspace Labs', 'Nullspace Labs', '2026-04-22', 0, 'voidrunner.svg', 'voidrunner-banner.svg'),
(8, 'Crimson Tactics', 'A turn-based tactics game played on a hex battlefield. Position squads, exploit terrain and manage morale as you lead a mercenary company through a political war. Includes a map editor and asynchronous online matches.', 29.99, 4, 'Redhawk Digital', 'Redhawk Digital', '2024-10-08', 0, 'crimson-tactics.svg', 'crimson-tactics-banner.svg'),
(9, 'Last Light Outpost', 'A narrative survival adventure about keeping a remote mountain beacon alive through a winter that never ends. Ration supplies, repair the lamp and decide who you let inside when travellers knock at the door.', 19.99, 2, 'Quiet Lamp', 'Quiet Lamp', '2025-08-14', 0, 'last-light-outpost.svg', 'last-light-outpost-banner.svg'),
(10, 'Skyforge Racing', 'Race anti-gravity craft through floating sky cities and storm fronts. Dynamic weather changes the line on every lap, and a built-in livery editor lets you share your designs with the community. Supports split-screen for up to four players.', 39.99, 5, 'Apex Vector Studios', 'Apex Vector Studios', '2026-07-30', 1, 'skyforge-racing.svg', 'skyforge-racing-banner.svg'),
(11, 'Mythborne Online', 'A persistent online role-playing world where guilds fight over living continents. Choose a class, join raids with up to twenty players and watch seasonal events permanently change the world.', 19.99, 3, 'Aether Guild', 'Aether Guild', '2025-02-27', 0, 'mythborne-online.svg', 'mythborne-online-banner.svg'),
(12, 'Cobalt Arena', 'A competitive arena shooter built on movement, aim and nothing else. Quick five-minute matches, a transparent ranking system and servers tuned for low latency make it a favourite for tournament play.', 27.99, 7, 'Blackline Interactive', 'Blackline Interactive', '2025-12-05', 0, 'cobalt-arena.svg', 'cobalt-arena-banner.svg'),
(13, 'Whisper Woods', 'A cosy mystery adventure in a forest where the trees remember everything. Talk to the spirits, solve gentle puzzles and slowly uncover why the village keeps forgetting one of its own.', 17.99, 2, 'Quiet Lamp', 'Quiet Lamp', '2026-02-09', 1, 'whisper-woods.svg', 'whisper-woods-banner.svg'),
(14, 'Gridlock GP', 'A top-down arcade racing game with tight tracks, big collisions and a pit-strategy twist. Build a team, upgrade parts and win the championship across thirty circuits.', 22.99, 5, 'Pitlane Games', 'Pitlane Games', '2024-06-21', 0, 'gridlock-gp.svg', 'gridlock-gp-banner.svg'),
(15, 'Dungeon Syndicate', 'A small-team dungeon crawler where you run a thieves guild instead of a hero party. Recruit rogues, plan heists floor by floor and manage heat from the city watch.', 12.99, 8, 'Two Candles', 'Two Candles', '2025-09-30', 0, 'dungeon-syndicate.svg', 'dungeon-syndicate-banner.svg'),
(16, 'Tidebreak', 'A naval exploration game about charting a drowned archipelago. Upgrade your ship, trade between island markets and weather storms that rewrite the coastline.', 16.99, 8, 'Saltwind', 'Saltwind', '2026-10-15', 0, 'tidebreak.svg', 'tidebreak-banner.svg'),
(17, 'Citadel Builder', 'Design a medieval fortress block by block and defend it against sieges you can plan for or ignore at your peril. Detailed physics, a deep economy and a sandbox mode with no limits.', 31.99, 6, 'Brickhouse', 'Brickhouse', '2025-03-11', 0, 'citadel-builder.svg', 'citadel-builder-banner.svg'),
(18, 'Ghost Circuit', 'A precise puzzle platformer where you play a ghost trapped inside a failing machine. Rewire the level around you, record your own echoes and race the power surge.', 9.99, 8, 'Two Candles', 'Two Candles', '2026-05-27', 0, 'ghost-circuit.svg', 'ghost-circuit-banner.svg');

INSERT INTO orders (id, user_id, total, status, payment_method, card_last4, created_at) VALUES
(1, 2, 79.98, 'Completed', 'Card', '4242', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 2, 24.99, 'Completed', 'Card', '4242', DATE_SUB(NOW(), INTERVAL 9 DAY)),
(3, 2, 32.98, 'Processing', 'Card', '4242', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(4, 3, 84.98, 'Completed', 'Card', '4242', DATE_SUB(NOW(), INTERVAL 40 DAY)),
(5, 3, 39.99, 'Completed', 'Card', '4242', DATE_SUB(NOW(), INTERVAL 20 DAY)),
(6, 4, 49.99, 'Completed', 'Card', '4242', DATE_SUB(NOW(), INTERVAL 75 DAY)),
(7, 4, 57.98, 'Cancelled', 'Card', '4242', DATE_SUB(NOW(), INTERVAL 33 DAY)),
(8, 5, 29.99, 'Completed', 'Card', '4242', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(9, 5, 54.98, 'Processing', 'Card', '4242', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(10, 3, 55.96, 'Completed', 'Card', '4242', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(11, 4, 16.99, 'Pending', 'Card', '4242', DATE_SUB(NOW(), INTERVAL 0 DAY)),
(12, 2, 84.98, 'Completed', 'Card', '4242', DATE_SUB(NOW(), INTERVAL 95 DAY)),
(13, 3, 49.99, 'Completed', 'Card', '4242', DATE_SUB(NOW(), INTERVAL 110 DAY));

INSERT INTO order_items (order_id, game_id, title, price, quantity) VALUES
(1, 1, 'Neon Drifter', 29.99, 1),
(1, 3, 'Hollow Kingdoms', 49.99, 1),
(2, 7, 'Voidrunner', 24.99, 1),
(3, 13, 'Whisper Woods', 17.99, 1),
(3, 6, 'Pixel Harvest', 14.99, 1),
(4, 2, 'Eclipse Protocol', 39.99, 1),
(4, 5, 'Iron Meridian', 44.99, 1),
(5, 10, 'Skyforge Racing', 39.99, 1),
(6, 3, 'Hollow Kingdoms', 49.99, 1),
(7, 8, 'Crimson Tactics', 29.99, 1),
(7, 12, 'Cobalt Arena', 27.99, 1),
(8, 1, 'Neon Drifter', 29.99, 1),
(9, 4, 'Starfall Frontier', 34.99, 1),
(9, 9, 'Last Light Outpost', 19.99, 1),
(10, 11, 'Mythborne Online', 19.99, 1),
(10, 15, 'Dungeon Syndicate', 12.99, 2),
(10, 18, 'Ghost Circuit', 9.99, 1),
(11, 16, 'Tidebreak', 16.99, 1),
(12, 5, 'Iron Meridian', 44.99, 1),
(12, 2, 'Eclipse Protocol', 39.99, 1),
(13, 3, 'Hollow Kingdoms', 49.99, 1);

INSERT INTO reviews (game_id, user_id, rating, comment, created_at) VALUES
(1, 2, 5, 'Pure style. The drift system clicks after an hour and the soundtrack is unreal.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(1, 3, 4, 'Great handling and the night routes look gorgeous. A few repeated tracks.', DATE_SUB(NOW(), INTERVAL 7 DAY)),
(1, 5, 5, 'Best racing game I have played in years.', DATE_SUB(NOW(), INTERVAL 11 DAY)),
(2, 3, 4, 'Tight co-op and brilliant mission design. Wish there were more maps.', DATE_SUB(NOW(), INTERVAL 15 DAY)),
(2, 4, 5, 'Played every night with friends for a week.', DATE_SUB(NOW(), INTERVAL 19 DAY)),
(3, 2, 5, 'The world reacts to your choices in a way few RPGs manage. Dark, moody and long.', DATE_SUB(NOW(), INTERVAL 23 DAY)),
(3, 4, 4, 'Combat takes patience but is very rewarding.', DATE_SUB(NOW(), INTERVAL 27 DAY)),
(3, 3, 5, 'My game of the year so far.', DATE_SUB(NOW(), INTERVAL 31 DAY)),
(4, 5, 4, 'Easy to learn, surprisingly deep. Fleet designer is addictive.', DATE_SUB(NOW(), INTERVAL 35 DAY)),
(5, 4, 4, 'Mech combat feels weighty and the bosses are spectacular.', DATE_SUB(NOW(), INTERVAL 39 DAY)),
(5, 2, 5, 'Co-op campaign is a blast.', DATE_SUB(NOW(), INTERVAL 43 DAY)),
(6, 2, 5, 'So relaxing. The villagers are charming.', DATE_SUB(NOW(), INTERVAL 47 DAY)),
(6, 5, 4, 'Lovely pixel art, a little slow in winter.', DATE_SUB(NOW(), INTERVAL 51 DAY)),
(7, 3, 4, 'Every run feels different. Hard but fair.', DATE_SUB(NOW(), INTERVAL 55 DAY)),
(7, 2, 5, 'I keep saying one more run.', DATE_SUB(NOW(), INTERVAL 59 DAY)),
(8, 4, 4, 'Smart tactics and a great map editor.', DATE_SUB(NOW(), INTERVAL 63 DAY)),
(9, 5, 5, 'Atmospheric and emotional. The lamp mechanic is clever.', DATE_SUB(NOW(), INTERVAL 67 DAY)),
(10, 3, 4, 'Sky cities look stunning and weather changes the race.', DATE_SUB(NOW(), INTERVAL 71 DAY)),
(10, 2, 5, 'Split-screen with friends is a riot.', DATE_SUB(NOW(), INTERVAL 75 DAY)),
(12, 4, 3, 'Fun matches but I wish the maps were more varied.', DATE_SUB(NOW(), INTERVAL 79 DAY)),
(13, 2, 5, 'Cosy, clever and beautifully written.', DATE_SUB(NOW(), INTERVAL 83 DAY)),
(13, 3, 4, 'Gentle puzzles and a lovely forest soundtrack.', DATE_SUB(NOW(), INTERVAL 87 DAY)),
(15, 5, 4, 'Heist planning is surprisingly satisfying.', DATE_SUB(NOW(), INTERVAL 91 DAY)),
(18, 3, 5, 'Tight puzzles, tiny price, huge fun.', DATE_SUB(NOW(), INTERVAL 95 DAY));

INSERT INTO wishlist (user_id, game_id) VALUES (2, 4), (2, 10), (2, 16), (3, 13), (4, 1);

INSERT INTO cart (user_id, game_id, quantity) VALUES (2, 9, 1);
