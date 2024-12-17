<?php

namespace App\Http\Controllers;
use App\Models\Schedule;
use App\Models\ScheduleItem;
use App\Helpers\Form;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
class ScheduleController extends Controller

{

    public function create(Request $request)
    {
        $user_id = Auth::id();
        $name = $request->get('name');
        $schedule_id = Schedule::insertGetId([
            'user_id' => $user_id,
            'name' => $name ?? ('Schedule'. " " . Carbon::now()),
            'created_at' => Carbon::now()
        ]);
        return ['schedule created successfully',$schedule_id];
    }
    public function list(Request $request)
    {
        $user_id = Auth::id();
        $schedules = Schedule::where('user_id',"=",$user_id)->get();
        return $schedules;
    }
    public function get(Request $reuqest, $schedule_id)
    {
        $user_id = Auth::id();
        $schedule = Schedule::where('user_id',"=",$user_id)->first();
        $schedule_items = $schedule->schedule_items;
        return ['schedule' => $schedule, 'schedule_items' => $schedule_items];
    }

    public function add_items(Request $request)
    {
        $form = new Form($request, 'schedule.schedule');
    }

}