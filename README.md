# LaraSkrill Integration

[![Tests](https://github.com/mdobydullah/laraskrill-integration/actions/workflows/tests.yml/badge.svg)](https://github.com/mdobydullah/laraskrill-integration/actions/workflows/tests.yml)

A small Laravel 13 app that shows how to use [LaraSkrill](https://github.com/mdobydullah/laraskrill) to take payments and make refunds with Skrill.

## About LaraSkrill

LaraSkrill lets you take payments and make refunds with [Skrill](https://www.skrill.com) in your Laravel app.

Your customer pays on Skrill's secure Quick Checkout page, so card details never touch your server. LaraSkrill creates the payment session, sends the customer to Skrill and helps you check the payment status that Skrill posts back to you.

- **Payments:** create a Skrill session and redirect the customer to checkout.
- **Refunds:** full and partial refunds through the Skrill API.
- **IPN check:** verify Skrill's `md5sig` and `sha2sig` signatures so fake "paid" posts are rejected.
- **Lightweight:** uses Laravel's HTTP client. No config file and no service provider to register.
- **Tested:** runs on Laravel 11, 12 and 13 with PHP 8.2 to 8.5 in CI.

## What This Demo Shows

- create a Skrill payment session and redirect the customer to Skrill
- receive the IPN (status_url), check its signature and save the payment
- refund a payment through the Skrill API
- test all of it with Pest and `Http::fake()`

**Documentation:** the full LaraSkrill docs live in this repo, in [docs](docs/README.md).

## Run the Demo

You need PHP 8.4 or higher and Composer.

```bash
git clone https://github.com/mdobydullah/laraskrill-integration.git
cd laraskrill-integration
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
```

`.env.example` already has Skrill's test merchant details.

Skrill rejects `localhost` URLs and has to reach your IPN route, so open the app through a tunnel:

```bash
ngrok http 8000                                   # or
cloudflared tunnel --url http://127.0.0.1:8000
```

Set `APP_URL` in `.env` to the tunnel URL, run `php artisan config:clear` and open the tunnel URL in your browser. See [Testing with Skrill](docs/05-testing.md) for test cards and tips.

## Where to Look

| File | What it does |
| --- | --- |
| [app/Http/Controllers/SkrillPaymentController.php](app/Http/Controllers/SkrillPaymentController.php) | Payment, IPN and refund |
| [routes/web.php](routes/web.php) | Routes |
| [bootstrap/app.php](bootstrap/app.php) | CSRF exception for the IPN route and trusted proxies for tunnels |
| [config/services.php](config/services.php) | Skrill config (`skrill` key) |
| [app/Models/SkrillPayment.php](app/Models/SkrillPayment.php) | Saved payments |
| [tests/Feature/SkrillPaymentTest.php](tests/Feature/SkrillPaymentTest.php) | Tests for payment, IPN and refund |

## Tests

```bash
php artisan test
```

The tests fake all calls to Skrill, so they run offline.

## License

The MIT License (MIT). See [LICENSE](LICENSE).
