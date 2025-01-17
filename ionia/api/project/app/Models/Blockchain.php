<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Model;
use App\Http\Traits\Uuid;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Blockchain extends Model
{
    use Uuid;

    protected $fillable = [
        'id',
        'name',
        'node_url',
    ];

    public function tokens():HasMany
    {
        return $this->HasMany(Token::class);
    }
}