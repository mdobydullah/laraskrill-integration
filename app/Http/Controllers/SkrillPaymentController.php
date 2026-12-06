<?php

namespace App\Http\Controllers;

use App\Models\SkrillPayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Obydul\LaraSkrill\SkrillClient;
use Obydul\LaraSkrill\SkrillIpn;
use Obydul\LaraSkrill\SkrillRequest;

class SkrillPaymentController extends Controller
{
    public function index(): View
    {
        return view('skrill.index', [
            'payments' => SkrillPayment::query()->latest('id')->get(),
        ]);
    }

    public function completed(): View
    {
        return view('skrill.result', ['title' => 'Payment completed', 'message' => 'Thanks! Final status arrives via IPN.']);
    }

    public function cancelled(): View
    {
        return view('skrill.result', ['title' => 'Payment cancelled', 'message' => 'Payment cancelled or failed.']);
    }

    /**
     * Create Skrill session and redirect customer to Skrill checkout.
     */
    public function pay(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['required', 'string', 'size:3'],
        ]);

        $invoiceId = 'INV_'.Str::upper(Str::random(10));

        $skrillRequest = new SkrillRequest;
        $skrillRequest->pay_to_email = config('services.skrill.merchant_email');
        $skrillRequest->return_url = route('skrill.completed');
        $skrillRequest->cancel_url = route('skrill.cancelled');
        $skrillRequest->status_url = route('skrill.ipn');
        if (config('services.skrill.logo_url')) {
            $skrillRequest->logo_url = config('services.skrill.logo_url');
        }

        $skrillRequest->prepare_only = 1;
        $skrillRequest->transaction_id = $invoiceId;
        $skrillRequest->amount = number_format((float) $data['amount'], 2, '.', '');
        $skrillRequest->currency = strtoupper($data['currency']);
        $skrillRequest->language = 'EN';

        // custom fields, sent back in IPN
        $skrillRequest->merchant_fields = 'site_name,invoice_id,customer_id,customer_email';
        $skrillRequest->site_name = config('app.name');
        $skrillRequest->invoice_id = $invoiceId;
        $skrillRequest->customer_id = 1001;
        $skrillRequest->customer_email = 'customer@example.com';

        $skrillRequest->detail1_description = 'Product ID:';
        $skrillRequest->detail1_text = '101';

        $client = new SkrillClient($skrillRequest);
        $sid = $client->generateSID();

        // Skrill returns JSON on error, plain SID on success
        $error = json_decode($sid);
        if ($error !== null && isset($error->code)) {
            return back()->withErrors(['skrill' => $error->message ?? $error->code]);
        }

        if (! $client->getLastResponse()->successful() || ! ctype_alnum($sid)) {
            Log::error('Skrill SID request failed', ['status' => $client->getLastResponse()->status()]);

            return back()->withErrors(['skrill' => 'Could not start Skrill checkout (HTTP '.$client->getLastResponse()->status().'). Skrill blocks localhost callback URLs, use a public APP_URL.']);
        }

        return redirect()->away($client->paymentRedirectUrl($sid));
    }

    /**
     * status_url: Skrill posts payment status here (server to server).
     */
    public function ipn(Request $request): Response
    {
        if (! SkrillIpn::isValid($request->all(), config('services.skrill.secret_word'), config('services.skrill.require_sha2'))) {
            Log::warning('Skrill IPN rejected: bad md5sig', ['transaction_id' => $request->input('transaction_id')]);

            return response('Invalid signature', 400);
        }

        if ($request->input('pay_to_email') !== config('services.skrill.merchant_email')) {
            return response('Invalid merchant', 400);
        }

        // Skrill can post more than once (pending -> processed), keep latest
        SkrillPayment::query()->updateOrCreate(
            ['transaction_id' => $request->input('transaction_id')],
            [
                'mb_transaction_id' => $request->input('mb_transaction_id'),
                'invoice_id' => $request->input('invoice_id'),
                'order_from' => $request->input('site_name'),
                'customer_email' => $request->input('customer_email'),
                'biller_email' => $request->input('pay_from_email'),
                'customer_id' => $request->input('customer_id'),
                'amount' => $request->input('amount'),
                'currency' => $request->input('currency'),
                'status' => SkrillIpn::statusLabel($request->input('status')),
            ],
        );

        return response('OK');
    }

    /**
     * Full refund via Skrill Automated Payment Interface (MQI/API password required).
     */
    public function refund(SkrillPayment $payment): RedirectResponse
    {
        $prepare = new SkrillRequest;
        $prepare->email = config('services.skrill.merchant_email');
        $prepare->password = md5(config('services.skrill.api_password'));
        $prepare->transaction_id = $payment->transaction_id;
        $prepare->refund_note = 'Refund for '.$payment->invoice_id;

        $prepareXml = $this->parseXml((new SkrillClient($prepare))->prepareRefund());
        $sid = (string) ($prepareXml->sid ?? '');

        if ($sid === '') {
            return back()->withErrors(['skrill' => 'Prepare refund failed: '.($prepareXml->error->error_msg ?? 'unknown error')]);
        }

        $refund = new SkrillRequest;
        $refund->sid = $sid;

        $refundXml = $this->parseXml((new SkrillClient($refund))->doRefund());

        if ((string) ($refundXml->status ?? '') !== '2') {
            return back()->withErrors(['skrill' => 'Refund failed: '.($refundXml->error->error_msg ?? $refundXml->status ?? 'unknown error')]);
        }

        $payment->update(['status' => 'Refunded']);

        return back()->with('status', 'Refund processed.');
    }

    private function parseXml(string $body): ?\SimpleXMLElement
    {
        $xml = @simplexml_load_string($body);

        return $xml === false ? null : $xml;
    }
}
