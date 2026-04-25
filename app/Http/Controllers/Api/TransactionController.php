<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreTransactionRequest;
use App\Services\LedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function __construct(
        private readonly LedgerService $ledgerService
    ) {
    }

    public function store(StoreTransactionRequest $request): JsonResponse
    {
        try {
            $transaction = $this->ledgerService->createTransaction(
                data: [
                    'date' => $request->input('date'),
                    'description' => $request->input('description'),
                ],
                entries: $request->input('entries')
            );

            return response()->json([
                'message' => 'Транзакция создана успешно.',
                'transaction' => [
                    'id' => $transaction->id,
                    'date' => $transaction->date->format('Y-m-d'),
                    'description' => $transaction->description,
                    'entries' => $transaction->journalEntries->map(fn($e) => [
                        'id' => $e->id,
                        'account_id' => $e->account_id,
                        'type' => $e->type,
                        'amount' => $e->amount,
                    ]),
                ],
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Ошибка при создании транзакции: ' . $e->getMessage(),
            ], 500);
        }
    }
}
