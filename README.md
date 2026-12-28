# SafeUse

Harm-reduction website with an online shop. Visitors can read about substances and safety advice, and buy products such as test kits.

Portfolio: https://mohamed-hadj-kacem.vercel.app/en/

Payments run in Stripe test mode, so no real money is charged.

## What it does

- **Information:** substance pages and advice for before, during and after use.
- **Shop:** product list and details, cart, checkout with Stripe, and order history.
- **Accounts:** sign up, log in and edit the profile.
- **Admin panel:** manage products, photos, substances, advice, users, orders and contact messages.

## Built with

| Part | Technology |
| --- | --- |
| Website | React 19, TypeScript, Vite, Tailwind CSS |
| API | PHP 8.2, without a framework |
| Database | PostgreSQL on Neon |
| Payments | Stripe |
| New photos | Vercel Blob |
| Hosting | Vercel |

## Folders

```
frontend/src/pages            one file per page
frontend/src/components       shared parts and the admin panel
frontend/public/uploads       original product and substance photos
backend/api/public/index.php  receives every /api request and calls a controller
backend/api/app/controller    checks the request and sends the answer
backend/api/app/models        database queries
backend/api/app/core          settings, database connection, sessions and photos
backend/database/schema.sql   creates all the tables
vercel.json                   tells Vercel how to run the website and the API
```

## How an order works

1. The API calculates the total from the saved cart, adds 21% VAT and creates the payment in Stripe.
2. The customer pays with a card. The card details go to Stripe, not to this API.
3. The API asks Stripe if the payment is complete. Only then does it save the order and lower the stock.
4. If a product sells out during the payment, the API refunds the money.

## Run it on your computer

You need Node 20 or newer, PostgreSQL, and PHP 8.2 with the `pdo_pgsql` and `curl` extensions.

Create an empty database and its tables (only the first time):

```bash
createdb safeuse
psql -d safeuse -f backend/database/schema.sql
```

Start the API:

```bash
export DATABASE_URL="postgresql://USER:PASSWORD@localhost:5432/safeuse"
export STRIPE_SECRET_KEY="sk_test_..."
php -S localhost:8000 -t backend/api/public
```

In another terminal, start the website:

```bash
npm install
export API_URL="http://localhost:8000"
export VITE_STRIPE_PUBLISHABLE_KEY="pk_test_..."
npm run dev
```

Open http://localhost:5173. The shop starts empty.

To add products, create an account on the site, make it an administrator with this query, then log out and in again:

```sql
UPDATE usuarios SET "Tipo_Usuario" = 'admin' WHERE "Correo" = 'you@example.com';
```

To try a payment, use the card `4242 4242 4242 4242`, any future date and any CVC.

## Settings

Passwords and secret keys are not in the code. On Vercel, they are in the project's environment variables.

| Variable | What it is for |
| --- | --- |
| `DATABASE_URL` | PostgreSQL connection. With Neon, use the direct one, not the pooled one |
| `STRIPE_SECRET_KEY` | Stripe secret key. The API only accepts test keys |
| `VITE_STRIPE_PUBLISHABLE_KEY` | Stripe public key, from the same Stripe account |
| `BLOB_READ_WRITE_TOKEN` | Vercel Blob, for new photos. Without it, they are saved in `frontend/public/uploads` |
| `API_URL` | Only on your computer: the address of the API |

After changing a variable on Vercel, deploy again so the site uses it.

## Checks

```bash
npm run build
npm run lint    # reports about 50 older problems that are still to fix
```

## Known limits

- If the customer closes the page right after paying, the order is not saved. A Stripe webhook would solve it.
- The password reset pages are only a design. They don't send emails.
