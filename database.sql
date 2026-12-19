-- =====================================================================
--  Campus Lost & Found  -  database.sql
--  Import this file in phpMyAdmin (SQL tab) or run:  mysql -u root < database.sql
--
--  It creates the database, 5 tables, and ready-made demo data:
--      Admin   : admin@gmail.com   /  Admin1234
--      Student : student@gmail.com /  Student1234
--
--  Shared hosting (InfinityFree ...)?  You cannot create databases with SQL
--  there: create the database in the hosting panel, DELETE the two lines
--  "CREATE DATABASE" and "USE", then import the rest.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS lost_and_found
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lost_and_found;

-- ---------- 1) users ----------
CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100)  NOT NULL,
    email         VARCHAR(150)  NOT NULL UNIQUE,
    password_hash VARCHAR(255)  NOT NULL,
    role          ENUM('user','admin') NOT NULL DEFAULT 'user',
    is_verified   TINYINT(1)    NOT NULL DEFAULT 0,          -- 1 after the Gmail code is confirmed
    otp_code      VARCHAR(64)   DEFAULT NULL,                -- SHA-256 hash of the 6-digit code
    otp_expires   DATETIME      DEFAULT NULL,                -- code is valid for 10 minutes
    otp_attempts  TINYINT UNSIGNED NOT NULL DEFAULT 0,       -- wrong tries for the current code (max 5)
    otp_sent_at   DATETIME      DEFAULT NULL,                -- used for the 60 second resend limit
    avatar        VARCHAR(255)  DEFAULT NULL,                -- "preset_3" or "images/avatars/xxx.jpg"
    theme         ENUM('light','dark') NOT NULL DEFAULT 'light',
    created_at    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 2) items (lost / found reports) ----------
CREATE TABLE IF NOT EXISTS items (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT          NOT NULL,
    title       VARCHAR(150) NOT NULL,
    description TEXT         NOT NULL,
    category    VARCHAR(50)  NOT NULL,
    item_type   ENUM('lost','found')     NOT NULL,
    location    VARCHAR(150) NOT NULL,
    image_path  VARCHAR(255) DEFAULT NULL,
    status      ENUM('active','returned') NOT NULL DEFAULT 'active',
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_items_status_date (status, created_at),
    INDEX idx_items_type (item_type),
    INDEX idx_items_category (category),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 3) remember_tokens ("Remember me" cookie) ----------
CREATE TABLE IF NOT EXISTS remember_tokens (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT      NOT NULL,
    selector   CHAR(32) NOT NULL UNIQUE,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 4) messages (user -> item owner) ----------
CREATE TABLE IF NOT EXISTS messages (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    item_id     INT  NOT NULL,
    sender_id   INT  NOT NULL,
    receiver_id INT  NOT NULL,
    message     TEXT NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id)     REFERENCES items(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id)   REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 5) reports (abuse reports sent to the admin) ----------
CREATE TABLE IF NOT EXISTS reports (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    item_id     INT          NOT NULL,
    reporter_id INT          NOT NULL,
    reason      VARCHAR(255) NOT NULL,
    status      ENUM('pending','resolved') NOT NULL DEFAULT 'pending',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id)     REFERENCES items(id) ON DELETE CASCADE,
    FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  Demo data (already verified, so no email is needed to log in)
-- =====================================================================
INSERT INTO users (id, name, email, password_hash, role, is_verified) VALUES
 (1, 'Demo Admin',   'admin@gmail.com',   '$2y$10$n2dDyLHAsrUs280SbeKMwe0veT0pADgOGj3Bi8AklD3eSj05xtpZW',   'admin', 1),
 (2, 'Demo Student', 'student@gmail.com', '$2y$10$pXCYUJkJXJybuJOPYD.mme4VVUHUMO1sd09th0hx6tYmTjD3ozQsK', 'user',  1);

INSERT INTO items (user_id, title, description, category, item_type, location, image_path, status, created_at) VALUES
 (2, 'Keys on the pavement',      'Small bunch of keys with three keys and a metal ring, found on the pavement next to Gate 2.', 'Keys',        'found', 'Gate 2',                    'images/uploads/926465391ceeeaf667278151bae91591.jpg', 'active',   NOW() - INTERVAL 1 DAY),
 (2, 'Black MATH notebook',       'Black spiral notebook with white math drawings on the cover. My name is not written inside.', 'Books',       'lost',  'Library - 2nd floor',       'images/uploads/3a7074eeca4e2e8112c2b2788f463bfa.jpg', 'active',   NOW() - INTERVAL 2 DAY),
 (1, 'Casio scientific calculator','Black Casio fx-991 calculator, lost after the Mathematics exam.',                              'Electronics', 'lost',  'Lecture Hall B',            'images/uploads/c107cec45a36753ac453665f4b86f5b5.webp','active',   NOW() - INTERVAL 3 DAY),
 (1, 'White wireless earbuds',    'White earbuds in their charging case, found on a cafeteria table.',                              'Electronics', 'found', 'Cafeteria',                 'images/uploads/5aeaa17613930fd994b4ec47b448e839.jpg', 'active',   NOW() - INTERVAL 3 DAY),
 (2, 'Navy zip hoodie',           'Navy blue hoodie with a front zip, size M. Left on a bench after the sports lesson.',           'Clothing',    'lost',  'Sports hall',               'images/uploads/05308f9965fdfce90e5983c89cafca5d.jpg', 'active',   NOW() - INTERVAL 4 DAY),
 (1, 'Black leather wallet',      'Small black wallet. It is with the security guard at the main gate; tell me what is inside to claim it.', 'Accessories', 'found', 'Main gate',        'images/uploads/ea6e816a6070069c85e1f2a6e8477843.jpg', 'active',   NOW() - INTERVAL 5 DAY),
 (2, 'Black water bottle',        'Black stainless steel bottle with a carabiner on the lid.',                                      'Other',       'lost',  'Workshop building',         'images/uploads/73798dd2e45631f0a00b97939f7914b1.jpg', 'active',   NOW() - INTERVAL 6 DAY),
 (1, 'Silver ring',               'Thin silver ring found in the mechanics lab. The owner already collected it.',                   'Accessories', 'found', 'Mechanics lab',             'images/uploads/6586cdc7b685b888698c8b91f1abed03.jpg', 'returned', NOW() - INTERVAL 8 DAY),
 (2, 'Gold necklace with letter A','Thin gold necklace with the letter A. Returned to me, thank you!',                             'Accessories', 'lost',  'Faculty garden',            'images/uploads/de9609f54b3564d57828d30f21e93145.jpg', 'returned', NOW() - INTERVAL 9 DAY),
 (1, 'Phone in a black backpack', 'Phone found inside the front pocket of a black backpack.',                                      'Electronics', 'found', 'Bus stop',                  'images/uploads/15e3afd486fe114e9086d6df9f5b1e47.jpg', 'active',   NOW() - INTERVAL 10 DAY),
 (1, 'Large brass key',           'One long brass key found in the corridor of the Dean office.',                                   'Keys',        'found', 'Dean office corridor',     'images/uploads/33397bf60a4dfa63bb516552ee26dbf5.webp','active',   NOW() - INTERVAL 11 DAY),
 (2, 'Pink handbag',              'Small pink handbag with a long strap, lost after the club event.',                               'Accessories', 'lost',  'Student club hall',         'images/uploads/f80b544677d4de1051975822a1df61ec.jpg', 'active',   NOW() - INTERVAL 12 DAY);

INSERT INTO messages (item_id, sender_id, receiver_id, message) VALUES
 (4, 2, 1, 'Hello! I think these earbuds are mine. They have a small scratch on the case. Where can I pick them up?');

INSERT INTO reports (item_id, reporter_id, reason) VALUES
 (6, 2, 'The post says to tell the guard what is inside - please check that this is a real report.');
