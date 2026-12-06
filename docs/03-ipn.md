# IPN (status_url)

After a payment, Skrill's server posts the payment status to your `status_url`. This is the only safe way to know that a payment went through.

**Always check the signature** before you trust this data. Otherwise anyone can post a fake "processed" payment to your app.

```php
use Illuminate\Http\Request;
use Obydul\LaraSkrill\SkrillIpn;

public function ipn(Request $request)
{
    if (! SkrillIpn::isValid($request->all(), config('services.skrill.secret_word'), config('services.skrill.require_sha2'))) {
        return response('Invalid signature', 400);
    }

    if ($request->input('pay_to_email') !== config('services.skrill.merchant_email')) {
        return response('Invalid merchant', 400);
    }

    $status = SkrillIpn::statusLabel($request->input('status')); // Processed, Pending, Cancelled, Failed or Chargeback

    // Skrill can post more than once for the same payment (first Pending, then Processed).
    // Find your order by $request->input('transaction_id') and update it, don't create a new one.
    // Also check that the amount and currency match your order.

    return response('OK');
}
```

`SkrillIpn::isValid()` rebuilds the `md5sig` from `merchant_id`, `transaction_id`, the MD5 of your secret word, `mb_amount`, `mb_currency` and `status`, then compares it with the one Skrill sent.

## SHA-256 Signature (sha2sig)

Skrill can also sign the IPN with SHA-256. It sends this as `sha2sig`, next to `md5sig`. It is off by default. To turn it on, email Skrill Merchant Services (merchantservices@skrill.com).

`SkrillIpn::isValid()` handles it for you:

- `md5sig` must always be valid.
- If the post has a `sha2sig`, it must be valid too.
- If you pass `true` as the third argument, a post without `sha2sig` is rejected. Do this once Skrill sends it for your account. Otherwise an attacker could leave `sha2sig` out.

```php
SkrillIpn::isValid($request->all(), config('services.skrill.secret_word'), true);
```

In this demo, set `SKRILL_REQUIRE_SHA2=true` in `.env`.

You can build the signature yourself with `SkrillIpn::sha2Signature($payload, $secretWord)`.

## Payment Status

| status | Label | Meaning |
| --- | --- | --- |
| 2 | Processed | The payment is done. |
| 0 | Pending | Skrill is still waiting for the money, for example a bank transfer. |
| -1 | Cancelled | The payment was cancelled. |
| -2 | Failed | The payment failed, for example the card was declined. |
| -3 | Chargeback | The customer got the money back through a chargeback. |

## CSRF

Skrill doesn't send a CSRF token, so exclude the IPN route from CSRF checks. In Laravel 11 and later, do it in `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->validateCsrfTokens(except: ['skrill/ipn']);
})
```

In Laravel 10 and below, add `'skrill/ipn'` to the `$except` array in `app/Http/Middleware/VerifyCsrfToken.php`.

Next: [Refunds](04-refunds.md)
