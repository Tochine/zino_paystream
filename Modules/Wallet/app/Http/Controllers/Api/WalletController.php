<?php

namespace Modules\Wallet\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Wallet\Services\WalletService;
use Illuminate\Http\JsonResponse;


class WalletController extends Controller
{
    public function __construct(private WalletService $walletService) {}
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
    public function store(Request $request)
    {
        //

        return response()->json([]);
    }

    /**
     * Show the specified resource.
     */
    public function show(Request $request, $id)
    {
        // $wallet = Wallet::where('user_id', $id)
        // ->where('currency', 'NGN')
        // ->first();

        $wallet = $this->walletService->getBalance($id, $request->currency);

        return response()->json([
            'user_id' => $id,
            'balance' => $wallet?->balance ?? 0,
            'currency' => $wallet?->currency ?? null,
        ]);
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
