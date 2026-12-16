# Deploying Madar on Render — fully (not static)

> **Why "Static Site" doesn't work:** Madar is a **PHP + MySQL** app
> (sessions, logins, `api/*.php`, PDO database). Render **Static Sites**
> only serve HTML/CSS/JS files — PHP never executes, so the app appears
> "static" (or broken). To run it **fully** on Render you need a
> **Web Service with Docker** (PHP/Apache) + a **MySQL database**.
>
> Render has **no native PHP runtime** and **no MySQL** (only Postgres),
> so the setup is: **Render Docker Web Service** + **external MySQL**
> (Aiven / TiDB) + **Persistent Disk** for `uploads/`.

```
┌──────────────────────────── Render ────────────────────────────┐
│  Web Service (Docker)          Persistent Disk (1 GB)          │
│  php:8.3-apache                mount: /var/www/html/uploads   │
│  Dockerfile + render.yaml      (exam sheets, message files)     │
│  health: /health.php                                          │
└───────────────┬────────────────────────────────────────────────┘
                │  PDO (mysql:host=…;port=…;dbname=…)
                ▼
┌──────────────────────────── Aiven / TiDB ──────────────────────┐
│  MySQL 8  (free tier)  —  DATABASE_URL env var                 │
└─────────────────────────────────────────────────────────────────┘
```

This repo now ships everything Render needs:

| File | Purpose |
|---|---|
| `Dockerfile` | PHP 8.3 + Apache image with all extensions (`pdo_mysql`, `curl`, `gd`, `zip`, …) |
| `docker/entrypoint.sh` | Listens on Render's `$PORT`, prepares `uploads/`, auto-installs on first boot |
| `docker/php.ini` | Production PHP settings + OPcache |
| `render.yaml` | Blueprint: service + disk + env vars (one-click create) |
| `health.php` | Health-check endpoint for Render |
| `config/config.php` | Now reads **env vars** (`DB_HOST`, `DATABASE_URL`, …) with local defaults as fallback |
| `includes/db.php`, `install.php` | Now support `DB_PORT` (managed MySQL uses non-3306 ports) and managed DBs without `CREATE DATABASE` privilege |

---

## Step 0 — Prerequisites

- This repo pushed to GitHub (this branch).
- A Render account (sign in with GitHub).
- ~15 minutes.

## Step 1 — Get a free MySQL database (Aiven)

Render cannot host MySQL, so use a free managed MySQL:

1. Go to [aiven.io](https://aiven.io) → create a free account.
2. **Create Service → Aiven for MySQL** → pick the **free plan** →
   region closest to you (e.g. EU) → Create.
3. Wait until status is **Running**, then open **Connection Information**
   and copy: **Host**, **Port**, **Database name**, **User**, **Password**
   (or the full connection string — that's your `DATABASE_URL`).
4. Note: Aiven free services may need a card / have idle limits — if so,
   use [TiDB Cloud Serverless](https://tidbcloud.com) (free, no card)
   and copy its connection string instead. Either works the same way.

> ⚠️ Do **not** use Render's PostgreSQL — Madar is MySQL-only.

## Step 2 — Create the service on Render (Blueprint, 1 click)

1. Render Dashboard → **New → Blueprint** → select this GitHub repo.
2. Render reads `render.yaml` and shows the `madar` service + disk.
   Click **Apply / Create**.
3. Render will prompt for the `sync: false` env vars — paste your MySQL
   values now (or skip and set them in Step 3). Then **Create**.

> Manual alternative: **New → Web Service → Deploy a Docker image** →
> repo = this repo, `Dockerfile Path` = `./Dockerfile`, then add the same
> env vars and a Persistent Disk (`/var/www/html/uploads`, 1 GB).

## Step 3 — Environment variables

In Render → your service → **Environment**, make sure these are set:

| Variable | Value | Where from |
|---|---|---|
| `APP_ENV` | `production` | — |
| `APP_DOMAIN` | `https://madar.onrender.com` (update to your real URL) | — |
| `DATABASE_URL` | `mysql://user:pass@host:port/dbname` | Aiven/TiDB connection info |
| `AUTO_INSTALL` | `1` (first deploy only) | — |
| `VAPID_PUBLIC_KEY` / `VAPID_PRIVATE_KEY` | fresh keys | `php scripts/generate_vapid_keys.php` (run locally) |
| `VAPID_SUBJECT` | `mailto:info@webmania.ir` | — |

> The old VAPID keys in `config/config.php` are **public in git history** —
> always override them with env vars and rotate them.

## Step 4 — First deploy + install

1. Render builds the Docker image and starts the service (first build
   takes a few minutes). Watch **Logs** — you should see:
   ```
   [madar] Starting on port 10000 …
   [madar] Empty database detected — running installer…
   ```
   The installer runs **automatically only when the `users` table doesn't
   exist**, so later deploys never reset your data or passwords.
2. Open `https://madar.onrender.com/health.php` → should return
   `{"status":"ok",…,"db":"ok"}`.
3. Log in at `/auth/login.php`:
   ```
   username: sajjad_sayyadi
   password: 82437683Ss@
   ```
4. **Immediately change the password** (Advisor panel → Profile).
5. Set `AUTO_INSTALL=0` in Render env vars (optional now, but do it).

> If auto-install didn't run (e.g. DB wasn't ready), just open
> `https://madar.onrender.com/install.php` in the browser and click
> **شروع نصب / به‌روزرسانی** — same installer, idempotent.

## Step 5 — Remove `install.php` (security)

`install.php` resets the main advisor password to the default on every run.
After install, remove it from the image:

1. Add `install.php` to `.dockerignore`, commit, push → Render redeploys
   without it. (Or keep it if you accept the risk — but don't.)

## Step 6 — Custom domain (optional, e.g. `madaar-edu.ir`)

1. Render → service → **Settings → Custom Domains → Add** → `madaar-edu.ir`
   (and/or `www.madaar-edu.ir`).
2. At your DNS provider, add the CNAME/ALIAS Render shows you.
3. SSL is automatic (Let's Encrypt). Then set `APP_DOMAIN` to
   `https://madaar-edu.ir` and redeploy.

## How updates work on Render

- **Push to GitHub → Render auto-deploys.** That's it.
- `local-update.php` is **excluded from the Docker image** on purpose
  (it overwrites files from a stale branch and the filesystem is
  ephemeral). Don't use it on Render.

## Costs & limits

| Item | Free | Paid |
|---|---|---|
| Render Web Service | Free plan **sleeps** after 15 min idle (slow cold start ~50s) | **Starter $7/mo** — always on (recommended) |
| Persistent Disk (`uploads/`) | ❌ not available on free | ✅ included with paid (1 GB min) |
| MySQL (Aiven/TiDB) | ✅ free tier | — |

> Keep **instances = 1**: PHP file sessions live on the container disk,
> so multiple instances would lose logins. One instance is plenty for Madar.

## Troubleshooting

| Symptom | Cause → Fix |
|---|---|
| `DB Error` / `خطا در اتصال به پایگاه داده` | Wrong `DATABASE_URL`/`DB_HOST` → re-copy from Aiven/TiDB; check `DB_PORT` (managed MySQL is often **not** 3306) |
| `419` on login/register | Cookie not saved → must be `https` (Render is https by default) and `APP_ENV=production`; check `/health.php` |
| White page | Set `APP_ENV=development` temporarily to see the error, check Render **Logs** |
| Uploads disappear after redeploy | No Persistent Disk → add disk at `/var/www/html/uploads` (paid plan) |
| `health.php` shows `"db":"down"` | DB unreachable → check env vars + Aiven service is Running (free tiers pause) |
| Slow first load | Free plan cold start → wait ~1 min, or upgrade to Starter |
| `install.php` resets admin password | Expected — it always syncs the default password. Change password after, set `AUTO_INSTALL=0`, remove `install.php` |

## Alternatives (already documented in `DEPLOY.md`)

- **InfinityFree** — free PHP/MySQL hosting with a shareable domain (no Docker).
- **Your own host** (`madaar-edu.ir`) — fastest, final production target.
