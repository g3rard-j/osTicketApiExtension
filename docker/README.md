# osTicket development installation

The development environment runs PHP 8.4 with Apache and MySQL 8.0. Docker
and the Docker Compose plugin are required. Run the commands below from the
repository root.

Initialize the API extension submodule before building the application:

```sh
git submodule update --init --recursive
```

This requires access to the private
[plugin repository](https://github.com/g3rard-j/osticket-api-extension).

For automatic installation on port 8081, run

```sh
AUTO_INSTALL=1 OSTICKET_PORT=8081 docker compose up --build --wait
```

Open the [customer portal](http://localhost:8081/) or the
[staff panel](http://localhost:8081/scp/).

To save these settings for subsequent Compose commands, create a `.env` file
in the repository root containing

```dotenv
AUTO_INSTALL=1
OSTICKET_PORT=8081
```

Then start the environment with `docker compose up --build --wait`.
Inline variable assignments apply only to the command they precede.

The automatic installer creates the following development accounts on a fresh
instance. All three use the password **`OsTicketDemo123!`**.

| Role | Login | Email | Login page |
| --- | --- | --- | --- |
| Administrator | `demo-admin` | `demo-admin@example.test` | `/scp/` |
| Support agent | `demo-agent` | `demo-agent@example.test` | `/scp/` |
| Customer | `demo-customer@example.test` | `demo-customer@example.test` | `/login.php` |

The installer uses `support@example.test` as the helpdesk email address,
English as the language, UTC as the timezone, and `ost_` as the table prefix.

| Setting | Value or behavior |
| --- | --- |
| `AUTO_INSTALL` | `1` or `true` enables automatic installation. Unset, empty, `0`, or `false` enables browser installation on a fresh instance. Other values stop startup with an error. |
| `OSTICKET_PORT` | Host port, defaulting to `8080`. Apache listens on port `80` inside the container. |
| `OSTICKET_URL` | Compose supplies `http://localhost:<OSTICKET_PORT>` to the installation script. |
| `OSTICKET_DB_HOST` | Compose supplies `db:3306`. |
| `MYSQL_DATABASE` | `osticket` |
| `MYSQL_USER` | `osticket` |
| `MYSQL_PASSWORD` | `osticket-dev` |
| MySQL root password | `osticket-dev-root` |

The database credentials are defined in `compose.yaml`. The application port
is bound to `127.0.0.1`, and MySQL is reachable inside the Compose network.

At startup, `entrypoint.sh` creates a configuration file from osTicket's sample
if needed. With automatic installation enabled, it invokes `install.php install`,
which calls osTicket's existing installer. A separate `install.php seed` process
loads the installed application and creates the demo agent and customer through
its model APIs. These scripts run inside the app container through its entrypoint.

A marker in the configuration volume tracks pending demo account creation.
Successful seeding removes the marker. Subsequent starts preserve the installed
system and existing account passwords. An interrupted seeding step can retry on
the next automatic startup. Once installed, the configuration becomes read-only
to Apache.

For browser installation on a fresh instance, run

```sh
AUTO_INSTALL=0 OSTICKET_PORT=8081 docker compose up --build --wait
```

Visit [the installer](http://localhost:8081/setup/), use the database credentials
above, and enter `http://localhost:8081/` as the helpdesk URL. Choose your own
administrator credentials. The wizard creates that administrator. Demo accounts
are created by the automatic installation flow. After completing the wizard,
run `docker compose restart app` to apply the configuration file permissions.

Compose normally recreates containers when ports, environment variables, or
service settings change. Run `docker compose up -d --wait` after changing `.env`
or `compose.yaml`. To explicitly recreate the app on port 8081, run

```sh
AUTO_INSTALL=1 OSTICKET_PORT=8081 docker compose up -d --force-recreate --wait app
```

After editing application source, the Dockerfile, or installation scripts, run
`docker compose up -d --build --wait` to rebuild the image and apply the changes.
For a simple process restart, use `docker compose restart app`.

osTicket stores its helpdesk URL in the database during installation. If you
change the published port afterward, update **Admin Panel → Settings → System →
Helpdesk URL** to match the new address.

Named volumes preserve the database and installation configuration across
restarts and container replacement. `docker compose down` stops and removes the
containers while retaining those volumes. To delete all instance data, including
tickets, users, and configuration, and return to a fresh installation, run
`docker compose down --volumes` before starting again.

For startup failures, inspect `docker compose logs app db`. To check the resolved
port before starting, run `OSTICKET_PORT=8081 docker compose config`. To check
the running containers and published ports, run `docker compose ps`.
