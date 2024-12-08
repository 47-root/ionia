<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Blockchain;
use Illuminate\Support\Facades\Http;

class BlockchainController extends Controller
{
    /**
     * Test the RPC URL of a specific blockchain.
     *
     * @param string $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function list()
    {
        $blockchains = Blockchain::all();
        return $blockchains;
    }

    public function testurl($name)
    {
        // Fetch the blockchain by ID
        $blockchain = Blockchain::where('name','=',$name)->first();

        // Check if blockchain exists
        if (!$blockchain) {
            return response()->json([
                'status' => 'error',
                'message' => 'Blockchain not found'
            ], 404);
        }

        $rpcUrl = $blockchain->node_url;

        try {
            // Attempt to make a POST request to the RPC URL
            $response = Http::timeout(5)->post($rpcUrl, [
                'jsonrpc' => '2.0',
                'method' => 'eth_blockNumber',
                'params' => [],
                'id' => 1
            ]);

            if ($response->successful()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'RPC URL is reachable',
                    'response' => $response->json()
                ]);
            } else {
                return response()->json([
                    'status' => 'error',
                    'message' => 'RPC URL is not responding correctly',
                    'response_code' => $response->status()
                ]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to connect to the RPC URL',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
