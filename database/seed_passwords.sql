USE media_tracker;

-- Gives the three sample users (alice, bob, carol) the password: password123
UPDATE user SET password_hash = '$2y$10$USgjsTIKBVXSc8zaLExg6OylJRZoICkQVQEP3P0tCwBRW9UXF7PkW' WHERE user_id IN (1, 2, 3);
