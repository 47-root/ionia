<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Web3\Contract;
use Web3\Web3;
use Illuminate\Support\Facades\Auth;
use App\Helpers\Form;

use App\Models\Wallet;
use App\Models\Token;
use App\Models\Blockchain;
use Web3\Utils;
use Web3p\EthereumTx\Transaction;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class SwapController extends Controller
{
    public static function parseErrorMessage($error)
    {
        // Default user-friendly error message
        $userFriendlyMessage = 'An unexpected error occurred. Please try again later.';

        // Check for common error patterns
        if (str_contains($error, 'insufficient funds')) {
            preg_match('/balance (\d+), tx cost (\d+), overshot (\d+)/', $error, $matches);

            if (!empty($matches)) {
                $balance = $matches[1];
                $txCost = $matches[2];
                $overshot = $matches[3];

                // Format the user-friendly message
                $userFriendlyMessage = sprintf(
                    'Insufficient funds. Your balance is %f ETH, but the transaction requires %f ETH (short by %f ETH).',
                    $balance / 1e18, // Convert balance from Wei to ETH
                    $txCost / 1e18,  // Convert transaction cost from Wei to ETH
                    $overshot / 1e18 // Convert overshot from Wei to ETH
                );
            } else {
                $userFriendlyMessage = 'Insufficient funds for the transaction.';
            }
        } elseif (str_contains($error, 'processing response error')) {
            $userFriendlyMessage = 'There was an issue processing the transaction. Please check your inputs and try again.';
        } elseif (str_contains($error, 'SERVER_ERROR')) {
            $userFriendlyMessage = 'Server error encountered. Please try again later.';
        }

        return $userFriendlyMessage;
    }
    public static function swapETH(Request $request)
    {
        $form = new Form($request, 'swap.swap');
        $user_id = Auth::id();

        // Fetch wallets for the user and populate the form
        $wallets = Wallet::where('user_id', '=', $user_id)->get();
        $wallet = $wallets->first();
        $form->change('wallet', 'values', $wallets);
        $blockchain_id = $form->get('blockchain');
        if ($blockchain_id) {
            $tokens = Token::where('blockchain_id', '=', $blockchain_id)->get();
            $form->change('token_in', 'values', $tokens);
            $form->change('token_out', 'values', $tokens);
        }

        if ($form->validate()->isValid() && $form->save()) {

            $wallet_id = $form->get('wallet');
            $wallet = Wallet::find($wallet_id);

            if (!$wallet) {
                throw new \Exception("Wallet not found.");
            }

            $private_key = $wallet->private_key;

            $blockchain = Blockchain::find($blockchain_id);

            if (!$blockchain) {
                throw new \Exception("Blockchain not found.");
            }

            $web3Provider = $blockchain->node_url;

            // Get required form inputs

            $token_out = Token::find($form->get('token_out'));
            $token_out_name = $token_out->name;
            $token_in = Token::find($form->get('token_in'));
            $token_in_name = $token_in->name;


            if (!$token_out) {
                throw new \Exception("Token not found.");
            }



            $amount_in = $form->get('amount');

            if ($token_in_name == 'ETH') {
                try {
                    // Prepare data to send to Node.js API
                    $response = Http::post('http://ionia-nodejs:3000/swap/eth', [
                        'privateKey' => $private_key,
                        'amountIn' => $amount_in,
                        'tokenOutAddress' => $token_out->address,
                        'providerUrl' => $web3Provider,
                    ]);

                    // Check if the response is successful
                    if ($response->successful()) {
                        $gasPriceInDollars = $response->json('data.gasUsed') * 200; // Replace $conversionRate with the actual ETH-to-USD conversion rate
                        $gasPriceFormatted = number_format($gasPriceInDollars, 2); // Format to two decimal places

                        $form->addFields([
                            'status' => 'success',
                            'message' => "Success! Gas used: {$gasPriceFormatted} USD"
                        ]);;
                    } else {
                        // Return an error message if the Node.js API responds with an error
                        $userFriendlyMessage = SwapController::parseErrorMessage($response->json('error'));
                        $form->addFields(['status' => 'error', 'message' => $userFriendlyMessage]);

                    }
                } catch (\Exception $e) {
                    // Handle exceptions during the HTTP request
                    return response()->json([
                        'success' => 'error',
                        'message' => $e->getMessage(),

                    ], 500);
                }
            } else {
                try {
                    if ($token_out_name == "ETH") {
                        $response = Http::post('http://ionia-nodejs:3000/swap/tokens', [
                            'privateKey' => $private_key,
                            'amountIn' => $amount_in,
                            'tokenInAddress' => $token_in->address,
                            'tokenOutAddress' => $token_out->address,
                            'providerUrl' => $web3Provider,
                            'unwrap' => true
                        ]);
                    } else {
                        // Prepare data to send to Node.js API
                        $response = Http::post('http://ionia-nodejs:3000/swap/tokens', [
                            'privateKey' => $private_key,
                            'amountIn' => $amount_in,
                            'tokenInAddress' => $token_in->address,
                            'tokenOutAddress' => $token_out->address,
                            'providerUrl' => $web3Provider,
                        ]);
                    }

                    // Check if the response is successful
                    if ($response->successful()) {
                        $gasPriceInDollars = $response->json('data.gasUsed') * 200; // Replace $conversionRate with the actual ETH-to-USD conversion rate
                        $gasPriceFormatted = number_format($gasPriceInDollars, 2); // Format to two decimal places

                        $form->addFields([
                            'status' => 'success',
                            'message' => "Success! Gas used: {$gasPriceFormatted} USD"
                        ]);
                    } else {
                        // Return an error message if the Node.js API responds with an error
                        $userFriendlyMessage = SwapController::parseErrorMessage($response->json('error'));
                        $form->addFields(['status' => 'error', 'message' => $userFriendlyMessage]);

                    }
                } catch (\Exception $e) {
                    // Handle exceptions during the HTTP request
                    return response()->json([
                        'success' => 'error',
                        'message' => $e->getMessage(),

                    ], 500);
                }
            }
        }

        return $form->output();
    }

    public function ping()
    {
        try {
            // Replace 'nodejs-api' with your Node.js container name
            $response = Http::get('http://ionia-nodejs:3000/');

            // Return the response from Node.js API
            return $response->body();
        } catch (\Exception $e) {
            return 'Error: ' . $e->getMessage();
        }

    }


}