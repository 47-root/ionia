<?php

namespace App\Jobs;

use App\Models\ScheduleItem;
use App\Models\Token;
use App\Models\Blockchain;
use App\Models\Wallet;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExecuteScheduleItemJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $scheduleItem;

    /**
     * Create a new job instance.
     */
    public function __construct(ScheduleItem $scheduleItem)
    {
        $this->scheduleItem = $scheduleItem;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        try {
            // Determine the endpoint and payload based on the schedule item
            $response = $this->executeTransaction();

            // Check if the response indicates success
            if ($response->successful()) {
                $this->scheduleItem->update([
                    'status' => 'success',
                    'executed_at' => now(),
                ]);
            } else {
                throw new \Exception($response->json('message') ?? 'Unknown error');
            }
        } catch (\Exception $e) {
            // Update the status to failed and log the error
            $this->scheduleItem->update(['status' => 'failed']);
            Log::error("Error executing transaction for item {$this->scheduleItem->id}: " . $e->getMessage());
        }
    }

    /**
     * Execute the transaction by calling the appropriate server endpoint.
     */
    protected function executeTransaction()
    {
        $endpoint = $this->determineEndpoint();
        $payload = $this->preparePayload();

        // Make the HTTP request to the server
        Log::info("Sending payload to {$endpoint}:", $payload);
        return Http::post($endpoint, $payload);
    }

    /**
     * Determine the appropriate endpoint based on the schedule item type.
     */
    protected function determineEndpoint()
    {
        switch ($this->scheduleItem->operation) {
            case 'bridge':
                return 'http://ionia-nodejs:3000/bridge/stargate/eth';

            case 'swap':
                    return 'http://ionia-nodejs:3000/swap/tokens';
            default:
                throw new \Exception('Invalid schedule item operation');
        }
    }

    /**
     * Prepare the payload to send based on the schedule item type.
     */
    protected function preparePayload()
    {
        $blockchain = Blockchain::find($this->scheduleItem->blockchain_in_id);
        $wallet = Wallet::find($this->scheduleItem->wallet_id);
        $blockchain_out = Blockchain::find($this->scheduleItem->blockchain_out_id);
        $token_out = Token::find($this->scheduleItem->token_out_id);
        $token_in = Token::find($this->scheduleItem->token_in_id);
        $data = [
            'providerUrl' => $blockchain->node_url,
        ];

        switch ($this->scheduleItem->operation) {
            case 'bridge':
                $data['encryptedKey'] = $wallet->private_key;
                $data['amount'] = $this->scheduleItem->amount;
                $data['srcNetwork'] = $blockchain->name;
                $data['dstNetwork'] = $blockchain_out->name;
                break;

            case 'swap':
                if($token_in->name === 'ETH'){
                    $data['encryptedKey'] = $wallet->private_key;
                    $data['amountIn'] = $this->scheduleItem->amount;
                    $data['tokenOutAddress'] = $token_out->address;
                    $data['tokenInAddress'] = $token_in->address;
                    $data['blockchainIn'] = $blockchain->name;
                    $data['tokenInIsEth'] = true;
                }
                else if ($token_out->name === 'ETH'){
                    $data['encryptedKey'] = $wallet->private_key;
                    $data['amountIn'] = $this->scheduleItem->amount;
                    $data['tokenOutAddress'] = $token_out->address;
                    $data['tokenInAddress'] = $token_in->address;
                    $data['blockchainIn'] = $blockchain->name;
                    $data['unwrap'] = true;

                }else{
                $data['encryptedKey'] = $wallet->private_key;
                $data['amountIn'] = $this->scheduleItem->amount;
                $data['tokenOutAddress'] = $token_out->address;
                $data['tokenInAddress'] = $token_in->address;
                $data['blockchainIn'] = $blockchain->name;
                }
                break;

            default:
                throw new \Exception('Invalid schedule item operation');
        }

        return $data;
    }
}
