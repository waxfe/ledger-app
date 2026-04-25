<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Services\LedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function __construct(
        private readonly LedgerService $ledgerService
    ) {
    }

    public function balance(int $id): JsonResponse
    {
        $account = Account::find($id);

        if (!$account) {
            return response()->json([
                'message' => 'Счет не найден.',
            ], 404);
        }

        $balance = $this->ledgerService->getAccountBalance($account->id);

        $debitTypes = ['asset', 'expense'];
        $isDebitAccount = in_array($account->type, $debitTypes);
        $net = $isDebitAccount
            ? round($balance['debit'] - $balance['credit'], 2)
            : round($balance['credit'] - $balance['debit'], 2);

        return response()->json([
            'account' => [
                'id' => $account->id,
                'name' => $account->name,
                'code' => $account->code,
                'type' => $account->type,
            ],
            'balance' => [
                'debit' => $balance['debit'],
                'credit' => $balance['credit'],
                'net' => abs($net),
                'net_type' => $isDebitAccount ? 'debit' : 'credit',
            ],
        ]);
    }
}
