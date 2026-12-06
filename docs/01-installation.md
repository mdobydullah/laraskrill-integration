# Installation and Configuration

## Requirements

| LaraSkrill | Laravel | PHP |
| --- | --- | --- |
| 1.3.x | 7.x to 13.x (tested on 11, 12 and 13) | 7.2.5 or higher (whatever your Laravel version needs) |

## Installation

```bash
composer require obydul/laraskrill
```

No service provider or config publishing is needed.

## Configuration

Add your Skrill details to `.env`:

```env
SKRILL_MERCHANT_EMAIL=demoqco@sun-fish.com
SKRILL_SECRET_WORD=skrill
SKRILL_REQUIRE_SHA2=false
SKRILL_API_PASSWORD=skrill123
SKRILL_LOGO_URL=
```

These are Skrill's test merchant details. Use your own in production.

Then add a `skrill` key to `config/services.php`:

```php
'skrill' => [
    'merchant_email' => env('SKRILL_MERCHANT_EMAIL'),
    'secret_word' => env('SKRILL_SECRET_WORD'),
    'require_sha2' => (bool) env('SKRILL_REQUIRE_SHA2', false),
    'api_password' => env('SKRILL_API_PASSWORD'),
    'logo_url' => env('SKRILL_LOGO_URL'),
],
```

| Key | What it is |
| --- | --- |
| merchant_email | Email of your Skrill merchant account. Send it as `pay_to_email` for payments and as `email` for refunds. |
| secret_word | Used to check that IPN posts really come from Skrill. Set it in your Skrill account under Settings > Developer Settings. |
| require_sha2 | Set it to `true` once Skrill sends the extra SHA-256 signature (`sha2sig`) for your account. See [IPN](03-ipn.md#sha-256-signature-sha2sig). |
| api_password | Your API/MQI password. You only need it for refunds. Set it under Settings > Developer Settings > Change MQI/API password. |
| logo_url | Logo shown at the top right of the Skrill page. It must use HTTPS or Skrill won't show it. Max length is 240. |

## Routes

The examples in these docs use these routes:

```php
use App\Http\Controllers\SkrillPaymentController;

Route::post('/skrill/pay', [SkrillPaymentController::class, 'pay'])->name('skrill.pay');
Route::get('/skrill/completed', [SkrillPaymentController::class, 'completed'])->name('skrill.completed');
Route::get('/skrill/cancelled', [SkrillPaymentController::class, 'cancelled'])->name('skrill.cancelled');
Route::post('/skrill/ipn', [SkrillPaymentController::class, 'ipn'])->name('skrill.ipn');
Route::post('/skrill/payments/{payment}/refund', [SkrillPaymentController::class, 'refund'])
    ->middleware('auth') // only your admins should be able to refund
    ->name('skrill.refund');
```

Next: [Make a payment](02-payments.md)
