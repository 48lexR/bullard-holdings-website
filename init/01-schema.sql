-- SQLite schema. site-entrypoint.sh runs every .sql file in this folder, in
-- name order, the first time the web container starts without a database.
--
-- COLLATE NOCASE keeps names and usernames case-insensitive (so "Admin" and
-- "admin" are the same login, and names sort A-Z regardless of case), the way
-- MariaDB behaved before.

CREATE TABLE IF NOT EXISTS pages (
       id      INTEGER PRIMARY KEY,
       name    TEXT NOT NULL COLLATE NOCASE,
       content TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS properties (
       id             INTEGER PRIMARY KEY,
       name           TEXT NOT NULL COLLATE NOCASE,
       summary        TEXT NOT NULL,   -- short blurb for the properties overview
       description    TEXT NOT NULL,   -- full description for the property's own page
       lease_filename TEXT NULL        -- path under the assets volume, e.g. leases/<id>.pdf
);

CREATE TABLE IF NOT EXISTS property_images (
       id          INTEGER PRIMARY KEY,
       property_id INTEGER NOT NULL REFERENCES properties(id) ON DELETE CASCADE,
       filename    TEXT NOT NULL,              -- path under the assets volume, e.g. images/<id>.jpg
       sort_order  INTEGER NOT NULL DEFAULT 0  -- lowest first; the first image is the cover photo
);

CREATE INDEX IF NOT EXISTS property_images_by_property ON property_images (property_id, sort_order);

CREATE TABLE IF NOT EXISTS users (
       id            INTEGER PRIMARY KEY,
       username      TEXT NOT NULL UNIQUE COLLATE NOCASE,
       password_hash TEXT NOT NULL
);

INSERT INTO pages (name, content) VALUES ('login', '/login.php');
INSERT INTO pages (name, content) VALUES ('properties', '/properties.php');
INSERT INTO pages (name, content) VALUES ('about', '/about.php');
INSERT INTO pages (name, content) VALUES ('contact', '/contact.php');
