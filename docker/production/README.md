# Production image of an instance

One image serves the website, the API and the uploaded files of an instance, on port 8080, as an unprivileged user.
It holds no secret: configuration comes from environment variables and mounted files.

## Build

From the instance repository, with `mobicoop-platform` cloned in it:

```sh
docker build -t <instance>:<version> -f mobicoop-platform/docker/production/Dockerfile .
```

## Run

| Command | Role |
| --- | --- |
| `web` (default) | Serves the three hosts |
| `migrate` | Updates the database, then exits. Run it before each new version, and once after importing an existing database |
| `console <command>` | Runs a command of the API, for the scheduled tasks |

The health check is `GET /healthz` on the website host.

| Variable | Content |
| --- | --- |
| `SITE_HOST`, `API_HOST`, `DATA_HOST` | Host names of the website, the API and the uploaded files |
| `MOBILE_HOST` | Optional: host name of the mobile website, where phones are sent from the home page |
| `API_URI`, `DATA_URI` | Addresses of the API (`https://<API_HOST>/`) and of the uploads (`https://<DATA_HOST>/`) |
| `API_INTERNAL_URI` | Optional: address the website uses to reach the API, such as `http://api.internal:8080/` with `api.internal` resolved to `127.0.0.1`. `API_URI` by default |
| `DATABASE_URL`, `APP_SECRET`, `API_USERNAME`, `API_PASSWORD`, `MAILER_URL`… | See `api/.env` and `client/.env` |

| Mounted path | Content |
| --- | --- |
| `/app/mobicoop-platform/api/config/jwt` | `private.pem` and `public.pem`, readable by the user `www-data` |
| `/app/mobicoop-platform/api/public/upload` | Uploaded public files, kept |
| `/app/mobicoop-platform/api/var/documents` | Private documents, kept |

The scheduled tasks to declare are those of the crontab of the instance, each run with `console`.

The system can be read-only: only `/tmp`, `/app/var`, `/app/mobicoop-platform/api/var`, `/app/mobicoop-platform/api/export`
and the uploads are written.

## Logs

The website, the API and the web server write to the output of the container, in JSON for the first two. Nothing
is kept in the container. Some lines hold the e-mail address of a user: restrict who reads them and how long they
are kept.

## What it refuses

- Only `public/index.php` of the website and of the API runs: any other PHP file is refused, wherever it comes from.
- Uploaded files are served as plain files, never run nor displayed as pages; working folders are not served.
- `X-Forwarded-For` is trusted only from private addresses, those of the reverse proxy.
