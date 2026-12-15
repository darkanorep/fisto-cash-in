<?php

namespace App\Models;

use App\Filters\TransactionFilter;
use Essa\APIToolKit\Filters\Filterable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Arr;
use Spatie\Activitylog\Models\Activity;

class Transaction extends Model
{
    use SoftDeletes, Filterable;

    protected $guarded = [];
    protected string $default_filters = TransactionFilter::class;


    const modeOfPaymentOptions = ['online', 'cash', 'cheque', 'advance payment', 'gcash'];
    const nonCashPaymentOptions = ['with holding', 'listing fee', 'sales return', 'rebate', 'withholding', 'others']; //ARCANA Payment Options
    const cashPaymentOptions = ['advance payment', 'cash', 'cheque', 'online', 'gcash', 'online payment,', 'cashbond', 'cash bond']; //ARCANA Payment Options

    const ARCANA = 'arcana';
    const FLOCK_FORTRESS = 'flock-fortress';
    const SWINE_FORTRESS = 'swine-fortress';

    public function logs() {
        return $this->morphMany(Activity::class, 'subject')->orderBy('id', 'desc');
    }

    public function customer() {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function bank() {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

    public function user() {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function charge() {
        return $this->belongsTo(Charges::class, 'charge_id');
    }

    public function slips() {
        return $this->hasMany(Slip::class, 'transaction_id');
    }

    public function voucherAccountEntries() {
        return $this->hasMany(VoucherEntry::class, 'transaction_id');
    }

    public function voucherEntriesFor(string $module): HasMany
    {
        return $this->voucherAccountEntries()->where('module', $module);
    }

    public function scopeStatus($query, $status)
    {
        return $query->when($status, function ($q) use ($status) {
            $q->where('status', $status);
        });
    }

    public function scopeDate($query, array $dateRange) {
        $dateFrom = $dateRange['date_from'] ?? null;
        $dateTo = $dateRange['date_to'] ?? null;

        return $query->when($dateFrom, function ($q) use ($dateFrom, $dateTo) {
            $q->whereDate('transaction_date', '>=', $dateFrom)
                ->whereDate('transaction_date', '<=', $dateTo);
        });
    }

    public function scopeDepositDate($query, array $dateRange) {
        $depositDateFrom = $dateRange['deposit_date_from'] ?? null;
        $depositDateTo = $dateRange['deposit_date_to'] ?? null;

        return $query->when($depositDateFrom && $depositDateTo, function ($q) use ($depositDateFrom, $depositDateTo) {
            $q->whereDate('deposit_date', '>=', $depositDateFrom)
                ->whereDate('deposit_date', '<=', $depositDateTo);
        });
    }

    public function scopeClearDate($query, array $dateRange) {
        $clearDateFrom = $dateRange['clear_date_from'] ?? null;
        $clearDateTo = $dateRange['clear_date_to'] ?? null;

        return $query->when($clearDateFrom && $clearDateTo, function ($q) use ($clearDateFrom, $clearDateTo) {
            $q->where(function ($q) use ($clearDateFrom, $clearDateTo) {
                $q->whereDate('date_cleared', '>=', $clearDateFrom)
                    ->whereDate('date_cleared', '<=', $clearDateTo);
            })->orWhere(function ($q) use ($clearDateFrom, $clearDateTo) {
                $q->whereDate('transaction_date', '>=', $clearDateFrom)
                    ->whereDate('transaction_date', '<=', $clearDateTo);
            });
        });
    }

    public function scopePaymentType($query, $paymentType) {
        return $query->when($paymentType, function ($q) use ($paymentType) {
            $q->where('payment_type', $paymentType);
        });
    }

    public function scopeModeOfPayment($query, $modeOfPayment)
    {
        if (!is_array($modeOfPayment)) {
            $decoded = json_decode($modeOfPayment, true);

            $modeOfPayment = (json_last_error() === JSON_ERROR_NONE && is_array($decoded))
                ? $decoded
                : array_filter(array_map('trim', explode(',', $modeOfPayment)));
        }

        $query->whereIn('mode_of_payment', $modeOfPayment); // confirm correct column
    }
}
