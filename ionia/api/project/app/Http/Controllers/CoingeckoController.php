<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Blockchain;
use Illuminate\Support\Facades\Http;
use App\Helpers\Form;
use Illuminate\Support\Facades\Log;

class CoingeckoController extends Controller
{


    protected static $baseURL = "https://api.coingecko.com/api/v3/";

    // Reusable method to make API requests
    protected static function makeRequest($operation, $variable = null, $queryParams = [])
{
    $url = self::$baseURL . $operation;

    // If variable is provided, append it to the URL path
    if ($variable) {
        $url .= "/{$variable}";
    }

    // Append query parameters to the URL
    if (!empty($queryParams)) {
        $url .= '?' . http_build_query($queryParams);
    }

    $response = Http::withHeaders([
        'x-cg-demo-api-key' => env('COINGECKO_API_KEY'),
    ])->get($url);

    if ($response->successful()) {
        return $response->json();
    }

    return [
        'status' => 'error',
        'message' => $response->body(),
    ];
}

    public static function ping()
    {
        return self::makeRequest('ping');
    }

    public function listTokens(Request $request)
{
    $form = new Form($request, 'tokens.getTokens');

    if ($form->validate()->isValid() && $form->save()) {
        $blockchain_id = $form->get('blockchain');
        $blockchain = Blockchain::find($blockchain_id);

        // Fetch the platform ID from the database
        $platform = $blockchain->coingecko_map;

        // Fetch tokens and their current prices
        $response = self::makeRequest("coins", "list?include_platform=true");

        // Filter tokens by platform
        $filteredTokens = array_filter($response, function ($token) use ($platform) {
            return !empty($token['platforms'][$platform]);
        });

        // Reindex the filtered tokens
        $filteredTokens = array_values($filteredTokens);

        // Add the filtered tokens to the form output
        $form->addFields([
            'status' => 'success',
            'message' => 'success',
            'data-to-display' => $filteredTokens,
        ]);
    }

    return $form->output();
}
}


