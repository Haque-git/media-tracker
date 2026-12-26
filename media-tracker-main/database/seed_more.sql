USE media_tracker;
SET NAMES utf8mb4;

-- Extra sample data: 40 more media items (IDs 6-45) plus creators, studios,
-- genres, user activity and sample tier lists. Needs schema.sql + seed.sql first.
-- Uses INSERT IGNORE, so running it twice does not cause errors.
-- Figures such as runtimes, durations and page counts are approximate sample data.

-- ---------- Genres (new IDs 6-18) ----------
INSERT IGNORE INTO genre (genre_id, name) VALUES
(6, 'Adventure'), (7, 'Crime'), (8, 'Animation'), (9, 'Thriller'), (10, 'RPG'),
(11, 'Puzzle'), (12, 'Simulation'), (13, 'Dystopian'), (14, 'Classic'),
(15, 'Pop'), (16, 'Hip-Hop'), (17, 'Comedy'), (18, 'Indie');

-- ---------- Creators (new IDs 5-34) ----------
INSERT IGNORE INTO creator (creator_id, name, creator_type, country) VALUES
(5,  'Hayao Miyazaki',      'Director',  'Japan'),
(6,  'Bong Joon-ho',        'Director',  'South Korea'),
(7,  'Quentin Tarantino',   'Director',  'United States'),
(8,  'Francis Ford Coppola','Director',  'United States'),
(9,  'Frank Darabont',      'Director',  'United States'),
(10, 'Damien Chazelle',     'Director',  'United States'),
(11, 'The Wachowskis',      'Director',  'United States'),
(12, 'John Lasseter',       'Director',  'United States'),
(13, 'J.R.R. Tolkien',      'Author',    'United Kingdom'),
(14, 'George Orwell',       'Author',    'United Kingdom'),
(15, 'Frank Herbert',       'Author',    'United States'),
(16, 'Jane Austen',         'Author',    'United Kingdom'),
(17, 'Harper Lee',          'Author',    'United States'),
(18, 'F. Scott Fitzgerald', 'Author',    'United States'),
(19, 'William Gibson',      'Author',    'United States'),
(20, 'Mary Shelley',        'Author',    'United Kingdom'),
(21, 'Patrick Rothfuss',    'Author',    'United States'),
(22, 'Douglas Adams',       'Author',    'United Kingdom'),
(23, 'Hidemaro Fujibayashi','Director',  'Japan'),
(24, 'Eric Barone',         'Developer', 'United States'),
(25, 'John Lennon',         'Artist',    'United Kingdom'),
(26, 'Michael Jackson',     'Artist',    'United States'),
(27, 'Nirvana',             'Band',      'United States'),
(28, 'Eagles',              'Band',      'United States'),
(29, 'Led Zeppelin',        'Band',      'United Kingdom'),
(30, 'Bob Dylan',           'Artist',    'United States'),
(31, 'The Beatles',         'Band',      'United Kingdom'),
(32, 'Adele',               'Artist',    'United Kingdom'),
(33, 'Prince',              'Artist',    'United States'),
(34, 'Eminem',              'Artist',    'United States');

-- ---------- Studios (new IDs 3-11) ----------
INSERT IGNORE INTO studio (studio_id, name, founder_year, city, headquarters, country) VALUES
(3,  'Studio Ghibli',       1985, 'Tokyo',         'Koganei',    'Japan'),
(4,  'Pixar',               1986, 'Emeryville',    'Pixar Animation Studios', 'United States'),
(5,  'Nintendo',            1889, 'Kyoto',         'Minami-ku',  'Japan'),
(6,  'CD Projekt Red',      2002, 'Warsaw',        'Warsaw',     'Poland'),
(7,  'Rockstar Games',      1998, 'New York',      'New York',   'United States'),
(8,  'Valve',               1996, 'Bellevue',      'Bellevue',   'United States'),
(9,  'Mojang Studios',      2009, 'Stockholm',     'Stockholm',  'Sweden'),
(10, 'Supergiant Games',    2009, 'San Francisco', 'San Francisco', 'United States'),
(11, 'Paramount Pictures',  1912, 'Hollywood',     'Hollywood',  'United States');

-- ---------- Media items 6-15: films ----------
INSERT IGNORE INTO media_item (item_id, title, description, media_type, release_date, created_by, is_public) VALUES
(6,  'The Dark Knight',            'Batman faces the Joker in a battle for Gotham''s soul.',        'FILM', '2008-07-18', 1, 1),
(7,  'Interstellar',               'Astronauts travel through a wormhole to save humanity.',        'FILM', '2014-11-07', 1, 1),
(8,  'The Matrix',                 'A hacker discovers that reality is a simulation.',              'FILM', '1999-03-31', 2, 1),
(9,  'Spirited Away',              'A girl enters a spirit world and must free her parents.',       'FILM', '2001-07-20', 2, 1),
(10, 'Parasite',                   'A poor family schemes its way into a wealthy household.',       'FILM', '2019-05-30', 3, 1),
(11, 'Toy Story',                  'A cowboy doll and a space ranger toy learn to be friends.',     'FILM', '1995-11-22', 3, 1),
(12, 'Pulp Fiction',               'Interwoven crime stories in Los Angeles.',                      'FILM', '1994-10-14', 1, 1),
(13, 'The Godfather',              'The aging head of a crime family hands power to his son.',      'FILM', '1972-03-24', 2, 1),
(14, 'Whiplash',                   'A young drummer is pushed to the limit by a harsh teacher.',    'FILM', '2014-10-10', 3, 1),
(15, 'The Shawshank Redemption',   'Two prisoners form a friendship over decades.',                 'FILM', '1994-09-23', 1, 1);

INSERT IGNORE INTO film (item_id, runtime, age_rating) VALUES
(6, 152, 'PG-13'), (7, 169, 'PG-13'), (8, 136, 'R'), (9, 125, 'PG'), (10, 132, 'R'),
(11, 81, 'G'), (12, 154, 'R'), (13, 175, 'R'), (14, 106, 'R'), (15, 142, 'R');

-- ---------- Media items 16-25: games ----------
INSERT IGNORE INTO media_item (item_id, title, description, media_type, release_date, created_by, is_public) VALUES
(16, 'The Legend of Zelda: Breath of the Wild', 'Explore a vast open Hyrule and defeat Calamity Ganon.',       'GAME', '2017-03-03', 1, 1),
(17, 'The Witcher 3: Wild Hunt',    'A monster hunter searches for his adopted daughter.',                    'GAME', '2015-05-19', 1, 1),
(18, 'Red Dead Redemption 2',       'An outlaw gang struggles to survive in the American West.',              'GAME', '2018-10-26', 2, 1),
(19, 'Portal 2',                    'Solve physics puzzles with a portal gun and a sarcastic AI.',            'GAME', '2011-04-19', 2, 1),
(20, 'Minecraft',                   'Build and survive in a world made of blocks.',                           'GAME', '2011-11-18', 3, 1),
(21, 'Hades',                       'Fight out of the underworld in a fast roguelike.',                       'GAME', '2020-09-17', 3, 1),
(22, 'Celeste',                     'Climb a mountain in a tough but kind platformer.',                       'GAME', '2018-01-25', 1, 1),
(23, 'Dark Souls',                  'A punishing action RPG set in a decaying dark-fantasy world.',           'GAME', '2011-09-22', 2, 1),
(24, 'Super Mario Odyssey',         'Mario travels across kingdoms with a living hat.',                       'GAME', '2017-10-27', 3, 1),
(25, 'Stardew Valley',              'Restore a run-down farm and build a life in a small town.',              'GAME', '2016-02-26', 1, 1);

INSERT IGNORE INTO game (item_id, platforms, game_mode) VALUES
(16, 'Nintendo Switch, Wii U',                'Single-player'),
(17, 'PC, PS4, Xbox One, Switch',             'Single-player'),
(18, 'PC, PS4, Xbox One',                     'Single-player, Online'),
(19, 'PC, PS3, Xbox 360',                     'Single-player, Co-op'),
(20, 'PC, Consoles, Mobile',                  'Single-player, Multiplayer'),
(21, 'PC, Switch, PS5, Xbox',                 'Single-player'),
(22, 'PC, Switch, PS4, Xbox One',             'Single-player'),
(23, 'PS3, Xbox 360, PC',                     'Single-player, Online'),
(24, 'Nintendo Switch',                       'Single-player, Co-op'),
(25, 'PC, Consoles, Mobile',                  'Single-player, Co-op');

-- ---------- Media items 26-35: books ----------
INSERT IGNORE INTO media_item (item_id, title, description, media_type, release_date, created_by, is_public) VALUES
(26, 'The Hobbit',                           'A hobbit joins dwarves on a quest to reclaim their treasure.',    'BOOK', '1937-09-21', 1, 1),
(27, 'Nineteen Eighty-Four',                 'Life under total surveillance in a totalitarian state.',          'BOOK', '1949-06-08', 1, 1),
(28, 'Dune',                                 'A noble family takes control of a desert planet and its spice.',  'BOOK', '1965-08-01', 2, 1),
(29, 'Pride and Prejudice',                  'Elizabeth Bennet and Mr Darcy navigate class and first impressions.', 'BOOK', '1813-01-28', 2, 1),
(30, 'To Kill a Mockingbird',                'A lawyer defends an innocent man in a prejudiced town.',          'BOOK', '1960-07-11', 3, 1),
(31, 'The Great Gatsby',                     'A mysterious millionaire chases a lost love in the Jazz Age.',    'BOOK', '1925-04-10', 3, 1),
(32, 'Neuromancer',                          'A washed-up hacker takes one last job in cyberspace.',            'BOOK', '1984-07-01', 1, 1),
(33, 'Frankenstein',                         'A scientist creates life and then abandons his creation.',        'BOOK', '1818-01-01', 2, 1),
(34, 'The Name of the Wind',                 'A legendary figure tells the story of his own life.',             'BOOK', '2007-03-27', 3, 1),
(35, 'The Hitchhiker''s Guide to the Galaxy','Arthur Dent escapes Earth moments before it is demolished.',      'BOOK', '1979-10-12', 1, 1);

INSERT IGNORE INTO book (item_id, isbn, publisher, page_count) VALUES
(26, '9780547928227', 'George Allen & Unwin', 310),
(27, '9780451524935', 'Secker & Warburg',     328),
(28, '9780441013593', 'Chilton Books',        412),
(29, NULL,            'T. Egerton',           279),
(30, '9780061120084', 'J. B. Lippincott & Co.', 281),
(31, '9780743273565', 'Charles Scribner''s Sons', 180),
(32, NULL,            'Ace Books',            271),
(33, NULL,            'Lackington, Hughes, Harding, Mavor & Jones', 280),
(34, NULL,            'DAW Books',            662),
(35, NULL,            'Pan Books',            224);

-- ---------- Media items 36-45: songs ----------
INSERT IGNORE INTO media_item (item_id, title, description, media_type, release_date, created_by, is_public) VALUES
(36, 'Imagine',                    'A gentle piano ballad about peace.',                         'SONG', '1971-10-11', 1, 1),
(37, 'Billie Jean',                'A pop and funk hit built on an unforgettable bassline.',     'SONG', '1983-01-02', 1, 1),
(38, 'Smells Like Teen Spirit',    'The grunge anthem that defined a generation.',               'SONG', '1991-09-10', 2, 1),
(39, 'Hotel California',           'A slow-burning story of a strange hotel and its guests.',    'SONG', '1977-02-22', 2, 1),
(40, 'Stairway to Heaven',         'An eight-minute rock epic that builds from folk to hard rock.', 'SONG', '1971-11-08', 3, 1),
(41, 'Like a Rolling Stone',       'A bitter, sprawling folk-rock classic.',                     'SONG', '1965-07-20', 3, 1),
(42, 'Hey Jude',                   'A comforting ballad with a famous singalong ending.',        'SONG', '1968-08-26', 1, 1),
(43, 'Rolling in the Deep',        'A powerful soul-pop breakup song.',                          'SONG', '2010-11-29', 2, 1),
(44, 'Purple Rain',                'A guitar-led rock ballad and title track of the film.',      'SONG', '1984-06-25', 3, 1),
(45, 'Lose Yourself',              'A motivational hip-hop track from a film soundtrack.',       'SONG', '2002-10-28', 1, 1);

INSERT IGNORE INTO song (item_id, album, duration_sec) VALUES
(36, 'Imagine',                  183),
(37, 'Thriller',                 294),
(38, 'Nevermind',                301),
(39, 'Hotel California',         390),
(40, 'Led Zeppelin IV',          482),
(41, 'Highway 61 Revisited',     373),
(42, 'Hey Jude',                 431),
(43, '21',                       228),
(44, 'Purple Rain',              521),
(45, '8 Mile (Soundtrack)',      326);

-- ---------- Genres of the new items ----------
INSERT IGNORE INTO media_genre (item_id, genre_id) VALUES
(6,1),(6,7),(6,9),
(7,3),(7,2),
(8,3),(8,1),
(9,8),(9,4),(9,6),
(10,2),(10,9),(10,17),
(11,8),(11,17),(11,6),
(12,7),(12,2),
(13,7),(13,2),
(14,2),
(15,2),(15,7),
(16,6),(16,1),
(17,10),(17,4),(17,6),
(18,6),(18,1),
(19,11),(19,3),(19,17),
(20,12),(20,6),
(21,1),(21,18),(21,4),
(22,18),(22,6),
(23,10),(23,4),(23,1),
(24,6),(24,1),
(25,12),(25,18),
(26,4),(26,6),(26,14),
(27,13),(27,3),(27,14),
(28,3),(28,14),
(29,2),(29,14),
(30,2),(30,14),
(31,2),(31,14),
(32,3),(32,13),
(33,14),(33,3),
(34,4),(34,6),
(35,3),(35,17),
(36,15),(36,5),
(37,15),
(38,5),
(39,5),
(40,5),
(41,5),
(42,15),(42,5),
(43,15),
(44,5),(44,15),
(45,16);

-- ---------- Creators of the new items ----------
INSERT IGNORE INTO media_creator (item_id, creator_id, role) VALUES
(6,1,'Director'), (7,1,'Director'), (8,11,'Director'), (9,5,'Director'), (10,6,'Director'),
(11,12,'Director'), (12,7,'Director'), (13,8,'Director'), (14,10,'Director'), (15,9,'Director'),
(16,23,'Director'), (23,3,'Director'), (25,24,'Developer'),
(26,13,'Author'), (27,14,'Author'), (28,15,'Author'), (29,16,'Author'), (30,17,'Author'),
(31,18,'Author'), (32,19,'Author'), (33,20,'Author'), (34,21,'Author'), (35,22,'Author'),
(36,25,'Performer'), (37,26,'Performer'), (38,27,'Performer'), (39,28,'Performer'), (40,29,'Performer'),
(41,30,'Performer'), (42,31,'Performer'), (43,32,'Performer'), (44,33,'Performer'), (45,34,'Performer');

-- ---------- Studios of the new items ----------
INSERT IGNORE INTO media_studio (item_id, studio_id) VALUES
(6,1), (7,11), (8,1), (9,3), (11,4), (13,11),
(16,5), (17,6), (18,7), (19,8), (20,9), (21,10), (23,2), (24,5);

-- ---------- Reviews ----------
INSERT IGNORE INTO review (user_id, item_id, rating, comment) VALUES
(1, 6, 10, 'Best superhero film, and the Joker is unforgettable.'),
(1, 7, 9,  'Big ideas and a great score.'),
(1, 8, 9,  'Still holds up.'),
(1, 9, 10, 'Beautiful and strange.'),
(1, 16, 10, 'Pure exploration.'),
(1, 17, 9, 'Side quests with real stories.'),
(1, 23, 8, 'Tough, but fair.'),
(1, 26, 9, 'A cozy adventure.'),
(1, 27, 8, 'Chilling.'),
(1, 36, 7, 'Simple and lovely.'),
(2, 6, 9,  'Brilliant villain.'),
(2, 8, 8,  'Great action and ideas.'),
(2, 12, 9, 'Sharp dialogue.'),
(2, 13, 10,'A masterpiece.'),
(2, 19, 10,'Funny and clever.'),
(2, 21, 9, 'Great combat loop.'),
(2, 28, 9, 'Dense but worth it.'),
(2, 37, 9, 'That bassline.'),
(2, 38, 8, 'Raw energy.'),
(3, 10, 10,'Sharp and surprising.'),
(3, 11, 9, 'Charming and timeless.'),
(3, 14, 9, 'Intense from start to finish.'),
(3, 15, 10,'Hopeful and moving.'),
(3, 20, 8, 'Endless creativity.'),
(3, 25, 9, 'Very relaxing.'),
(3, 31, 7, 'Beautiful prose.'),
(3, 40, 9, 'Epic build-up.'),
(3, 45, 8, 'Motivating.');

-- ---------- Tracking (status), so users have finished items for tier lists ----------
INSERT IGNORE INTO user_tracking (user_id, item_id, status) VALUES
(1, 6,  'finished'), (1, 7,  'finished'), (1, 8,  'finished'), (1, 9,  'finished'),
(1, 16, 'finished'), (1, 17, 'finished'), (1, 23, 'finished'),
(1, 26, 'finished'), (1, 27, 'finished'), (1, 36, 'finished'),
(1, 10, 'wishlist'), (1, 21, 'wishlist'), (1, 28, 'in_progress'), (1, 22, 'abandoned'),
(2, 6,  'finished'), (2, 8,  'finished'), (2, 12, 'finished'), (2, 13, 'finished'),
(2, 19, 'finished'), (2, 21, 'finished'), (2, 28, 'finished'), (2, 37, 'finished'),
(2, 38, 'finished'), (2, 9,  'wishlist'), (2, 18, 'in_progress'), (2, 29, 'abandoned'),
(3, 10, 'finished'), (3, 11, 'finished'), (3, 14, 'finished'), (3, 15, 'finished'),
(3, 20, 'finished'), (3, 25, 'finished'), (3, 31, 'finished'), (3, 40, 'finished'),
(3, 45, 'finished'), (3, 24, 'in_progress'), (3, 33, 'wishlist'), (3, 34, 'wishlist');

-- ---------- Tier lists ----------
INSERT IGNORE INTO tier_list (list_id, user_id, title, is_public) VALUES
(2, 1, 'Sci-Fi & Mind-Benders', 1),
(3, 1, 'Finished Games', 0),
(4, 2, 'Crime and Action Films', 1),
(5, 2, 'Books & Songs', 1),
(6, 3, 'Cozy and Creative Picks', 1),
(7, 3, 'Dramas to Revisit', 0),
(8, 2, 'Unranked Collection', 1);

INSERT IGNORE INTO tier_list_item (list_id, item_id, tier_label, position) VALUES
(2, 1, 'S', 1), (2, 8, 'S', 2), (2, 7, 'A', 1), (2, 27, 'B', 1),
(3, 16, 'S', 1), (3, 17, 'A', 1), (3, 23, 'B', 1),
(4, 13, 'S', 1), (4, 6, 'A', 1), (4, 1, 'A', 2), (4, 8, 'B', 1), (4, 12, 'B', 2),
(5, 28, 'S', 1), (5, 4, 'A', 1), (5, 38, 'A', 2),
(6, 20, 'S', 1), (6, 25, 'S', 2), (6, 11, 'A', 1), (6, 40, 'B', 1),
(7, 10, 'S', 1), (7, 15, 'A', 1), (7, 14, 'B', 1), (7, 31, 'C', 1);

-- ---------- Recommendations ----------
INSERT IGNORE INTO recommendation (user_id, item_id, score) VALUES
(1, 13, 0.91), (1, 21, 0.88), (1, 15, 0.84),
(2, 7,  0.90), (2, 16, 0.87), (2, 23, 0.80),
(3, 9,  0.92), (3, 19, 0.86), (3, 26, 0.79);
