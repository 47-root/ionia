<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Model;
use App\Http\Traits\Uuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ScheduleItem extends Model
{
    use Uuid;

    protected $fillable = [
        'id',
        'schedule_id',
        'wallet_id',
        'amount',
        'amount_usd',
        'token_in_id',
        'token_out_id',
        'blockchain_in_id',
        'blockchain_out_id',
        'operation',
        'operation_via',
        'execute_at',
        'executed_at',
        'status',
        'job_id'
    ];
    public function scheudle(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }
    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }

    public function token_in()
    {
        return $this->belongsTo(Token::class);
    }

    public function token_out()
    {
        return $this->belongsTo(Token::class);
    }

    public function blockchain_in()
    {
        return $this->belongsTo(Blockchain::class);
    }

    public function blockchain_out()
    {
        return $this->belongsTo(Blockchain::class);
    }

}