<?php

namespace Modules\Transaction\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Transaction\Services\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class TransactionController extends Controller
{
    public function __construct(private TransactionService $transactionService) {}
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //

        return response()->json([]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {

        $validator = Validator::make($request->all(), [
            'amount'          => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'type'            => ['required'],
            'currency'        => ['nullable', 'string', 'size:3'],
            'description'     => ['nullable', 'string', 'max:500'],
            'metadata'        => ['nullable', 'array'],
            'metadata.*'      => ['nullable'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        try {
            // Pull idempotency key from header (standard pattern)
            $idempotencyKey = $request->header('Idempotency-Key');

            if (! $idempotencyKey) {
                return response()->json([
                    'message' => 'Idempotency-Key header is required',
                    'error' => 'missing_idempotency_key'
                ], 400);
            }
            
            if ($idempotencyKey) {
                $data['idempotency_key'] = $idempotencyKey;
            }
    
            $data['channel'] = 'api';
 
        
            $transaction = $this->transactionService->createTransaction($request->user(), $data);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage(), 'error' => 'insufficient_funds'], 422);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage(), 'error' => 'duplicate_reference'], 409);
        }
 
        return response()->json([
            'message' => 'Transaction created successfully.',
            'data'    => $transaction,
        ], 201);
    }

    /**
     * Show the specified resource.
     */
    public function show($id)
    {
        //

        return response()->json([]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        //

        return response()->json([]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        //

        return response()->json([]);
    }
}
