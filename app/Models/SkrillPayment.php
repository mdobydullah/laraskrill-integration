<?php

namespace App\Models;

use Database\Factories\SkrillPaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'transaction_id', 'mb_transaction_id', 'invoice_id', 'order_from', 'customer_email',
    'biller_email', 'customer_id', 'amount', 'currency', 'status',
])]
class SkrillPayment extends Model
{
    /** @use HasFactory<SkrillPaymentFactory> */
    use HasFactory;
}
