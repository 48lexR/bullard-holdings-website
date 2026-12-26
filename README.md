# Bullard Holdings Website

This is a repository for the source code of [bullard holdings](https://www.bullardholdings.com).

For design, please see [design.md](./DESIGN.md).

## Running locally

```
docker compose up -d --build
./dev/seed.sh    # optional: test properties and an admin/admin login
```

Then open https://localhost. With no `.env`, Caddy issues a certificate for
`localhost` from its own local authority, so your browser warns about it once.
To make the warning go away, trust Caddy's root certificate:

```
docker compose cp proxy:/data/caddy/pki/authorities/local/root.crt ./caddy-local-root.crt
```

and import that file into your browser or operating system as a trusted
authority.

## Deploying with your own domain

1. Point the domain's DNS (an A and/or AAAA record) at the server. Add a record
   for `www` too if you want that address to work.
2. Make sure ports 80 and 443 on the server are reachable from the internet.
   Let's Encrypt checks port 80 before it issues a certificate.
3. Copy `.env.example` to `.env` and set at least:

   ```
   SITE_DOMAIN=bullardholdings.com, www.bullardholdings.com
   ACME_EMAIL=you@example.com
   ```

4. Start it: `docker compose up -d --build`. Caddy requests the certificates on
   first start and renews them automatically. Watch it happen with
   `docker compose logs -f proxy`.

Testing a new server? Set `ACME_CA` to Let's Encrypt's staging address (see
`.env.example`) until everything works, so failed attempts don't count against
Let's Encrypt's rate limits. Then empty it and restart.

Keep the `caddy_data` volume: it holds the certificates. Deleting it makes
Caddy request new ones.

## Running behind another proxy

If another proxy already hosts the domain and handles HTTPS, and just forwards
requests to this server, turn off this site's own certificates and port 443.
In `.env`:

```
COMPOSE_FILE=docker-compose.yaml:docker-compose.behind-proxy.yaml
TRUSTED_PROXIES=203.0.113.7     # the outer proxy's address
HTTP_PORT=8080                  # only if port 80 is taken on this machine
```

`docker-compose.behind-proxy.yaml` publishes only the plain-HTTP port (never
443) and serves plain HTTP for any hostname with no certificates. To answer
only for one hostname, also set `SITE_DOMAIN=http://bullardholdings.com`.

Point the outer proxy at `http://<this server>:80` (or the `HTTP_PORT` you
chose). Logins keep working: the browser still uses HTTPS with the outer proxy,
which is all the HTTPS-only login cookie needs. `TRUSTED_PROXIES` lets the
outer proxy pass along each visitor's real address and the fact that they used
HTTPS; without it the site still works, but its logs show the proxy's address.
Only use this mode with HTTPS in front.

If the outer proxy runs in Docker on the same server, you can put this site's
proxy on the outer proxy's network instead of going through a host port:

```
PUBLIC_NETWORK=proxy-net        # the existing network's name
PUBLIC_NETWORK_EXISTS=true
```

The outer proxy can then reach the site at
`http://bullard-holdings-website-proxy-1:80` (the container's name; it changes
if you rename the project folder or set `COMPOSE_PROJECT_NAME`).

## Admin users

Any user can log in at `/login.php` and manage every property. To add a user,
or reset a user's password, while the site is running:

```
./scripts/create-user.sh            # asks for a username and password
./scripts/create-user.sh alice      # asks for the password only
```

## Database

The site uses SQLite. The database lives in the `db_data` volume at
`/var/www/data/site.db` inside the web container. The first time the container
starts with that volume empty, it creates the database from `init/*.sql`
(in name order). Later starts leave it alone.

Back it up while the site is running with SQLite's own backup (a plain file
copy can miss changes still being written):

```
docker compose exec --user www-data http php -r '(new PDO("sqlite:/var/www/data/site.db"))->exec("VACUUM INTO \"/var/www/data/backup.db\"");'
docker compose cp http:/var/www/data/backup.db ./backup.db
```
