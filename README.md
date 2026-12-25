# SafeUse

Online shop and harm-reduction information site. React + TypeScript (Vite) in `frontend/`, PHP API in `backend/api/`, PostgreSQL database.

## Hosting

One Vercel project with two services, defined in `vercel.json`:

- `frontend`: the static site built by Vite.
- `backend`: the PHP API, in a Docker container (`backend/Dockerfile`). It answers everything under `/api`.

The database is on Neon. `backend/database/schema.sql` creates all the tables.

| Environment variable | What it is for |
| --- | --- |
| `DATABASE_URL` | Neon connection string. Use the direct one, not the pooled one |
| `STRIPE_SECRET_KEY` | Stripe secret key (test mode) |
| `VITE_STRIPE_PUBLISHABLE_KEY` | Stripe publishable key, from the same Stripe account |
| `BLOB_READ_WRITE_TOKEN` | Vercel Blob, where new photos are saved |

## Run it on your computer

You need Node, and PHP 8.2 with the `pdo_pgsql` and `curl` extensions.

```bash
psql "$DATABASE_URL" -f backend/database/schema.sql   # only the first time
DATABASE_URL=... STRIPE_SECRET_KEY=... php -S localhost:8000 -t backend/api/public
npm install
API_URL=http://localhost:8000 VITE_STRIPE_PUBLISHABLE_KEY=... npm run dev
```

Without `BLOB_READ_WRITE_TOKEN`, new photos are saved in `frontend/public/uploads`.

To make a user an administrator:

```sql
UPDATE usuarios SET "Tipo_Usuario" = 'admin' WHERE "Correo" = 'you@example.com';
```
