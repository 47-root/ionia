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
        'token_in',
        'token_out',
        'blockchain_in',
        'blockchain_out',
        'operation',
        'operation_via',
        'execute_at',
        'executed_at',
        'status'
    ];
    public function scheudle():BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }
}