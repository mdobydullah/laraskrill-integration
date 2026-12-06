<?php

use App\Models\SkrillPayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Obydul\LaraSkrill\SkrillClient;

uses(RefreshDatabase::class);

/**
 * @param  array<string, string>  $overrides
 * @return array<string, string>
 */
function signedIpnPayload(array $overrides = [], string $secretWord = 'skrill'): array
{
    $payload = array_merge([
        'pay_to_email' => 'demoqco@sun-fish.com',
        'pay_from_email' => 'buyer@example.com',
        'merchant_id' => '123456',
        'transaction_id' => 'INV_TEST0001',
        'mb_transaction_id' => '987654321',
        'mb_amount' => '10.50',
        'mb_currency' => 'USD',
        'amount' => '10.50',
        'currency' => 'USD',
        'status' => '2',
        'invoice_id' => 'INV_TEST0001',
        'site_name' => 'LaraSkrill Demo',
        'customer_id' => '1001',
        'customer_email' => 'customer@example.com',
    ], $overrides);

    $payload['md5sig'] = strtoupper(md5(
        $payload['merchant_id'].$payload['transaction_id'].strtoupper(md5($secretWord))
        .$payload['mb_amount'].$payload['mb_currency'].$payload['status']
    ));

    return $payload;
}

test('index lists payments', function () {
    $payment = SkrillPayment::factory()->create();

    $this->get(route('skrill.index'))
        ->assertOk()
        ->assertSee($payment->transaction_id)
        ->assertSee('Pay with Skrill');
});

test('pay creates skrill session and redirects to checkout', function () {
    Http::fake(['pay.skrill.com' => Http::response('session123')]);

    $this->post(route('skrill.pay'), ['amount' => '10.5', 'currency' => 'usd'])
        ->assertRedirect('https://pay.skrill.com?sid=session123');

    Http::assertSent(fn (Request $request): bool => $request->url() === SkrillClient::PAY_URL
        && $request->isForm()
        && $request['amount'] === '10.50'
        && $request['currency'] === 'USD'
        && $request['status_url'] === route('skrill.ipn')
        && str_starts_with($request['transaction_id'], 'INV_'));
});

test('pay shows skrill error', function () {
    Http::fake(['pay.skrill.com' => Http::response('{"code":"BAD_REQUEST","message":"Invalid merchant"}')]);

    $this->from(route('skrill.index'))
        ->post(route('skrill.pay'), ['amount' => '10', 'currency' => 'USD'])
        ->assertRedirect(route('skrill.index'))
        ->assertSessionHasErrors(['skrill' => 'Invalid merchant']);
});

test('pay rejects blocked or non sid response', function () {
    Http::fake(['pay.skrill.com' => Http::response('<html>Request blocked</html>', 403)]);

    $this->from(route('skrill.index'))
        ->post(route('skrill.pay'), ['amount' => '10', 'currency' => 'USD'])
        ->assertRedirect(route('skrill.index'))
        ->assertSessionHasErrors('skrill');
});

test('pay validates input', function () {
    Http::fake();

    $this->post(route('skrill.pay'), ['amount' => '0', 'currency' => 'US'])
        ->assertSessionHasErrors(['amount', 'currency']);

    Http::assertNothingSent();
});

test('ipn with valid signature stores payment', function () {
    $this->post(route('skrill.ipn'), signedIpnPayload())->assertOk();

    expect(SkrillPayment::sole())
        ->transaction_id->toBe('INV_TEST0001')
        ->status->toBe('Processed')
        ->biller_email->toBe('buyer@example.com');
});

test('repeated ipn updates the same payment', function () {
    $this->post(route('skrill.ipn'), signedIpnPayload(['status' => '0']))->assertOk();
    $this->post(route('skrill.ipn'), signedIpnPayload(['status' => '2']))->assertOk();

    expect(SkrillPayment::count())->toBe(1)
        ->and(SkrillPayment::sole()->status)->toBe('Processed');
});

test('ipn with forged signature is rejected', function () {
    $payload = signedIpnPayload(secretWord: 'not-the-secret');

    $this->post(route('skrill.ipn'), $payload)->assertBadRequest();

    expect(SkrillPayment::count())->toBe(0);
});

test('ipn with tampered amount is rejected', function () {
    $payload = signedIpnPayload();
    $payload['mb_amount'] = '0.01';

    $this->post(route('skrill.ipn'), $payload)->assertBadRequest();

    expect(SkrillPayment::count())->toBe(0);
});

test('ipn for another merchant is rejected', function () {
    $this->post(route('skrill.ipn'), signedIpnPayload(['pay_to_email' => 'other@example.com']))
        ->assertBadRequest();

    expect(SkrillPayment::count())->toBe(0);
});

test('ipn with valid sha2sig is accepted when sha2 is required', function () {
    config(['services.skrill.require_sha2' => true]);

    $payload = signedIpnPayload();
    $payload['sha2sig'] = strtoupper(hash('sha256',
        $payload['merchant_id'].$payload['transaction_id'].strtoupper(md5('skrill'))
        .$payload['mb_amount'].$payload['mb_currency'].$payload['status']
    ));

    $this->post(route('skrill.ipn'), $payload)->assertOk();
    expect(SkrillPayment::count())->toBe(1);
});

test('ipn without sha2sig is rejected when sha2 is required', function () {
    config(['services.skrill.require_sha2' => true]);

    $this->post(route('skrill.ipn'), signedIpnPayload())->assertBadRequest();
    expect(SkrillPayment::count())->toBe(0);
});

test('refund prepares then executes refund', function () {
    Http::fakeSequence('www.skrill.com/*')
        ->push('<?xml version="1.0"?><response><sid>refundsid</sid></response>')
        ->push('<?xml version="1.0"?><response><status>2</status></response>');

    $payment = SkrillPayment::factory()->create();

    $this->from(route('skrill.index'))
        ->post(route('skrill.refund', $payment))
        ->assertRedirect(route('skrill.index'))
        ->assertSessionHas('status', 'Refund processed.');

    expect($payment->fresh()->status)->toBe('Refunded');

    Http::assertSentInOrder([
        fn (Request $request): bool => $request->isForm()
            && $request['action'] === 'prepare'
            && $request['transaction_id'] === $payment->transaction_id
            && $request['password'] === md5('skrill123'),
        fn (Request $request): bool => $request->isForm()
            && $request['action'] === 'refund'
            && $request['sid'] === 'refundsid',
    ]);
});

test('refund shows skrill error when prepare fails', function () {
    Http::fake(['www.skrill.com/*' => Http::response('<?xml version="1.0"?><response><error><error_msg>CANNOT_LOGIN</error_msg></error></response>')]);

    $payment = SkrillPayment::factory()->create();

    $this->post(route('skrill.refund', $payment))
        ->assertSessionHasErrors(['skrill' => 'Prepare refund failed: CANNOT_LOGIN']);

    expect($payment->fresh()->status)->toBe('Processed');
    Http::assertSentCount(1);
});
