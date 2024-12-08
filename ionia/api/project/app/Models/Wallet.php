<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Http\Traits\Uuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Wallet extends Model
{
    use Uuid;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id',
        'name',
        'address',
        'user_id',
        'private_key',
        'created_at',
    ];

    public function user():BelongsTo
    {
        return $this->belongsTo(User::class);
    }

}
