<?php

namespace App\Http\Resources;

use App\Models\Slip;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $amountPaid = $this->relationLoaded('slips')
            ? $this->slips->sum('actual_amount_paid')
            : $this->slips()->sum('actual_amount_paid');

        $totalAmount = $this->relationLoaded('slips')
            ? $this->slips->sum('amount')
            : $this->slips()->sum('amount');

        // Mirrors SlipController::remainingSlipAmount, scoped to this
        // transaction's own slip numbers and customer.
        $slipNumbers = $this->relationLoaded('slips')
            ? $this->slips->pluck('number')->unique()
            : Slip::query()->where('transaction_id', $this->id)->pluck('number');

        $transactionIDs = Slip::query()
            ->whereHas('transactions', fn ($q) => $q->where('customer_name', $this->customer_name))
            ->whereIn('number', $slipNumbers)
            ->pluck('transaction_id')
            ->unique();

        $groupTransactions = Transaction::query()
            ->whereIn('id', $transactionIDs)
            ->where('status', '!=', 'void')
            ->select('id', 'amount')
            ->get();

        $validTransactionIDs = $groupTransactions->pluck('id');

        $totalSlipAmount = Slip::query()
            ->whereIn('transaction_id', $validTransactionIDs)
            ->get()
            ->unique('number')
            ->sum('amount');

        $totalAmountPaidGroup = $groupTransactions->sum('amount');

        $isFullyPaid = (int) (max(0, $totalSlipAmount - $totalAmountPaidGroup) <= 0);

        return [
            'id' => $this->id,
            'transaction_number' => $this->transaction_number,
            'status' => $this->status,
            'type' => $this->type,
            'category' => $this->category,
            'sync_id' => $this->sync_id,
            'sync_payment_record_id' => $this->sync_payment_record_id,
            'sync_transaction_number' => $this->sync_transaction_number,
            'distribution_type' => $this->distribution_type,
            'reference_no' => $this->reference_no,
            'transaction_date' => $this->transaction_date
                ? Carbon::parse($this->transaction_date)->format('Y-m-d H:i:s')
                : null,
            'payment_date' => $this->payment_date
                ? Carbon::parse($this->payment_date)->format('Y-m-d H:i:s')
                : null,
            'customer' => [
                'id' => $this->customer_id ?? null,
                'code' => $this->customer_code ?? null,
                'name' => $this->customer_name ?? null,
            ],
            'mode_of_payment' => $this->mode_of_payment ?? null,
            'payment_type' => $this->payment_type,
            'bank' => [
                'id' => $this->bank_id ?? null,
                'code' => $this->bank_code ?? null,
                'name' => $this->bank_name ?? null,
            ],
            'cheque' => [
                'no' => $this->check_no,
                'date' => $this->check_date
                    ? Carbon::parse($this->check_date)->format('Y-m-d H:i:s')
                    : null
            ],
            'amount' => $this->applied_amount ?? $this->amount,
            'service_charge' => $this->service_charge ?? null,
            'net_amount' => ($this->applied_amount ?? $this->amount) - ($this->service_charge ?? 0),
            'remaining_balance' => $this->remaining_balance,
            'amount_paid' => $amountPaid,
            'total_amount' => $totalAmount,
            'is_fully_paid' => $isFullyPaid,
            'remarks' => $this->remarks,
            'deposit_remarks' => $this->deposit_remarks,
            'charge' => [
                'id' => $this->charge->id ?? $this->charge_id ?? null,
                'code' => $this->charge->code ?? $this->charge_code ?? null,
                'name' => $this->charge->name ?? $this->charge_name ?? null,
                'company' => [
                    'code' => $this->charge->company_code ?? $this->company_code ?? null,
                    'name' => $this->charge->company_name ?? $this->company_name ?? null,
                ],
                'business_unit' => [
                    'code' => $this->charge->business_unit_code ?? $this->business_unit_code ?? null,
                    'name' => $this->charge->business_unit_name ?? $this->business_unit_name ?? null,
                ],
                'department' => [
                    'code' => $this->charge->department_code ?? $this->department_code ?? null,
                    'name' => $this->charge->department_name ?? $this->department_name ?? null,
                ],
                'unit' => [
                    'code' => $this->charge->unit_code ?? $this->unit_code ?? null,
                    'name' => $this->charge->unit_name ?? $this->unit_name ?? null,
                ],
                'sub_unit' => [
                    'code' => $this->charge->sub_unit_code ?? $this->sub_unit_code ?? null,
                    'name' => $this->charge->sub_unit_name ?? $this->sub_unit_name ?? null,
                ],
                'location' => [
                    'code' => $this->charge->location_code ?? $this->location_code ?? null,
                    'name' => $this->charge->location_name ?? $this->location_name ?? null,
                ]
            ],
            'user' => [
                'id' => $this->user->id,
                'employee_number' => $this->user->employee_id,
                'name' => $this->user->getFullNameAttribute(),
                'tag' => $this->user->tag,
            ],
            'slips' => SlipResource::collection($this->whenLoaded('slips')),
            'tag_number' => $this->tag_number,
            'date_cleared' => $this->date_cleared
                ? Carbon::parse($this->date_cleared)->format('Y-m-d H:i:s')
                : null,
            'date_filed' => $this->date_filed
                ? Carbon::parse($this->date_filed)->format('Y-m-d H:i:s')
                : null,
            'bank_deposit' => $this->bank_deposit,
            'bank_code_deposit' => $this->bank_code_deposit,
            'deposit_date' => $this->deposit_date
                ? Carbon::parse($this->deposit_date)->format('Y-m-d H:i:s')
                : null,
            'reason' => $this->reason,
            'logs' => $this->logs->map(function ($log) {
                return [
                    'description' => $log->description,
                    'causer' => $log->causer?->getFullNameAttribute(),
                    'logged_at' => Carbon::parse($log->created_at)->format('l, d M Y h:i:s A'),
                ];
            }),
            'voucher_entries' => $this->whenLoaded('voucherAccountEntries', function () {
                return $this->voucherAccountEntries
                    ->groupBy('module')
                    ->map(function ($entries) {
                        return $entries->map(function ($entry) {
                            return [
                                'id' => $entry->id,
                                'entry_type' => $entry->entry_type,
                                'code' => $entry->code,
                                'title' => $entry->title,
                                'account_type' => $entry->account_type,
                                'account_group' => $entry->account_group,
                                'sub_group' => $entry->sub_group,
                                'financial_statement' => $entry->financial_statement,
                                'normal_balance' => $entry->normal_balance,
                                'unit' => $entry->unit,
                                'charge_name' => $entry->charge_name,
                                'company_code' => $entry->company_code,
                                'company_name' => $entry->company_name,
                                'business_unit_code' => $entry->business_unit_code,
                                'business_unit_name' => $entry->business_unit_name,
                                'department_code' => $entry->department_code,
                                'department_name' => $entry->department_name,
                                'unit_code' => $entry->unit_code,
                                'unit_name' => $entry->unit_name,
                                'sub_unit_code' => $entry->sub_unit_code,
                                'sub_unit_name' => $entry->sub_unit_name,
                                'location_code' => $entry->location_code,
                                'location_name' => $entry->location_name,
                                'amount' => (float) $entry->amount,
                                'deposit_slip_number' => $entry->deposit_slip_number,
                                'date_cleared' => $entry->date_cleared
                                    ? Carbon::parse($entry->date_cleared)->format('Y-m-d H:i:s')
                                    : null,
                            ];
                        });
                    });
            }),
        ];
    }
}
