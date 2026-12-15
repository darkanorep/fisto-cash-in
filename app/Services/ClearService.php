<?php

namespace App\Services;

use App\Models\Transaction;
use App\Traits\ActivityLogTrait;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ClearService
{
    use ActivityLogTrait;
    protected $transaction;
    private mixed $arcanaApiKey;
    private mixed $arcanaUrl;

    public function __construct(
        Transaction $transaction,
        private readonly VoucherEntryService $voucherEntryService,
        private readonly TransactionService $transactionService
    )
    {
        $this->transaction = $transaction;
        $this->arcanaApiKey = config('app.arcana_api_key');
        $this->arcanaUrl = config('app.arcana_url');
    }

    public function getTransactions($request) {
        $query = $this->transaction->with(['bank']);

        $filters = $request instanceof Request ? $request->all() : $request;

        // Then apply additional conditions based on specific status values
        if (isset($filters['status'])) {
            switch ($filters['status']) {
                case 'pending':
                    $query->where([
                        'is_tagged' => true,
                        'is_cleared' => false,
                        'status' => 'deposit',
                    ]);
                    break;
                case 'receive':
                    $query->where([
                        'is_tagged' => true,
                        'is_cleared' => false,
                        'status' => 'receive',
                    ]);
                    break;
                case 'clear':
                    $query->where([
                        'is_cleared' => true,
                        'status' => 'clear',
                    ]);
                    break;
                case 'return':
                    $query->where([
                        'is_tagged' => true,
                        'status' => 'return',
                    ]);
                    break;

                case 'return-clear':
                    $query->where([
                        'is_cleared' => true,
                        'status' => 'return',
                    ]);
                    break;
            }
        }

        if (isset($filters['deposit_date_from']) && isset($filters['deposit_date_to'])) {
            $query->depositDate([
                'deposit_date_from' => $filters['deposit_date_from'],
                'deposit_date_to' => $filters['deposit_date_to'],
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

    public function action($request) {

        $transactionIds = $request->input('transaction_id'); // Now accepts array
        $dateCleared = $request->input('date_cleared');
        $bankCodeClear = $request->input('bank_code_clear');
        $bankClear = $request->input('bank_clear');
        $status = $request->input('status');
        $reason = $request->input('reason');

        // Ensure it's always an array
        $transactionIds = is_array($transactionIds) ? $transactionIds : [$transactionIds];

        $transactions = [];

        foreach ($transactionIds as $transactionId) {
            $transaction = $this->transaction->find($transactionId);
            $accountTitles = $request->input('account_titles');

            if (!$transaction) {
                continue; // Skip if transaction not found
            }

            switch($status) {
                case 'receive':
                    break;

                case 'clear':
                    $transaction->is_cleared = true;
                    $transaction->date_cleared = $dateCleared;
                    $transaction->bank_code_clear = $bankCodeClear;
                    $transaction->bank_clear = $bankClear;

                    $transaction->date_filed = Carbon::now();

                    if ($transaction->sync_id) {
                        Http::withHeaders(['api-key' => $this->arcanaApiKey])->post(
                            $this->arcanaUrl . 'file', [
                            'paymentTransactionId' => $transaction->sync_id
                        ]);
                    }
                    break;

                case 'return':
                    $transaction->reason = $reason;
                    $transaction->date_cleared = null;
                    $transaction->is_cleared = false;
                    $transaction->bank_code_clear = null;
                    $transaction->bank_clear = null;
                    break;

                case 'void':
                    $transaction->reason = $reason;
                    $this->transactionService->voidTransaction($transaction, ['reason' => $reason]);
                    break;
            }
            $transaction->status = $status;

            if ($transaction->date_cleared) {
                $transaction->status = 'file';
            }

            $transaction->save();

            $this->logActivityOn($transaction, 'Transaction ' . ucfirst($status), [
                'status' => $status,
                'date_cleared' => $transaction->date_cleared,
                'bank_code_clear' => $transaction->bank_code_clear,
                'bank_clear' => $transaction->bank_clear,
                'reason' => $reason,
            ], 'clear:'.$status);

            if (!empty($accountTitles)) {
                $this->voucherEntryService->processVoucherEntries($transaction, $accountTitles, $status);
            }

            $transactions[] = $transaction;
        }

        return $transactions;
    }

    public function statusCount(): array {
        return [
            'pending' => $this->transaction->newQuery()->where('status', 'deposit')->count(),
            'return' => $this->transaction->newQuery()->where('status', 'return')
                ->where('is_cleared', true)->count(),
        ];
    }
}
