<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Model;
use App\Http\Traits\Uuid;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Schedule extends Model
{
    use Uuid;

    protected $fillable = [
        'name',
        'user_id',
        'is_running',
        'created_at',
        'updated_at'
    ];
    public function schedule_items():HasMany
    {
        return $this->HasMany(ScheduleItem::class);
    }
}