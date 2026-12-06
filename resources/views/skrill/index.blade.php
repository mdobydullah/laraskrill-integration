@extends('skrill.layout')

@section('content')
    <form method="POST" action="{{ route('skrill.pay') }}">
        @csrf
        <input type="number" name="amount" value="10.50" step="0.01" min="0.01" required>
        <select name="currency">
            <option>USD</option><option>EUR</option><option>GBP</option>
        </select>
        <button type="submit">Pay with Skrill</button>
    </form>

    <table>
        <thead>
            <tr><th>Transaction</th><th>Invoice</th><th>Biller</th><th>Amount</th><th>Status</th><th>Date</th><th></th></tr>
        </thead>
        <tbody>
            @forelse ($payments as $payment)
                <tr>
                    <td>{{ $payment->transaction_id }}<br><small>{{ $payment->mb_transaction_id }}</small></td>
                    <td>{{ $payment->invoice_id }}</td>
                    <td>{{ $payment->biller_email }}</td>
                    <td>{{ $payment->amount }} {{ $payment->currency }}</td>
                    <td>{{ $payment->status }}</td>
                    <td>{{ $payment->created_at?->toDayDateTimeString() }}</td>
                    <td>
                        @if ($payment->status === 'Processed')
                            <form class="inline" method="POST" action="{{ route('skrill.refund', $payment) }}">
                                @csrf
                                <button type="submit">Refund</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">No payments yet. Skrill posts to the IPN URL, so it must be public (use a tunnel like Herd share / ngrok).</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
