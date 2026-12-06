# LaraSkrill Documentation

[LaraSkrill](https://github.com/mdobydullah/laraskrill) lets you take payments and make refunds with [Skrill](https://www.skrill.com) in your Laravel app.

Your customer pays on Skrill's secure Quick Checkout page, so card details never touch your server. LaraSkrill creates the payment session, sends the customer to Skrill and helps you check the payment status that Skrill posts back to you.

- **Payments:** create a Skrill session and redirect the customer to checkout.
- **Refunds:** full and partial refunds through the Skrill API.
- **IPN check:** verify Skrill's `md5sig` and `sha2sig` signatures so fake "paid" posts are rejected.
- **Lightweight:** uses Laravel's HTTP client. No config file and no service provider to register.
- **Tested:** runs on Laravel 11, 12 and 13 with PHP 8.2 to 8.5 in CI.

## Contents

1. [Installation and configuration](01-installation.md)
2. [Make a payment](02-payments.md)
3. [IPN (status_url)](03-ipn.md)
4. [Refunds](04-refunds.md)
5. [Testing with Skrill](05-testing.md)

All examples come from this demo app. You can see them working in [`SkrillPaymentController`](../app/Http/Controllers/SkrillPaymentController.php).

## Quick look

```php
use Obydul\LaraSkrill\SkrillClient;
use Obydul\LaraSkrill\SkrillIpn;
use Obydul\LaraSkrill\SkrillRequest;

$skrillRequest = new SkrillRequest();
$skrillRequest->amount = '10.00'; // set any Skrill field as a property

$client = new SkrillClient($skrillRequest);
$sid = $client->generateSID();            // create a payment session
$url = $client->paymentRedirectUrl($sid); // Skrill checkout URL
$client->prepareRefund();                 // refund, step 1
$client->doRefund();                      // refund, step 2
$client->getLastResponse();               // HTTP response of the last call: status(), successful() ...

SkrillIpn::isValid($request->all(), config('services.skrill.secret_word')); // check the IPN signature
SkrillIpn::statusLabel($request->input('status'));                         // 'Processed', 'Pending' ...
```

## Skrill guides

- [Skrill Quick Checkout Integration Guide](https://www.skrill.com/fileadmin/content/pdf/Skrill_Quick_Checkout_Guide_v10.5.pdf), version 10.5 ([online](https://docs.paysafe.com/docs/digital-wallets/quick-checkout/introduction))
- [Skrill Automated Payments Interface (API) Guide](https://www.skrill.com/fileadmin/content/pdf/Skrill_Automated_Payments_Interface_Guide_v3.5.pdf), version 3.5 ([online](https://docs.paysafe.com/docs/digital-wallets/api-mqi/about))
