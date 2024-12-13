<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Model;
use App\Http\Traits\Uuid;
class Blockchain extends Model
{
    use Uuid;

    protected $fillable = [
        'id',
        'name',
        'node_url',
    ];
}