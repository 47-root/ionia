<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Helpers\Form;
use App\Models\Wallet;
use App\Models\WalletToken;
use App\Models\Token;
use App\Models\Blockchain;
use Illuminate\Support\Facades\Log;
class BalanceController extends Controller
{
    public function getBalance(Request $request)
    {
        $form = new Form($request, 'balance.getBalance');
        $user_id = Auth::id();

        $wallets = Wallet::where('user_id', '=', $user_id)->get();
        $wallet = $wallets->first();
        $form->change('wallet', 'values', $wallets);
        $form->change('wallet', 'value', $wallet);

        if ($form->validate()->isValid() && $form->save()) {
            $blockchain_ids = $form->get('blockchain');
            $wallet_id = $form->get('wallet');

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

                    if (!$blockchain)
                        continue;

                    $nodeUrl = $blockchain->node_url;

                    try {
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
    public function wallet_balance_update($wallet_address, $chain)
{
    $wallet_id = Wallet::where('address', $wallet_address)->value('id');
    $blockchain_id = Blockchain::where('name', $chain)->value('id');

    if (!$wallet_id || !$blockchain_id) {
        return response()->json(['error' => 'Invalid wallet or blockchain'], 404);
    }

    $moralisKey = env('MORALIS_API_KEY');
    $url = "https://deep-index.moralis.io/api/v2.2/wallets/{$wallet_address}/tokens?chain={$chain}";

    $response = Http::withHeaders([
        'x-api-key' => $moralisKey,
    ])->get($url);

    if ($response->failed()) {
        return response()->json(['error' => $response->body()], 500);
    }

    $data = $response->json();

    $filteredTokens = collect($data['result'])->filter(function ($token) {
        return $token['usd_value'] > 1;
    });

    $tokenSymbols = $filteredTokens->pluck('symbol')->toArray();
    $existingTokens = Token::where('blockchain_id', $blockchain_id)
        ->whereIn('name', $tokenSymbols)
        ->pluck('id', 'name');

    foreach ($filteredTokens as $ntoken) {
        if (!isset($existingTokens[$ntoken['symbol']])) {
            $token = Token::create([
                'blockchain_id' => $blockchain_id,
                'name' => $ntoken['symbol'],
                'address' => $ntoken['token_address'],
                'decimals' => $ntoken['decimals'],
                'conversion' => $ntoken['usd_price'],
            ]);

            $token_id = $token->id;
            $existingTokens[$ntoken['symbol']] = $token_id;
        } else {
            $token_id = $existingTokens[$ntoken['symbol']];
            $update_token = Token::find($token_id);
            $update_token->update(['conversion' => $ntoken['usd_price']]);
        }
        WalletToken::updateOrCreate(
            [
                'wallet_id' => $wallet_id,
                'token_id' => $token_id,
            ],
            [
                'amount' => $ntoken['balance_formatted'],
                'amount_usd' =>$ntoken['usd_value'],
            ]
        );
    }

    return response()->json(['message' => 'Tokens processed successfully.']);
}


}