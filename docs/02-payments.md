# Make a Payment

You create a payment session with Skrill, then send the customer to the Skrill payment page.

```php
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Obydul\LaraSkrill\SkrillClient;
use Obydul\LaraSkrill\SkrillRequest;

public function pay(Request $request)
{
    $skrillRequest = new SkrillRequest();
    $skrillRequest->pay_to_email = config('services.skrill.merchant_email');
    $skrillRequest->return_url = route('skrill.completed');
    $skrillRequest->cancel_url = route('skrill.cancelled');
    $skrillRequest->status_url = route('skrill.ipn');
    $skrillRequest->logo_url = config('services.skrill.logo_url'); // optional

    $skrillRequest->prepare_only = 1;
    $skrillRequest->transaction_id = 'INV_' . Str::upper(Str::random(10)); // your own unique ID
    $skrillRequest->amount = '10.26';
    $skrillRequest->currency = 'USD';
    $skrillRequest->language = 'EN';

    // custom fields, Skrill sends them back to your status_url (optional)
    $skrillRequest->merchant_fields = 'site_name,customer_id,customer_email';
    $skrillRequest->site_name = config('app.name');
    $skrillRequest->customer_id = 1001;
    $skrillRequest->customer_email = 'customer@example.com';

    $skrillRequest->detail1_description = 'Product ID:';
    $skrillRequest->detail1_text = '101';

    $client = new SkrillClient($skrillRequest);
    $sid = $client->generateSID();

    // Skrill answers with JSON when a field is wrong
    $error = json_decode($sid);
    if ($error !== null && isset($error->code)) {
        return back()->withErrors(['skrill' => $error->message ?? $error->code]);
    }

    // Skrill can also answer with an HTML error page, for example when your URLs point to localhost
    if (! $client->getLastResponse()->successful() || ! ctype_alnum($sid)) {
        return back()->withErrors(['skrill' => 'Could not create a Skrill session (HTTP ' . $client->getLastResponse()->status() . ')']);
    }

    // send the customer to the Skrill payment page
    return redirect()->away($client->paymentRedirectUrl($sid));
}
```

The customer pays on Skrill and comes back to your `return_url`. Don't mark the order as paid there. The customer can open that URL without paying. Wait for the [IPN](03-ipn.md) instead.

## URL Parameters

| Field | Description | Example |
| --- | --- | --- |
| return_url | Where the customer goes after a successful payment. | https://example.com/skrill/completed |
| cancel_url | Where the customer goes if the payment is cancelled or fails. Without it, Skrill hides the Cancel button. | https://example.com/skrill/cancelled |
| status_url | Where Skrill posts the payment details when the payment is done. You can also use an email address. If you leave it out, Skrill sends no details. | https://example.com/skrill/ipn or mailto:info@example.com |
| logo_url | Logo shown at the top right of the Skrill page. It must use HTTPS or Skrill won't show it. Max length is 240. | https://www.example.com/logo.jpg |

`Note:` Skrill rejects `localhost` and `127.0.0.1` in these URLs. See [Testing with Skrill](05-testing.md) to use a tunnel while developing.

## More Checkout Parameters

Skrill checkout has many more parameters. See section 2.3.3 "Parameters to be posted to Quick Checkout" (page 7) of the [Skrill Quick Checkout Integration Guide v10.5](https://www.skrill.com/fileadmin/content/pdf/Skrill_Quick_Checkout_Guide_v10.5.pdf) or the [online docs](https://docs.paysafe.com/docs/digital-wallets/quick-checkout/introduction). Set any of them as a property of `SkrillRequest`, like `$skrillRequest->recipient_description = 'My Shop';`.

Next: [IPN (status_url)](03-ipn.md)
