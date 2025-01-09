<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Http\Traits\Uuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalletToken extends Model
{
    use Uuid;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'amount',
        'wallet_id',
        'token_id',
        'updated_at',
        'amount_usd'
    ];

    public function user():BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function token():BelongsTo
    {
        return $this->belongsTo(Token::class);
    }

}
