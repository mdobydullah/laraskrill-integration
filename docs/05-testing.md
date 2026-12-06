# Testing with Skrill

Skrill has no separate sandbox. Checkout always runs on the live payment page. You test with a test merchant account and test cards.

`Warning:` Only use the test cards with a test merchant account below. If you use your own merchant account, a real card or a real Skrill wallet, the payment is real.

## Test Merchant Accounts

Set `pay_to_email` to one of these. All of them use the same MQI/API password and secret word: **mqi: skrill123, secretword: skrill**

| Merchant account | Type |
| --- | --- |
| demoqco@sun-fish.com | Fixed Payment Options (Fixed Split Gateway) |
| demoqcoflexible@sun-fish.com | Flexible Payment Options (Flexible Split Gateway) |
| demoqcofixedhh@sun-fish.com | Fixed Payment Options with reduced header |

The test merchants don't have API access, so refunds answer `CANNOT_LOGIN`. To test refunds for real, ask Skrill (merchantservices@skrill.com) for a test merchant with API/MQI access.

## Test Cards

Use any expiry date in the future and any CVV.

| Brand | Card number |
| --- | --- |
| Visa | 4483951234567890 (online docs) or 4000001234567890 (PDF guide v10.5) |
| Mastercard | 5438311234567890 |

Skrill doesn't offer card payments in every country. It decides by your location. Changing the country on the checkout page may not help. If you see "Currently we are not able to support card payments", try from a supported country (for example with a VPN).

## Local Development

Skrill rejects `localhost` and `127.0.0.1` in `return_url`, `cancel_url` and `status_url`. Skrill's server also needs to reach your `status_url` to post the IPN. So use a tunnel while developing:

```bash
php artisan serve
ngrok http 8000                                   # or
cloudflared tunnel --url http://127.0.0.1:8000
```

Then:

1. Set `APP_URL` in `.env` to the tunnel URL and run `php artisan config:clear`.
2. Open your app through the tunnel URL, not localhost. `route()` uses the host of the current request.
3. A tunnel sends requests to your app over plain HTTP. Trust it as a proxy, otherwise `route()` builds `http` URLs. For local testing, add this to `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->trustProxies(at: '*'); // local only, list your real proxy IPs in production
})
```

## Send a Test IPN

You can test your IPN route without a real payment. Sign the payload the same way Skrill does:

```bash
SIG=$(php -r 'echo strtoupper(md5("123456"."INV_TEST1".strtoupper(md5("skrill"))."10.50"."USD"."2"));')

curl -X POST https://your-tunnel-url/skrill/ipn \
  -d merchant_id=123456 -d transaction_id=INV_TEST1 -d mb_transaction_id=999 \
  -d mb_amount=10.50 -d mb_currency=USD -d amount=10.50 -d currency=USD \
  -d status=2 -d md5sig=$SIG -d pay_to_email=demoqco@sun-fish.com
```

The answer should be `OK`. Change `mb_amount` without changing the signature and the answer should be `Invalid signature`.
