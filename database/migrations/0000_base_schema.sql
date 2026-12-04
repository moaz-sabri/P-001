-- Base schema. Always applied (idempotent via IF NOT EXISTS) -- never numbered/tracked as a version.
-- Portable tokens swapped by Migrator::run(): {ID} {TXT} {NOW} {ENGINE} {INT}
CREATE TABLE IF NOT EXISTS settings (k VARCHAR(100) NOT NULL PRIMARY KEY, v {TXT} NULL){ENGINE};

CREATE TABLE IF NOT EXISTS sections (id {ID}, type VARCHAR(40) NOT NULL, title VARCHAR(200) NOT NULL DEFAULT '',
    data {TXT} NULL, position {INT} NOT NULL DEFAULT 0, enabled {INT} NOT NULL DEFAULT 1){ENGINE};

CREATE TABLE IF NOT EXISTS categories (id {ID}, name VARCHAR(150) NOT NULL, position {INT} NOT NULL DEFAULT 0){ENGINE};

CREATE TABLE IF NOT EXISTS items (id {ID}, category_id {INT} NULL, title VARCHAR(200) NOT NULL,
    description {TXT} NULL, price DECIMAL(10,2) NULL, image VARCHAR(255) NULL, link VARCHAR(255) NULL,
    featured {INT} NOT NULL DEFAULT 0, active {INT} NOT NULL DEFAULT 1, position {INT} NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL {NOW}){ENGINE};

CREATE TABLE IF NOT EXISTS inquiries (id {ID}, kind VARCHAR(20) NOT NULL DEFAULT 'message', item_id {INT} NULL,
    name VARCHAR(150) NOT NULL, phone VARCHAR(50) NULL, email VARCHAR(150) NULL, message {TXT} NULL,
    date_wanted VARCHAR(20) NULL, time_wanted VARCHAR(10) NULL, quantity {INT} NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'new', ip_hash VARCHAR(64) NULL,
    created_at TIMESTAMP NULL {NOW}){ENGINE};
