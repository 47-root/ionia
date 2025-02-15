<?php

namespace App\Http\Controllers;
use App\Models\Schedule;
use App\Models\Token;
use App\Models\WalletToken;
use App\Models\Wallet;
use App\Models\Blockchain;
use App\Models\ScheduleItem;
use App\Helpers\Form;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Jobs\RunScheduleJob;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\Process\Process;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\BalanceController;


class ScheduleController extends Controller
{

    public function create(Request $request)
    {
        $user_id = Auth::id();
        $name = $request->get('name');
        $schedule_id = Schedule::insertGetId([
            'user_id' => $user_id,
            'name' => $name ?? ('Schedule' . " " . Carbon::now()),
            'created_at' => Carbon::now()
        ]);
        return ['schedule created successfully', $schedule_id];
    }

    public function list(Request $request)
    {
        $user_id = Auth::id();
        $schedules = Schedule::where('user_id', "=", $user_id)->get();
        return $schedules;
    }

    public function get(Request $reuqest, $schedule_id)
    {
        $user_id = Auth::id();
        $schedule = Schedule::where('user_id', "=", $user_id)->first();
        $schedule_items = $schedule->schedule_items;
        return ['schedule' => $schedule, 'schedule_items' => $schedule_items];
    }

    public function item_list(Request $request, $schedule_id)
    {
        $schedule = Schedule::with([
            'schedule_items.token_in',
            'schedule_items.token_out',
            'schedule_items.wallet',
            'schedule_items.blockchain_in',
            'schedule_items.blockchain_out'
        ])->where('id', $schedule_id)->first();

        if (!$schedule) {
            return response()->json(['message' => 'Schedule not found'], 404);
        }

        $items = $schedule->schedule_items->map(function ($item) {
            return [
                'id' => $item->id,
                'wallet' => $item->wallet->name ?? 'N/A',
                'token_in' => $item->token_in->name ?? 'N/A',
                'token_out' => $item->token_out->name ?? 'N/A',
                'blockchain_in' => $item->blockchain_in->name ?? 'N/A',
                'blockchain_out' => $item->blockchain_out->name ?? 'N/A',
                'operation' => $item->operation ?? 'N/A',
                'operation_via' => $item->operation_via ?? 'N/A',
                'execute_at' => $item->execute_at
                    ? Carbon::parse($item->execute_at)->addHour()->format('Y-m-d H:i:s')
                    : 'N/A',
                'executed_at' => $item->executed_at ?? 'N/A',
                'status' => $item->status ?? 'N/A',
                'amount_usd' => $item->amount_usd ?? 'N/A',
                'amount' => $item->amount ?? 'N/A'
            ];
        });

        return response()->json($items);
    }

    public function add_blank(Request $request, $schedule_id)
    {
        $form = new Form($request, 'schedule.schedule');
        if ($form->validate()->isValid() && $form->save()) {
            $schedule_item_id = Schedule::insertGetId([
                'schedule_id' => $schedule_id,
                'created_at' => Carbon::now()
            ]);
            $form->addFields(["status" => "success", "message" => "item added succesfully", $schedule_item_id]);
        }
        return $form->output();
    }

    public function generate_random(Request $request, $schedule_id)
    {
        $schedule = Schedule::find($schedule_id);
        if ($schedule) {

            $schedule->schedule_items()->delete();

            $wallet_id = $request->input('wallet_id');
            $wallet = Wallet::find($wallet_id);

            if (!$wallet) {
                return response()->json(['error' => 'Wallet not found'], 404);
            }

            $wallet->wallet_tokens()->delete();
            $wallet_address = $wallet->address;

            $chains = ['optimism', 'base', 'linea', 'arbitrum'];

            $balanceController = new BalanceController();

            foreach ($chains as $chain) {
                $balanceController->wallet_balance_update($wallet_address, $chain);
            }
            $transaction_count = $request->input('transaction_count', 5);
            $timestamp_until = Carbon::parse($request->input('timestamp_until'))->subHour();
            $swap_all_threshold = $request->input('swap_all_threshold');
            $bridge_threshold = $request->input('bridge_threshold');
            $eth_threshold = $request->input('eth_threshold');
            $wallet_tokens = WalletToken::where('wallet_id', $wallet_id)->get()->keyBy('token_id');
            $blockchains = Blockchain::pluck('id')->toArray();

            $all_tokens = Token::all()->groupBy('blockchain_id');
            $balances_by_blockchain = $all_tokens->map(function ($tokens, $blockchain_id) use ($wallet_tokens) {
                return $tokens->mapWithKeys(function ($token) use ($wallet_tokens) {
                    return [
                        $token->id => [
                            'name' => $token->name,
                            'usd_balance' => (float) ($wallet_tokens[$token->id]->amount_usd ?? 0)
                        ]
                    ];
                });
            });

            $schedule_items = [];
            $base_timestamp = Carbon::now();

            $end_timestamp = Carbon::parse($timestamp_until);

            if ($end_timestamp->isPast()) {
                return response()->json(['message' => 'Timestamp must be in the future'], 400);
            }

            $remaining_seconds = $base_timestamp->diffInSeconds($end_timestamp, false);
            $average_segment_size = max(300, (int) ($remaining_seconds / $transaction_count));

            for ($i = 0, $p = 0; $i < $transaction_count && $p < 100; $p++) {
                $valid_blockchains = $balances_by_blockchain->filter(function ($balances) {
                    return collect($balances)->contains(function ($token_data) {
                        return $token_data['usd_balance'] > 0;
                    });
                });

                $blockchain_weights = $valid_blockchains->map(function ($balances) {
                    return collect($balances)->reduce(function ($carry, $token_data) {
                        return $carry + $token_data['usd_balance'];
                    }, 0);
                });

                $total_weight = $blockchain_weights->sum();

                $normalized_weights = $blockchain_weights->map(function ($weight) use ($total_weight) {
                    return $weight / $total_weight;
                });

                $selected_blockchain = $normalized_weights->keys()->random();

                $eth_token_data = $valid_blockchains[$selected_blockchain]
                    ->filter(function ($token_data) {
                        return $token_data['name'] === 'ETH';
                    })->first();
                $eth_token_id = array_key_first($valid_blockchains[$selected_blockchain]->where('name', 'ETH')->toArray());


                $segment_size = rand((int) ($average_segment_size * 0.8), (int) ($average_segment_size * 1.2));

                $last_schedule_item = end($schedule_items);

                if ($eth_token_data['usd_balance'] < $eth_threshold && $selected_blockchain != 'fc49b51d-323a-4312-9f29-9724bdc28cc2') {
                    $non_eth_token_data = collect($valid_blockchains[$selected_blockchain])->filter(function ($token_data) {
                        return $token_data['name'] !== 'ETH' && $token_data['usd_balance'] > 0;
                    });

                    if ($non_eth_token_data->isEmpty()) {
                        continue;
                    }

                    $token_weights = $non_eth_token_data->map(function ($token_data) {
                        return $token_data['usd_balance'];
                    });

                    $total_weight = $token_weights->sum();
                    $normalized_weights = $token_weights->map(function ($weight) use ($total_weight) {
                        return $weight / $total_weight;
                    });

                    $token_in_id = $normalized_weights->keys()->random();
                    $selected_token_data = $non_eth_token_data->get($token_in_id);

                    $token_in_balance = $selected_token_data['usd_balance'];

                    $amount_usd = $token_in_balance * rand(20, 80) / 100;
                    $remaining_balance = $token_in_balance - $amount_usd;

                    if ($remaining_balance <= $swap_all_threshold || $amount_usd <= $swap_all_threshold) {
                        $amount_usd_to_swap = $token_in_balance;
                    } else {
                        $amount_usd_to_swap = $amount_usd;
                    }
                    $token_in = Token::find($token_in_id);
                    $amount = $amount_usd_to_swap / $token_in->conversion;

                    $base_timestamp = $base_timestamp->copy()->addSeconds(min($segment_size, $base_timestamp->diffInSeconds($end_timestamp, false)));

                    $token_out_id = $eth_token_id;
                    $schedule_items[] = [
                        'schedule_id' => $schedule_id,
                        'wallet_id' => $wallet_id,
                        'token_in_id' => $token_in_id,
                        'token_out_id' => $token_out_id,
                        'blockchain_in_id' => $selected_blockchain,
                        'blockchain_out_id' => $selected_blockchain,
                        'operation' => 'swap',
                        'operation_via' => 'uniswap',
                        'execute_at' => $base_timestamp,
                        'executed_at' => null,
                        'status' => 'pending',
                        'amount_usd' => $amount_usd_to_swap,
                        'amount' => $amount
                    ];

                    $current_balance_in = $balances_by_blockchain[$selected_blockchain][$token_in_id]['usd_balance'];
                    $new_balance_in = $current_balance_in - $amount_usd_to_swap;

                    $balances_by_blockchain[$selected_blockchain][$token_in_id] = array_merge(
                        $balances_by_blockchain[$selected_blockchain][$token_in_id],
                        ['usd_balance' => $new_balance_in]
                    );

                    $current_balance_out = $balances_by_blockchain[$selected_blockchain][$token_out_id]['usd_balance'] ?? 0;
                    $new_balance_out = $current_balance_out + $amount_usd_to_swap;

                    $balances_by_blockchain[$selected_blockchain][$token_out_id] = array_merge(
                        $balances_by_blockchain[$selected_blockchain][$token_out_id],
                        ['usd_balance' => $new_balance_out]
                    );
                    $i++;//add to counter for making a transaction

                } else {

                    $operation = rand(0, 1) ? 'swap' : 'bridge';
                    $operation_via = $operation === 'swap' ? 'uniswap' : 'stargate';
                    if ($operation === 'swap' && $selected_blockchain != 'fc49b51d-323a-4312-9f29-9724bdc28cc2') {


                        $token_in_candidates = $valid_blockchains[$selected_blockchain]->filter(function ($token_data) {
                            return $token_data['usd_balance'] > 0;
                        });

                        $token_in_id = $token_in_candidates->keys()->random();
                        $token_in_balance = $balances_by_blockchain[$selected_blockchain][$token_in_id]['usd_balance'];

                        if ($token_in_id === $eth_token_id){
                            $token_out = $valid_blockchains[$selected_blockchain]->filter(function ($value, $key) use ($token_in_id) {
                                return $key !== $token_in_id;
                            });
                            $token_out_id = $token_out->keys()->random();
                        }else{
                            $token_out_id = $eth_token_id;
                        }

                        if ($last_schedule_item) {
                            if (
                                ($last_schedule_item['token_in_id'] === $token_out_id || $token_in_id) &&
                                $last_schedule_item['operation'] === $operation
                            ) {
                                continue;
                            }
                        }

                        if ($token_in_id === $eth_token_id) {
                            $amount_usd = $token_in_balance * rand(20, 80) / 100;
                            $remaining_balance = $token_in_balance - $amount_usd;

                            if ($remaining_balance <= $swap_all_threshold || $amount_usd <= $swap_all_threshold) {
                                $amount_usd_to_swap = $token_in_balance * 0.6; // ves ether - 3 do 5 usd pusti
                            } else {
                                $amount_usd_to_swap = $amount_usd;
                            }

                        } else {
                            $amount_usd = $token_in_balance * rand(20, 80) / 100;
                            $remaining_balance = $token_in_balance - $amount_usd;

                            if ($remaining_balance <= $swap_all_threshold || $amount_usd <= $swap_all_threshold) {
                                $amount_usd_to_swap = $token_in_balance;
                            } else {
                                $amount_usd_to_swap = $amount_usd;
                            }
                        }
                        $token_in = Token::find($token_in_id);
                        $amount = $amount_usd_to_swap / $token_in->conversion;

                        $base_timestamp = $base_timestamp->copy()->addSeconds(min($segment_size, $base_timestamp->diffInSeconds($end_timestamp, false)));


                        $schedule_items[] = [
                            'schedule_id' => $schedule_id,
                            'wallet_id' => $wallet_id,
                            'token_in_id' => $token_in_id,
                            'token_out_id' => $token_out_id,
                            'blockchain_in_id' => $selected_blockchain,
                            'blockchain_out_id' => $selected_blockchain,
                            'operation' => 'swap',
                            'operation_via' => $operation_via,
                            'execute_at' => $base_timestamp,
                            'executed_at' => null,
                            'status' => 'pending',
                            'amount_usd' => $amount_usd_to_swap,
                            'amount' => $amount
                        ];

                        $current_balance_in = $balances_by_blockchain[$selected_blockchain][$token_in_id]['usd_balance'];
                        $new_balance_in = $current_balance_in - $amount_usd_to_swap;

                        $balances_by_blockchain[$selected_blockchain][$token_in_id] = array_merge(
                            $balances_by_blockchain[$selected_blockchain][$token_in_id],
                            ['usd_balance' => $new_balance_in]
                        );

                        $current_balance_out = $balances_by_blockchain[$selected_blockchain][$token_out_id]['usd_balance'] ?? 0;
                        $new_balance_out = $current_balance_out + $amount_usd_to_swap;

                        $balances_by_blockchain[$selected_blockchain][$token_out_id] = array_merge(
                            $balances_by_blockchain[$selected_blockchain][$token_out_id],
                            ['usd_balance' => $new_balance_out]
                        );
                        $i++;//add to counter for making a transaction

                    } elseif ($operation === 'bridge') {
                        $blockchain_out_id = collect($blockchains)
                            ->filter(fn($id) => $id !== $selected_blockchain)
                            ->random();

                        $amount_usd = $eth_token_data['usd_balance'] * rand(20, 80) / 100;

                        $eth_90 = $eth_token_data['usd_balance'] * rand(80, 90) / 100;

                        if ($eth_token_data['usd_balance'] < $bridge_threshold) {
                            continue;
                        }

                        if ($amount_usd < $bridge_threshold) {
                            $amount_usd = rand($bridge_threshold, $eth_90);
                        }

                        $eth_token_out_id = array_key_first($balances_by_blockchain[$blockchain_out_id]->where('name', 'ETH')->toArray());
                        $token_in = Token::find($eth_token_id);
                        $amount = $amount_usd / $token_in->conversion;

                        if ($last_schedule_item) {
                            if (
                                $last_schedule_item['operation'] === $operation &&
                                ($last_schedule_item['blockchain_in_id'] === $blockchain_out_id || $selected_blockchain)
                            ) {
                                continue;
                            }
                        }

                        $base_timestamp = $base_timestamp->copy()->addSeconds(min($segment_size, $base_timestamp->diffInSeconds($end_timestamp, false)));

                        $schedule_items[] = [
                            'schedule_id' => $schedule_id,
                            'wallet_id' => $wallet_id,
                            'token_in_id' => $eth_token_id,
                            'token_out_id' => $eth_token_id,
                            'blockchain_in_id' => $selected_blockchain,
                            'blockchain_out_id' => $blockchain_out_id,
                            'operation' => 'bridge',
                            'operation_via' => $operation_via,
                            'execute_at' => $base_timestamp,
                            'executed_at' => null,
                            'status' => 'pending',
                            'amount_usd' => $amount_usd,
                            'amount' => $amount,
                        ];

                        $current_balance_in = $balances_by_blockchain[$selected_blockchain][$eth_token_id]['usd_balance'];
                        $new_balance_in = $current_balance_in - $amount_usd;

                        $balances_by_blockchain[$selected_blockchain][$eth_token_id] = array_merge(
                            $balances_by_blockchain[$selected_blockchain][$eth_token_id],
                            ['usd_balance' => $new_balance_in]
                        );

                        $current_balance_out = $balances_by_blockchain[$blockchain_out_id][$eth_token_out_id]['usd_balance'] ?? 0;
                        $new_balance_out = $current_balance_out + $amount_usd;

                        $balances_by_blockchain[$blockchain_out_id][$eth_token_out_id] = array_merge(
                            $balances_by_blockchain[$blockchain_out_id][$eth_token_out_id] ?? ['name' => 'ETH', 'usd_balance' => 0],
                            ['usd_balance' => $new_balance_out]
                        );
                        $i++;//add to counter for making a transaction

                    }
                }
            }

            ScheduleItem::insert($schedule_items);

            return [
                'status' => 'success',
                'message' => count($schedule_items) . ' schedule items created successfully',
                'schedule_id' => $schedule_id,
            ];
        }
    }

    public function run_schedule($schedule_id)
    {
        $schedule = Schedule::find($schedule_id);
        $schedule->update(['is_running' => true]);
        try {
            $this->dispatchSchedule($schedule_id);

            return response()->json([
                'status' => 'success',
                'message' => 'Schedule has been queued for execution.',
            ]);
        } catch (\Exception $e) {
            Log::error("Error running schedule: " . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to queue the schedule. Please try again.',
            ], 500);
        }
    }

    public function dispatchSchedule($schedule_id)
    {
        $this->startOptimizedWorkerIfNotRunning();
        RunScheduleJob::dispatch($schedule_id);
    }

    protected function startOptimizedWorkerIfNotRunning()
    {
        try {
            Log::info("Checking if optimized worker is running...");

            $process = new Process(['pgrep', '-fa', 'queue:optimized-worker']);
            $process->run();

            if (!$process->isSuccessful()) {
                Log::info("Optimized worker not running. Attempting to start...");

                $startProcess = Process::fromShellCommandline(
                    'nohup /usr/bin/php /var/www/html/artisan queue:optimized-worker > /dev/null 2>&1 &'
                );

                $startProcess->setWorkingDirectory(base_path());
                $startProcess->start();

                sleep(1);

                $recheckProcess = new Process(['pgrep', '-fa', 'queue:optimized-worker']);
                $recheckProcess->run();

                if ($recheckProcess->isSuccessful()) {
                    Log::info("Optimized worker started successfully.");
                } else {
                    Log::error("Failed to start optimized worker. Please check logs and configuration.");
                }
            } else {
                Log::info("Optimized worker already running.");
            }
        } catch (\Throwable $e) {
            Log::error("Error while starting optimized worker: " . $e->getMessage());
        }
    }

    public function cancel_schedule($schedule_id)
    {
        $scheduleItems = ScheduleItem::where('schedule_id', $schedule_id)->get();
        $schedule = Schedule::find($schedule_id);
        $schedule->update(['is_running' => false]);

        foreach ($scheduleItems as $item) {
            if ($item->job_id && $item->status == 'pending') {
                DB::table('jobs')->where('id', $item->job_id)->delete();
                $item->update(['job_id' => null]);
            }
        }

        return response()->json(['status' => 'success', 'message' => 'Schedule stopped successfully.']);
    }
    public function get_schedule_state($schedule_id)
    {
        $schedule = Schedule::find($schedule_id);

        if (!$schedule) {
            return response()->json(['error' => 'Schedule not found'], 404);
        }

        return response()->json(['isRunning' => $schedule->is_running]);
    }

    public function item_add($schedule_id)
    {
        $item_id = ScheduleItem::insertGetId([
            'schedule_id' => $schedule_id,
        ]);
        return response()->json(["status" => "success", "message" => "item added", "id" => $item_id]);
    }

    public function item_update(Request $request, $item_id)
    {
        $form = new Form($request, 'schedule.schedule');
        $item = ScheduleItem::find($item_id);
        $user_id = Auth::Id();
        $wallets = Wallet::where('user_id', '=', $user_id)->get(['name', 'id']);

        $form->change('wallet', 'values', $wallets);
        $form->change('wallet', 'value', $item->wallet);
        $form->change('token_in', 'value', $item->token_in);
        $form->change('token_out', 'value', $item->token_out);
        $form->change('blockchain_in', 'value', $item->blockchain_in);
        $form->change('blockchain_out', 'value', $item->blockchain_out);
        $form->change('amount', 'value', $item->amount);
        $form->change('amount_usd', 'value', $item->amount_usd);
        $form->change('execute_at', 'value', $item->execute_at ? Carbon::parse($item->execute_at)->addHour()->format('Y-m-d H:i:s') : 'N/A');
        $form->change('operation', 'value', $item->operation);
        $form->change('operation_via', 'value', $item->operation_via);

        $blockchain_in = $form->get('blockchain_in');

        if ($blockchain_in) {
            $tokens = $blockchain_in->tokens->select(['name', 'id']);
            $form->change('token_in', 'values', $tokens);
            $form->change('token_out', 'values', $tokens);
        }

        $blockchains = Blockchain::get(['name', 'id']);

        $form->change('blockchain_in', 'values', $blockchains);
        $form->change('blockchain_out', 'values', $blockchains);

        $form->change('operation', 'values', [
            ['name' => 'swap', 'id' => 'swap'],
            ['name' => 'bridge', 'id' => 'bridge']
        ]);

        $operation = $form->get('operation');

        if ($operation) {
            switch ($operation) {
                case "swap":
                    $form->change('operation_via', 'values', [
                        ['name' => 'uniswap', 'id' => 'uniswap']
                    ]);
                    break;

                case "bridge":
                    $form->change('operation_via', 'values', [
                        ['name' => 'stargate', 'id' => 'stargate']
                    ]);
                    break;

                default:
                    $form->addFields(['message' => 'invalid operation please use bridge or swap']);
                    return $form->output();
            }
        }



        if ($form->validate()->isValid() && $form->save() && $item) {

            // List of fields to update
            $fields = [
                'wallet' => $form->get('wallet'),
                'blockchain_in' => $form->get('blockchain_in'),
                'blockchain_out' => $form->get('blockchain_out'),
                'token_in' => $form->get('token_in'),
                'token_out' => $form->get('token_out'),
                'amount' => $form->get('amount'),
                'amount_usd' => $form->get('amount_usd'),
                'execute_at' => $form->get('execute_at') ? Carbon::parse($form->get('execute_at'))->subHour() : null,
                'operation' => $form->get('operation'),
                'operation_via' => $form->get('operation_via'),
            ];

            // Prepare the data for update, skipping null or empty values
            $updateData = array_filter($fields, function ($value) {
                return $value !== null && $value !== '';
            });

            // Map the fields to their respective column names in the database
            $updateData = [
                'wallet_id' => $updateData['wallet'] ?? null,
                'blockchain_in_id' => $updateData['blockchain_in'] ?? null,
                'blockchain_out_id' => $updateData['blockchain_out'] ?? null,
                'token_in_id' => $updateData['token_in'] ?? null,
                'token_out_id' => $updateData['token_out'] ?? null,
                'amount' => $updateData['amount'] ?? null,
                'operation' => $updateData['operation'] ?? null,
                'operation_via' => $updateData['operation_via'] ?? null,
                'amount_usd' => $updateData['amount_usd'] ?? null,
                'execute_at' => $updateData['execute_at'] ?? null,
            ];

            // Remove any null values from the update array
            $updateData = array_filter($updateData, function ($value) {
                return $value !== null;
            });

            // Proceed with update if there are any valid fields
            if (count($updateData) > 0) {
                $item->update($updateData);
                $form->addFields(['status' => 'success', 'message' => 'Item updated successfully']);
            } else {
                $form->addFields(['status' => 'error', 'message' => 'No valid fields to update']);
            }
        }
        return $form->output();
    }

    public function item_delete($schedule_item_id)
    {
        $item = ScheduleItem::find($schedule_item_id);
        if ($item) {
            $item->delete();
        }
    }

    public function schedule_delete(Request $request, $schedule_id)
    {
        $schedule = Schedule::find($schedule_id);
        $schedule->delete();
        return ['status' => 'success', 'message' => 'schedule deleted successfully'];
    }

    public function schedule_update(Request $request, $schedule_id)
    {
        $schedule = Schedule::find($schedule_id);
        $name = $request->get('name');
        $schedule->update([
            'name' => $name,
        ]);
        return ['status' => 'success', 'message' => 'schedule updated successfully'];
    }

    public function consolidate_assets(Request $request, $wallet_id)
    {
        $wallet = Wallet::find($wallet_id);
        $chains = ['optimism', 'base', 'linea', 'arbitrum'];
        $wallet_address = $wallet->address;

        $balanceController = new BalanceController();

        foreach ($chains as $chain) {
            $balanceController->wallet_balance_update($wallet_address, $chain);
        }

        $schedule_items = [];
        $balances_array = [];
        $wallet_tokens = $wallet->wallet_tokens->get();


    }
}