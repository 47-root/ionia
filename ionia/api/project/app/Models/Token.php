<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Http\Traits\Uuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Token extends Model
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
        'blockchain_id',
        'created_at',
        'conversion',
    ];

    public function blockchain():BelongsTo
    {
        return $this->belongsTo(Blockchain::class);
    }

}
