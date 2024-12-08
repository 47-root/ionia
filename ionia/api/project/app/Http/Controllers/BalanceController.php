<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Helpers\Form;
use App\Models\Wallet;
use App\Models\Blockchain;
use Illuminate\Support\Facades\Log;
class BalanceController extends Controller
{
    public function getBalance(Request $request)
    {
        $form = new Form($request, 'balance.getBalance');
        $user_id = Auth::id();

        // Fetch wallets for the user and populate the form
        $wallets = Wallet::where('user_id', '=', $user_id)->get();
        $wallet = $wallets->first();
        $form->change('wallet', 'values', $wallets);
        $form->change('wallet', 'value', $wallet);

        // Validate the form and proceed if valid
        if ($form->validate()->isValid() && $form->save()) {
            $blockchain_ids = $form->get('blockchain');
            $wallet_id = $form->get('wallet');

            // Fetch the wallet once, outside the loop
            $wallet = Wallet::find($wallet_id);
            if (!$wallet) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Wallet not found.'
                ], 404);
            }

            $walletAddress = $wallet->address;
            $balances = [];

            if (!is_array($blockchain_ids)) {
                $blockchain_ids = explode(',', $blockchain_ids);
            }

            if (is_array($blockchain_ids)) {
                foreach ($blockchain_ids as $blockchain_id) {
                    $blockchain = Blockchain::find($blockchain_id);

                    // Skip if the blockchain is not found
                    if (!$blockchain)
                        continue;

                    $nodeUrl = $blockchain->node_url;

                    try {
                        // Send the request to the blockchain node
                        $response = Http::post($nodeUrl, [
                            'jsonrpc' => '2.0',
                            'method' => 'eth_getBalance',
                            'params' => [$walletAddress, 'latest'],
                            'id' => 1,
                        ]);

                        $result = $response->json();

                        if (isset($result['result'])) {
                            $balanceInWei = hexdec($result['result']);
                            $balanceInEth = $balanceInWei / (10 ** 18);

                            // Store the result for each blockchain
                            $balances[] = [
                                'blockchain' => $blockchain->name,
                                'balance' => $balanceInEth,
                            ];
                        }
                    } catch (\Exception $e) {
                        Log::error('Wallet Balance error: ' . $e->getMessage());
                    }

                }
                $form->addFields(['status' => 'success', 'message' => 'balance from blockchains retrived sucessfully', 'data-to-display' => $balances]);
            } else {
                $form->addFields(['status' => 'error', 'message' => 'operation failed']);
            }
        }

        return $form->output();
    }

}