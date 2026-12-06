<?php

namespace App\Services;

use App\Models\RouteSchedule;
use App\Models\RouteScheduleDaily;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class RouteScheduleService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }


    public function dailyProcess($startDate, $endDate, $dayOfWeeks, $isopen, $subRouteIds)
    {
        if (empty($dayOfWeeks)) {
            $dayOfWeeks = ['MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT', 'SUN'];
        }

        $startDate = Carbon::parse($startDate);
        $endDate = Carbon::parse($endDate);

        $dayMap = [
            'MON' => 1,
            'TUE' => 2,
            'WED' => 3,
            'THU' => 4,
            'FRI' => 5,
            'SAT' => 6,
            'SUN' => 7,
        ];

        $allowedDays = collect($dayOfWeeks)->map(fn($day) => $dayMap[$day])->toArray();

        $now = now();

        // เตรียมวันทั้งหมดที่ต้องใช้
        $dates = [];
        $currentDate = $startDate->copy();
        while ($currentDate <= $endDate) {
            if (in_array($currentDate->dayOfWeekIso, $allowedDays)) {
                $dates[] = $currentDate->format('Y-m-d');
            }
            $currentDate->addDay();
        }

        // แนะนำให้ใช้ transaction ครอบ
        DB::transaction(function () use ($dates, $subRouteIds, $isopen, $now) {
            // ลบทีละ batch ป้องกัน whereIn ใหญ่เกิน
            collect($dates)->chunk(500)->each(function ($dateChunk) use ($subRouteIds) {
                RouteScheduleDaily::whereIn('date', $dateChunk)
                    ->whereIn('sub_route_id', $subRouteIds)
                    ->delete();
            });

            // insert ทีละ batch
            foreach ($dates as $date) {
                $batch = [];
                foreach ($subRouteIds as $subRouteId) {
                    $batch[] = [
                        'id' => (string) Str::uuid(),
                        'sub_route_id' => $subRouteId,
                        'date' => $date,
                        'isopen' => $isopen,
                        'created_at' => $now,
                        'updated_at' => $now,
                        //'created_by' => auth()->user()->id,
                        //'updated_by' => auth()->user()->id,
                    ];

                    if (count($batch) >= 1000) { // insert ทีละ 1000 แถว
                        RouteScheduleDaily::insert($batch);
                        $batch = [];
                    }
                }

                // เศษที่เหลือ
                if (!empty($batch)) {
                    RouteScheduleDaily::insert($batch);
                }
            }
        });
    }
}
