# Refunds

A refund has two steps. `prepareRefund()` gives you a session ID and `doRefund()` uses it to make the refund. You need your API/MQI password for this. Skrill must also enable API access on your merchant account. Without it you get `CANNOT_LOGIN`.

```php
use App\Models\SkrillPayment;
use Obydul\LaraSkrill\SkrillClient;
use Obydul\LaraSkrill\SkrillRequest;

public function refund(SkrillPayment $payment)
{
    // step 1: prepare
    $prepare = new SkrillRequest();
    $prepare->email = config('services.skrill.merchant_email');
    $prepare->password = md5(config('services.skrill.api_password')); // Skrill wants the MD5 of the password
    $prepare->transaction_id = $payment->transaction_id;
    $prepare->amount = '5.56'; // leave out for a full refund
    $prepare->refund_note = 'Product no longer in stock';

    // success: <response><sid>...</sid></response>
    $prepareXml = simplexml_load_string((new SkrillClient($prepare))->prepareRefund());
    if (empty($prepareXml->sid)) {
        return back()->withErrors(['skrill' => 'Prepare refund failed: ' . ($prepareXml->error->error_msg ?? 'unknown error')]);
    }

    // step 2: refund
    $refund = new SkrillRequest();
    $refund->sid = (string) $prepareXml->sid;

    // status: 2 = processed, 0 = pending, -2 = failed
    $refundXml = simplexml_load_string((new SkrillClient($refund))->doRefund());
    if ((string) ($refundXml->status ?? '') !== '2') {
        return back()->withErrors(['skrill' => 'Refund failed: ' . ($refundXml->error->error_msg ?? 'unknown error')]);
    }

    $payment->update(['status' => 'Refunded']);

    return back()->with('status', 'Refund processed.');
}
```

## Refund Parameters

| Field | Description | Required | Example |
| --- | --- | --- | --- |
| email | Email of your merchant account. | Yes | demoqco@sun-fish.com |
| password | Lowercase MD5 of your API/MQI password. | Yes | md5('skrill123') |
| transaction_id | Your transaction ID of the payment to refund. You can send `mb_transaction_id` (Skrill's ID) instead. | Yes | MNPSK09789 |
| amount | Amount to refund in the currency of your merchant account. Leave it out for a full refund. | No | 5.56 |
| refund_note | Note for the customer. Skrill adds it to the refund email. | No | Product no longer in stock |
| refund_status_url | Where Skrill posts the refund status. | No | https://example.com/skrill/refund-status |
| merchant_fields | Comma-separated list of your own field names that Skrill posts back to `refund_status_url` (max 5 fields). | No | Field1,Field2 |
| Field1 | Your own extra field. | No | Value1 |
| Field2 | Your own extra field. | No | Value2 |

You don't need to set `action`. `prepareRefund()` and `doRefund()` set it for you.

Skrill has more refund fields. See section 6 "Refunds" (page 27) of the [Skrill Automated Payments Interface (API) Guide v3.5](https://www.skrill.com/fileadmin/content/pdf/Skrill_Automated_Payments_Interface_Guide_v3.5.pdf) or the [online docs](https://docs.paysafe.com/docs/digital-wallets/api-mqi/refunds).

## Errors

| Error | Meaning |
| --- | --- |
| CANNOT_LOGIN | Wrong email and password combination. Also happens when API access is not enabled on your account. |
| LOGIN_INVALID | `email` or `password` is missing. |
| INVALID_EMAIL | `email` is not valid. |
| NO_LOGIN_EXPLANATION | No merchant account exists with this email. |
| REFUND_DENIED | Refunds are not enabled on your account. |
| BALANCE_NOT_ENOUGH | The refund is more than your account balance. |
| CC_REFUND_FAILED | The refund to the credit or debit card failed. |
| RESERVE_EXCEEDED | The refund amount is blocked by a rolling or fixed reserve. |
| GENERIC_ERROR | Any other error. |

The first six come from the prepare step. The rest come from the refund step.

## Refund Status

If a refund can't be done right away, `doRefund()` returns status `0` (pending). Skrill posts the final status to your `refund_status_url` later.

This post is signed a little differently from a payment IPN. It uses `mb_transaction_id` (Skrill's refund ID) where a payment uses `transaction_id`. You can still check it with `SkrillIpn::isValid()`:

```php
$payload = array_merge($request->all(), ['transaction_id' => $request->input('mb_transaction_id')]);

if (! SkrillIpn::isValid($payload, config('services.skrill.secret_word'))) {
    return response('Invalid signature', 400);
}
```

Next: [Testing with Skrill](05-testing.md)
