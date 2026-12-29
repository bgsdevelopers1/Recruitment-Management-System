# Recruitment Management System

A PHP web application for managing job vacancies and candidate applications, backed by **Cloudflare D1** (serverless SQLite over REST API) and ready for **Docker** deployment on **Render**.

## Tech Stack

- **Backend:** PHP 8.2 (Apache)
- **Database:** Cloudflare D1 (`recruitmentmanagementsystem`) via `admin/d1_client.php`
- **Deployment:** Render (`Dockerfile` + `render.yaml`)

## Environment Variables

Copy `.env.example` to `.env` for local runs (do **not** commit `.env`), or set these in **Render Dashboard -> Environment**:

| Variable | Description |
| --- | --- |
| `CF_ACCOUNT_ID` | Your Cloudflare Account ID |
| `CF_D1_DATABASE_ID` | Your Cloudflare D1 Database ID |
| `CF_D1_DATABASE_NAME` | `recruitmentmanagementsystem` |
| `CF_API_TOKEN` | Cloudflare API Token with D1 Edit permissions |

## Database Setup (Cloudflare D1)

The D1 schema and seed data live in [`database/d1_schema.sql`](database/d1_schema.sql).
To initialize or re-seed a D1 database using PHP:

```bash
php database/init_d1.php
```

## Deploy to Render

1. Push this repository to GitHub.
2. On [Render](https://render.com), click **New + -> Blueprint** (or **New Web Service**) and connect this repository.
   - Render detects `render.yaml` and `Dockerfile` automatically.
3. Add the required environment variables (`CF_ACCOUNT_ID`, `CF_D1_DATABASE_ID`, `CF_D1_DATABASE_NAME`, `CF_API_TOKEN`).
4. Deploy and verify:
   - App: `https://<your-service>.onrender.com/`
   - Health check: `https://<your-service>.onrender.com/health.php`
   - D1 connectivity check: `https://<your-service>.onrender.com/health.php?check=db`

## Default Admin Login

- URL: `/admin/login.php`
- Username: `admin`
- Password: `admin123`
