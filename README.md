# Limit-Order Exchange Mini Engine (Laravel + Vue + Pusher)

Technical assessment implementation of a mini limit-order exchange engine with:
- Concurrency-safe balance & asset locking
- Full-match-only matching engine (no partial fills)
- 1.5% commission model (consistent)
- Real-time updates via Pusher private channels

---

## Tech Stack
- **Backend:** Laravel API + Sanctum (Bearer token)
- **Frontend:** Vue 3 (Composition API) + TailwindCSS
- **Database:** PostgreSQL (works with MySQL as well)
- **Real-time:** Pusher + Laravel Broadcasting

---

## Project Structure (recommended)
If you keep both apps in one repository:

```
.
├─ backend/        # Laravel API
└─ frontend/       # Vue 3 + Tailwind
```

If your folders are still named:

- `exchange-backend/`
- `exchange-frontend/`

Just replace `backend/` → `exchange-backend/` and `frontend/` → `exchange-frontend/` in the commands below.

---

## Core Rules (Assessment Requirements)

### Buy Order
- Check: `users.balance >= amount * price`
- Deduct `amount * price` from `users.balance`
- Create order as **OPEN** and store locked USD (e.g., `orders.locked_usd`)

### Sell Order
- Check: `assets.amount >= amount`
- Move `amount` from `assets.amount` → `assets.locked_amount`
- Create order as **OPEN**

### Matching Rules (Full Match Only)
- New **BUY** matches first **SELL** where `sell.price <= buy.price`
- New **SELL** matches first **BUY** where `buy.price >= sell.price`
- **No partial fills**: `amount` must match exactly

### Commission
- Commission rate: **1.5%**
- Example: `0.01 BTC @ 95,000 USD = 950 USD` → Fee = `950 * 0.015 = 14.25 USD`
- This project uses a consistent model:
    - **Seller pays fee in asset**, buyer receives `amount - (amount * 0.015)`
    - `fee_asset = amount * 0.015`
    - `fee_usd` is stored in `trades` for audit

### Real-time (Mandatory)
- On every successful match, broadcast `OrderMatched` via Pusher
- Deliver to both parties using private channels: `private-user.{id}`
- Frontend updates wallet, orders and orderbook instantly (no refresh)

---

# Backend Setup (Laravel)

## 1) Install Dependencies
```bash
cd backend
composer install
```

## 2) Environment File
```bash
cp .env.example .env
```

## 3) Configuration (Backend .env)

Open `backend/.env` and set the following values:

### App
```env
APP_NAME="Limit Order Exchange"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
LOG_CHANNEL=stack
```

### Database (PostgreSQL example)
```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=exchange
DB_USERNAME=postgres
DB_PASSWORD=secret
```

> If you use MySQL, change `DB_CONNECTION=mysql` and update credentials.

### Broadcasting (Pusher)
Laravel 12 uses **BROADCAST_CONNECTION** (not BROADCAST_DRIVER).
```env
BROADCAST_CONNECTION=pusher

PUSHER_APP_ID=xxxx
PUSHER_APP_KEY=xxxx
PUSHER_APP_SECRET=xxxx
PUSHER_APP_CLUSTER=mt1
```

### Frontend URL (CORS)
```env
FRONTEND_URL=http://localhost:5173
```

### Queue
For local development (instant broadcasting), use sync:
```env
QUEUE_CONNECTION=sync
```

---

## 4) Generate App Key
```bash
php artisan key:generate
```

## 5) Run Migrations + Seed Demo Users
```bash
php artisan migrate
php artisan db:seed
```

Seeded users:
- `alice@test.com` / `password`
- `bob@test.com` / `password`

## 6) Run Backend Server
```bash
php artisan serve
```

Backend runs at:
- `http://127.0.0.1:8000`

---

## 7) Verify Broadcasting Auth Route
This route must exist (not 404):
- `POST /broadcasting/auth`

Check:
```bash
php artisan route:list | grep broadcasting
```

Expected:
- `POST broadcasting/auth`

---

# Frontend Setup (Vue 3 + Tailwind)

## 1) Install Dependencies
```bash
cd ../frontend
npm install
```

## 2) Environment File
Create `frontend/.env`:

```env
VITE_API_BASE=http://127.0.0.1:8000
VITE_PUSHER_KEY=xxxx
VITE_PUSHER_CLUSTER=mt1
```

> `VITE_PUSHER_KEY` and `VITE_PUSHER_CLUSTER` must match backend Pusher config.

## 3) Run Frontend
```bash
npm run dev
```

Frontend runs at:
- `http://localhost:5173`

---

# Demo / How To Test (2 Users)

Open two browser sessions (or normal + incognito):

### 1) Login as Alice
- Email: `alice@test.com`
- Password: `password`

Place:
- **SELL BTC**
- Price: `95000`
- Amount: `0.01`

Expected:
- Alice BTC available decreases by 0.01
- Alice BTC locked increases by 0.01
- Order status is OPEN

### 2) Login as Bob (second browser)
- Email: `bob@test.com`
- Password: `password`

Place:
- **BUY BTC**
- Price: `95000`
- Amount: `0.01`

Expected after match:
- Orders become **FILLED** (both sides)
- Bob USD decreases by `950`
- Bob receives BTC: `0.01 - 0.00015 = 0.00985`
- Alice USD increases by `950`
- Alice locked BTC decreases back to `0`
- Both UIs update instantly without refresh (Pusher event)

---

# API Endpoints

## Auth
- `POST /api/login`
- `POST /api/logout`

## Required
- `GET /api/profile`  
  Returns authenticated user USD balance + assets

- `GET /api/orders?symbol=BTC`  
  Returns open orders for orderbook (buy & sell)

- `POST /api/orders`  
  Creates a limit order

- `POST /api/orders/{id}/cancel`  
  Cancels an open order and releases locked funds/assets

## Extra (for UI)
- `GET /api/my-orders`  
  Returns all user orders (open/filled/cancelled)

---

# Security & Integrity Notes
- All balance/asset/order updates are executed inside `DB::transaction()`
- Uses row locks (`lockForUpdate()`) on:
    - user rows
    - asset rows
    - relevant order rows
- Private channel auth is protected by `auth:sanctum`
- Input validation enforced on order creation and cancellation

---

# Troubleshooting

### `POST /broadcasting/auth` returns 404
Broadcast routes not registered. Ensure `BroadcastServiceProvider` is enabled and routes are loaded.

### Frontend not updating in real-time
- Make sure Pusher credentials are correct
- Ensure backend `.env` has `QUEUE_CONNECTION=sync` (or run `php artisan queue:work`)
- Check browser console for Pusher auth errors (401/403)

### Invalid credentials / token issues
- Clear token in browser localStorage
- Login again
- Confirm `Authorization: Bearer <token>` header is sent

---
