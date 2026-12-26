# Design

The purpose of this document is to serve as a description and discussion of the specifications for this project.

## Part 1: Project Description

**Purpose:** The purpose of this project is to provide a reliable, full-stack website that hosts all of the properties of Bullard Holdings, LLC for potential renters to see. 

**Requirements:** It should have a UI that is easy to use and fast. It should support dynamically adding, removing, and updating properties. The properties should be searchable as well. Each property should have its own page with photos and a copy of its lease.

## Part 2: Functional Specification

When a user visits the website, they should see a natural UI with links to navigation, including "About," "Contact," "Properties," and "Login." The navigation bar appears on every page and adapts to small phone screens.

The "About" menu should provide a detailed description of Bullard Holdings, LLC.

The "Contact" menu lists how to reach the business by phone, email, and fax.

The "Properties" menu should provide a list of properties and a search bar. Each listing shows the property's cover photo, its name, and a short summary. The search matches a property's name, summary, or full description.

Each property has its own page with a photo gallery (one large photo; clicking a thumbnail shows it large), the full description, and a link to the lease as a PDF.

"Login" should be reserved only for administrators. When an administrator logs in, it should redirect to an administrator page. The administrator page lists every property with its photo count and lease status, and lets the administrator:

- add a property with a name, summary, full description, a lease PDF (required), and up to 10 photos;
- edit a property's text, add or delete photos (never more than 10), choose the cover photo, and replace the lease;
- delete a property, which also deletes its photos and lease.

Every administrator account can manage every property; there are no separate roles. The site is expected to have a single administrator. Accounts are created from the server with `scripts/create-user.sh`, not from the website.

## Part 3: Technical Specification

The most obvious choice for this project is the LAMP stack: Linux, Apache, MySQL, and PHP. Most of this data is static and the overhead of a restful API could slow down the site's frontend. Pages are rendered on the server by PHP, with a small amount of JavaScript only where it helps (the photo gallery and the photo-count check on upload forms).

Instead of MySQL, the site uses SQLite. The site will only ever hold a handful of properties and one administrator, and almost every request only reads. SQLite keeps the database in a single file next to the application, so there is no separate database server to run, secure, or update, and nothing to connect to over the network. Its one-writer-at-a-time limit doesn't matter when only one administrator makes changes. The database runs in WAL mode so visitors can keep reading while the administrator saves.

The stack is packaged with Docker Compose as two containers:

- **proxy** runs Caddy. It is the only container reachable from the internet. It serves the site over HTTPS, gets and renews certificates from Let's Encrypt automatically, and redirects plain HTTP to HTTPS. The domain and the Let's Encrypt contact email are set in `.env` (see `.env.example`); with no `.env`, the site runs at `https://localhost` with a locally issued certificate. When another proxy already handles the domain and HTTPS, Caddy can instead serve plain HTTP to it (`SITE_DOMAIN=:80`) and trust its forwarded headers (`TRUSTED_PROXIES`).
- **http** runs Apache and PHP 8.3. It has no published ports and no internet access; only the proxy can reach it.

Data lives in Docker volumes so it survives rebuilding the containers:

- `db_data` holds the SQLite database. The first time the http container starts with this volume empty, it creates the database from `init/*.sql`.
- `static_data` holds uploaded photos and lease PDFs, which Apache serves under `/assets/`. Uploads are checked by their contents (JPEG, PNG, or WebP for photos, PDF for leases), stored under random names, and never run as code.
- `caddy_data` holds the HTTPS certificates.

Administrator passwords are stored as bcrypt hashes. Logins use a session cookie that is only sent over HTTPS, and every form that changes data carries a CSRF token.
