DROP DATABASE IF EXISTS media_tracker;
CREATE DATABASE media_tracker CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE media_tracker;


CREATE TABLE user (
  user_id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  email         VARCHAR(255) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  first_name    VARCHAR(100) NOT NULL,
  last_name     VARCHAR(100) NOT NULL,
  full_name     VARCHAR(201) AS (CONCAT(first_name, ' ', last_name)) PERSISTENT,
  joined_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE creator (
  creator_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name         VARCHAR(150) NOT NULL,
  creator_type VARCHAR(50)  NOT NULL,
  country      VARCHAR(100)
) ENGINE=InnoDB;

CREATE TABLE studio (
  studio_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name         VARCHAR(150) NOT NULL,
  founder_year SMALLINT,
  city         VARCHAR(100),
  headquarters VARCHAR(150),
  country      VARCHAR(100)
) ENGINE=InnoDB;

CREATE TABLE genre (
  genre_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name     VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE media_item (
  item_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title        VARCHAR(255) NOT NULL,
  description  TEXT,
  media_type   ENUM('SONG','FILM','GAME','BOOK') NOT NULL,
  release_date DATE,
  created_by   INT UNSIGNED NULL,              -- user who added the item
  is_public    BOOLEAN NOT NULL DEFAULT TRUE,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_media_type (media_type),
  INDEX idx_media_title (title),
  FOREIGN KEY (created_by) REFERENCES user(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE media_photo (
  photo_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_id     INT UNSIGNED NOT NULL,
  file_path   VARCHAR(500) NOT NULL,
  is_cover    BOOLEAN NOT NULL DEFAULT FALSE,
  uploaded_by INT UNSIGNED NULL,
  uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (item_id)     REFERENCES media_item(item_id) ON DELETE CASCADE,
  FOREIGN KEY (uploaded_by) REFERENCES user(user_id)       ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE song (
  item_id      INT UNSIGNED PRIMARY KEY,
  album        VARCHAR(255),
  duration_sec INT UNSIGNED,
  FOREIGN KEY (item_id) REFERENCES media_item(item_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE film (
  item_id    INT UNSIGNED PRIMARY KEY,
  runtime    SMALLINT UNSIGNED,
  age_rating VARCHAR(10),
  FOREIGN KEY (item_id) REFERENCES media_item(item_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE game (
  item_id   INT UNSIGNED PRIMARY KEY,
  platforms VARCHAR(255),
  game_mode VARCHAR(100),
  FOREIGN KEY (item_id) REFERENCES media_item(item_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE book (
  item_id    INT UNSIGNED PRIMARY KEY,
  isbn       VARCHAR(20) UNIQUE,
  publisher  VARCHAR(150),
  page_count INT UNSIGNED,
  FOREIGN KEY (item_id) REFERENCES media_item(item_id) ON DELETE CASCADE
) ENGINE=InnoDB;


CREATE TABLE media_genre (
  item_id  INT UNSIGNED NOT NULL,
  genre_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (item_id, genre_id)
  FOREIGN KEY (item_id)  REFERENCES media_item(item_id) ON DELETE CASCADE,
  FOREIGN KEY (genre_id) REFERENCES genre(genre_id)     ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE media_creator (
  item_id    INT UNSIGNED NOT NULL,
  creator_id INT UNSIGNED NOT NULL,
  role       VARCHAR(80)  NOT NULL,
  PRIMARY KEY (item_id, creator_id, role),
  FOREIGN KEY (item_id)    REFERENCES media_item(item_id) ON DELETE CASCADE,
  FOREIGN KEY (creator_id) REFERENCES creator(creator_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE media_studio (
  item_id   INT UNSIGNED NOT NULL,
  studio_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (item_id, studio_id),
  FOREIGN KEY (item_id)   REFERENCES media_item(item_id) ON DELETE CASCADE,
  FOREIGN KEY (studio_id) REFERENCES studio(studio_id)   ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE review (
  user_id    INT UNSIGNED NOT NULL,
  item_id    INT UNSIGNED NOT NULL,
  rating     TINYINT UNSIGNED NOT NULL,
  comment    TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, item_id),
  CONSTRAINT chk_review_rating CHECK (rating BETWEEN 1 AND 10),
  FOREIGN KEY (user_id) REFERENCES user(user_id)       ON DELETE CASCADE,
  FOREIGN KEY (item_id) REFERENCES media_item(item_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE user_tracking (
  user_id    INT UNSIGNED NOT NULL,
  item_id    INT UNSIGNED NOT NULL,
  status     ENUM('wishlist','in_progress','finished','abandoned') NOT NULL DEFAULT 'wishlist',
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, item_id),
  FOREIGN KEY (user_id) REFERENCES user(user_id)       ON DELETE CASCADE,
  FOREIGN KEY (item_id) REFERENCES media_item(item_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE recommendation (
  user_id      INT UNSIGNED NOT NULL,
  item_id      INT UNSIGNED NOT NULL,
  score        DECIMAL(5,2) NOT NULL,
  generated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, item_id),
  FOREIGN KEY (user_id) REFERENCES user(user_id)       ON DELETE CASCADE,
  FOREIGN KEY (item_id) REFERENCES media_item(item_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE follows (
  follower_id INT UNSIGNED NOT NULL,
  followed_id INT UNSIGNED NOT NULL,
  followed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (follower_id, followed_id),
  CONSTRAINT chk_no_self_follow CHECK (follower_id <> followed_id),
  FOREIGN KEY (follower_id) REFERENCES user(user_id) ON DELETE CASCADE,
  FOREIGN KEY (followed_id) REFERENCES user(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;


CREATE TABLE tier_list (
  list_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  title      VARCHAR(150) NOT NULL,
  is_public  BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES user(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;


CREATE TABLE tier_list_item (
  list_id    INT UNSIGNED NOT NULL,
  item_id    INT UNSIGNED NOT NULL,
  tier_label VARCHAR(20)  NOT NULL,
  position   INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (list_id, item_id),
  FOREIGN KEY (list_id) REFERENCES tier_list(list_id)  ON DELETE CASCADE,
  FOREIGN KEY (item_id) REFERENCES media_item(item_id) ON DELETE CASCADE
) ENGINE=InnoDB;


CREATE TABLE physical_copy (
  copy_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_id      INT UNSIGNED NOT NULL,
  owner_id     INT UNSIGNED NOT NULL,
  `condition`  ENUM('new','good','fair','poor') NOT NULL DEFAULT 'good',
  is_available BOOLEAN NOT NULL DEFAULT TRUE,
  FOREIGN KEY (item_id)  REFERENCES media_item(item_id) ON DELETE CASCADE,
  FOREIGN KEY (owner_id) REFERENCES user(user_id)       ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE loan (
  loan_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  copy_id      INT UNSIGNED NOT NULL,
  borrower_id  INT UNSIGNED NOT NULL,
  requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  due_date     DATE,
  returned_at  DATETIME,
  loan_status  ENUM('requested','approved','active','returned','overdue','rejected') NOT NULL DEFAULT 'requested',
  FOREIGN KEY (copy_id)     REFERENCES physical_copy(copy_id) ON DELETE CASCADE,
  FOREIGN KEY (borrower_id) REFERENCES user(user_id)          ON DELETE CASCADE
) ENGINE=InnoDB;


CREATE VIEW v_user_library AS
SELECT t.user_id, t.item_id, m.title, m.media_type, t.status, t.updated_at
FROM user_tracking t
JOIN media_item m ON m.item_id = t.item_id;

CREATE VIEW v_recent_reviews AS
SELECT r.user_id, r.item_id, m.title, r.rating, r.comment, r.created_at
FROM review r
JOIN media_item m ON m.item_id = r.item_id
ORDER BY r.created_at DESC;

CREATE VIEW v_followed_activity AS
SELECT f.follower_id, r.user_id AS followed_user_id, u.username,
       r.item_id, m.title, r.rating, r.comment, r.created_at
FROM follows f
JOIN review r     ON r.user_id = f.followed_id
JOIN user u       ON u.user_id = r.user_id
JOIN media_item m ON m.item_id = r.item_id
ORDER BY r.created_at DESC;

CREATE VIEW v_loan_overview AS
SELECT l.loan_id, l.borrower_id, pc.owner_id, m.title, l.requested_at, l.due_date,
       l.returned_at,
       CASE
         WHEN l.returned_at IS NULL AND l.due_date < CURDATE() THEN 'overdue'
         ELSE l.loan_status
       END AS effective_status
FROM loan l
JOIN physical_copy pc ON pc.copy_id = l.copy_id
JOIN media_item m     ON m.item_id = pc.item_id;

CREATE VIEW v_item_ratings AS
SELECT item_id, ROUND(AVG(rating), 2) AS avg_rating, COUNT(*) AS review_count
FROM review
GROUP BY item_id;

