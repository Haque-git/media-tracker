USE media_tracker;

INSERT INTO user (user_id, username, email, password_hash, first_name, last_name) VALUES
(1, 'alice', 'alice@example.com', 'placeholder', 'Alice', 'Rahman'),
(2, 'bob',   'bob@example.com',   'placeholder', 'Bob',   'Khan'),
(3, 'carol', 'carol@example.com', 'placeholder', 'Carol', 'Das');

INSERT INTO genre (genre_id, name) VALUES
(1, 'Action'), (2, 'Drama'), (3, 'Sci-Fi'), (4, 'Fantasy'), (5, 'Rock');

INSERT INTO creator (creator_id, name, creator_type, country) VALUES
(1, 'Christopher Nolan',   'Director', 'United Kingdom'),
(2, 'J.K. Rowling',        'Author',   'United Kingdom'),
(3, 'Hidetaka Miyazaki',   'Director', 'Japan'),
(4, 'Queen',               'Band',     'United Kingdom');

INSERT INTO studio (studio_id, name, founder_year, city, headquarters, country) VALUES
(1, 'Warner Bros.', 1923, 'Burbank', 'Warner Bros. Studios', 'USA'),
(2, 'FromSoftware', 1986, 'Tokyo',   'Shibuya',              'Japan');

INSERT INTO media_item (item_id, title, description, media_type, release_date, created_by, is_public) VALUES
(1, 'Inception',                              'A thief enters dreams to plant an idea.', 'FILM', '2010-07-16', 1, 1),
(2, 'Elden Ring',                             'Open-world action RPG.',                  'GAME', '2022-02-25', 1, 1),
(3, 'Harry Potter and the Philosopher''s Stone', 'A boy discovers he is a wizard.',      'BOOK', '1997-06-26', 2, 1),
(4, 'Bohemian Rhapsody',                      'Six-minute rock epic.',                   'SONG', '1975-10-31', 2, 1),
(5, 'Secret Draft',                           'Private item for testing is_public.',     'FILM', '2025-01-01', 3, 0);

INSERT INTO song (item_id, album, duration_sec) VALUES (4, 'A Night at the Opera', 354);
INSERT INTO film (item_id, runtime, age_rating) VALUES (1, 148, 'PG-13'), (5, 100, 'PG');
INSERT INTO game (item_id, platforms, game_mode) VALUES (2, 'PC, PS5, Xbox', 'Single-player');
INSERT INTO book (item_id, isbn, publisher, page_count) VALUES (3, '9780747532699', 'Bloomsbury', 223);

INSERT INTO media_photo (item_id, file_path, is_cover, uploaded_by) VALUES
(1, 'uploads/inception_cover.jpg', 1, 1),
(1, 'uploads/inception_scene.jpg', 0, 1);

INSERT INTO media_genre (item_id, genre_id) VALUES
(1, 1), (1, 3), (2, 1), (2, 4), (3, 4), (4, 5), (5, 2);

INSERT INTO media_creator (item_id, creator_id, role) VALUES
(1, 1, 'Director'), (3, 2, 'Author'), (2, 3, 'Director'), (4, 4, 'Performer');

INSERT INTO media_studio (item_id, studio_id) VALUES (1, 1), (2, 2);

INSERT INTO review (user_id, item_id, rating, comment) VALUES
(1, 1, 9, 'Mind-bending.'),
(1, 2, 8, 'Hard but rewarding.'),
(2, 1, 10, 'One of my favourites.'),
(2, 4, 9, 'Timeless.');

INSERT INTO user_tracking (user_id, item_id, status) VALUES
(1, 1, 'finished'),
(1, 2, 'in_progress'),
(1, 3, 'wishlist'),
(2, 1, 'finished'),
(2, 4, 'finished');

INSERT INTO recommendation (user_id, item_id, score) VALUES
(1, 4, 0.85),
(2, 2, 0.78);

INSERT INTO follows (follower_id, followed_id) VALUES (1, 2), (2, 1), (1, 3);

INSERT INTO tier_list (list_id, user_id, title, is_public) VALUES (1, 1, 'My favourites', 1);
INSERT INTO tier_list_item (list_id, item_id, tier_label, position) VALUES
(1, 1, 'S', 1),
(1, 2, 'A', 1);

INSERT INTO physical_copy (copy_id, item_id, owner_id, `condition`, is_available) VALUES
(1, 3, 1, 'good', 1),
(2, 2, 2, 'new',  0);

INSERT INTO loan (copy_id, borrower_id, requested_at, due_date, returned_at, loan_status) VALUES
(2, 1, '2026-11-05 10:00:00', '2026-11-20', NULL, 'active'),
(1, 2, '2026-10-01 09:00:00', '2026-10-15', '2026-10-14 18:00:00', 'returned');