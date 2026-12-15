<?php

namespace App\Services;

use App\Events\ClearNotificationCount;
use App\Events\RequestNotificationCount;
use App\Models\Transaction;
use App\Traits\ActivityLogTrait;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ApproveService
{
    use ActivityLogTrait;

    public function __construct(
        private Transaction $transaction,
        private readonly TransactionService $transactionService
    ) {}

    public function getTransactions($request) {
        $query = $this->transaction->query();

        $filters = $request instanceof Request ? $request->all() : $request;

        // Then apply additional conditions based on specific status values
        if (isset($filters['status'])) {
            switch ($filters['status']) {
                case 'pending':
                    $query->where([
                        'status' => 'tagged',
                        'is_tagged' => true
                    ]);

                    break;
                case 'receive':
                    $query->status($filters['status'])
                        ->where([
                            'is_tagged' => true
                        ]);
                    break;
                default:
                    $query->status($filters['status']);
                    break;
            }
        }

        if (isset($filters['mode_of_payment'])) {
            $query->modeOfPayment($filters['mode_of_payment']);
        }

        if (isset($filters['date_from']) && isset($filters['date_to'])) {
            $query->date([
                'date_from' => $filters['date_from'],
                'date_to' => $filters['date_to'],
            ]);
        }

        $query->orderBy('updated_at', 'desc');

        return $query->with([
            'bank',
            'customer',
            'slips',
            'voucherAccountEntries'
        ])->useFilters()->dynamicPaginate();
    }

    public function action($request): void {

        $transactionIds  = $request->input('transaction_id');
        $status          = $request->input('status');
        $reason          = $request->input('reason');

        $transactions = $this->transaction
            ->whereIn('id', $transactionIds)
            ->get()
            ->keyBy('id');

        foreach ($transactionIds as $index => $transactionId) {
            $transaction = $transactions->get($transactionId)
                ?? $this->transaction->findOrFail($transactionId); // fallback safety net

            switch ($status) {
                case 'receive':
                    $transaction->is_approved = false;
                    break;

                case 'approve':
                    $transaction->is_approved = true;
                    break;

                case 'return':
                    $transaction->is_tagged = true;
                    $transaction->is_approved = false;
                    $transaction->reason = $reason;
                    $transaction->tag_number = $transaction->tag_number ?? null;
                    event(new RequestNotificationCount($transaction->user));
                    break;

                case 'void':
                    $transaction->reason = $reason;
                    $this->transactionService->voidTransaction($transaction, ['reason' => $reason]);
                    break;
            }

            $transaction->status = $status;
            $transaction->save();

            $this->logActivityOn($transaction, 'Transaction ' . ucfirst($status), [
                'status'            => $status,
                'reason'            => $reason,
            ], 'approve:' . $status);
        }
    }

    public function statusCount() {
        return [
            'pending' => $this->transaction->where([
                'status' => 'tagged',
                'is_tagged' => true
            ])->count(),
        ];
    }
}
