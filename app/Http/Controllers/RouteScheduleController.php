<?php

namespace App\Http\Controllers;

use App\Helpers\CalendarHelper;
use App\Helpers\UtilHelper;
use App\Models\Route;
use App\Models\RouteSchedule;
use App\Models\RouteScheduleDaily;
use App\Models\SubRoute;
use App\Models\Template;
use App\Models\TemplateLine;
use App\Services\RouteScheduleService;
use App\Services\RouteService;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class RouteScheduleController extends Controller
{
    protected $routeService;
    protected $routeScheduleService;

    public function __construct(RouteService $routeService, RouteScheduleService $routeScheduleService)
    {
        $this->routeService = $routeService;
        $this->routeScheduleService = $routeScheduleService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $title = 'Route Schedule';

        $depart_station_id = request()->depart_station_id;
        $dest_station_id = request()->dest_station_id;
        $hasFilter = filled($depart_station_id) || filled($dest_station_id);

        $subRoutes = collect();

        if ($hasFilter) {
            $subRoutesQuery = SubRoute::query()
                ->select('sub_routes.id', 'sub_routes.route_id', 'sub_routes.depart_time', 'sub_routes.arrival_time')
                ->join('routes', 'sub_routes.route_id', '=', 'routes.id')
                ->join('stations as depart', 'routes.depart_station_id', '=', 'depart.id')
                ->whereExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('route_schedules')
                        ->whereColumn('route_schedules.sub_route_id', 'sub_routes.id');
                })
                ->with([
                    'route:id,depart_station_id,dest_station_id',
                    'route.departStation:id,name_en,name_th,piername_en,piername_th,nickname,type',
                    'route.destStation:id,name_en,name_th,piername_en,piername_th,nickname,type',
                    'lastSchedule.createdBy:id,name',
                ])
                ->orderBy('depart.name_en')
                ->orderBy('sub_routes.depart_time');

            if (filled($depart_station_id) && $depart_station_id !== 'all') {
                $subRoutesQuery->where('routes.depart_station_id', $depart_station_id);
            }

            if (filled($dest_station_id) && $dest_station_id !== 'all') {
                $subRoutesQuery->where('routes.dest_station_id', $dest_station_id);
            }

            $subRoutes = $subRoutesQuery->get();
        }

        return view('pages.route-schedule.index', compact(
            'title',
            'subRoutes',
            'depart_station_id',
            'dest_station_id',
            'hasFilter'
        ));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $templates = Template::with(['templateLines'])->get();

        $title = 'Create Route Schedule';
        return view('pages.route-schedule.create', [
            'title' => $title,
            'breadcrumbs' => [
                'All Route Schedule' => route('routeSchedule.index'),
                'Create Route Schedule' => ''
            ],
            'templates' => $templates
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //dd($request->all());
        $subRouteIds = $request->sub_route_ids;
        if (empty($subRouteIds)) {
            return redirect()->route('routeSchedule.create');
        }
        $startDate = UtilHelper::dmYToYmd($request->startdate);
        $enddate = UtilHelper::dmYToYmd($request->enddate);
        $dayOfWeeks = $request->days;
        $isopen = $request->isopen;
        $templateIds = $request->template_ids;

        if (!empty($templateIds) && count($templateIds) > 0) {
            $subRouteIds = TemplateLine::whereIn('template_id', $templateIds)
                ->distinct()
                ->pluck('sub_route_id')
                ->toArray();
        }

        DB::transaction(function () use ($subRouteIds, $startDate, $enddate, $dayOfWeeks, $isopen) {
            $insertData = [];
            $now = now();

            foreach ($subRouteIds as $subRouteId) {
                $insertData[] = [
                    'id' => (string) Str::uuid(),
                    'isopen' => $isopen,
                    'day_of_week' => json_encode($dayOfWeeks),
                    'startdate' => $startDate,
                    'enddate' => $enddate,
                    'sub_route_id' => $subRouteId,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'created_by' => auth()->user()->id,
                    'updated_by' => auth()->user()->id,
                ];

                // แบ่ง batch ละ 1000 แถว
                if (count($insertData) >= 1000) {
                    RouteSchedule::insert($insertData);
                    $insertData = [];
                }
            }

            // เศษสุดท้าย
            if (!empty($insertData)) {
                RouteSchedule::insert($insertData);
            }
        });

        $this->routeScheduleService->dailyProcess($startDate, $enddate, $dayOfWeeks, $isopen, $subRouteIds);

        // เคลียร์ cache
        $this->clearRouteScheduleCache();

        session()->flash('success', __('messages.saved'));
        return redirect()->route('routeSchedule.index');
    }

    public function processing($id) {}

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $schedule = RouteSchedule::with([
            'createdBy',
            'updatedBy',
            'subRoute.route.departStation',
            'subRoute.route.destStation',
        ])->findOrFail($id);

        $subRoute = $schedule->subRoute;

        $history = RouteSchedule::with(['createdBy'])
            ->where('sub_route_id', $schedule->sub_route_id)
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        $dailyOpenCount = RouteScheduleDaily::where('route_schedule_id', $schedule->id)
            ->where('isopen', 'Y')
            ->count();

        $dailyCloseCount = RouteScheduleDaily::where('route_schedule_id', $schedule->id)
            ->where('isopen', 'N')
            ->count();

        $dayLabels = [
            'MON' => 'Mon',
            'TUE' => 'Tue',
            'WED' => 'Wed',
            'THU' => 'Thu',
            'FRI' => 'Fri',
            'SAT' => 'Sat',
            'SUN' => 'Sun',
        ];

        return view('pages.route-schedule.show', [
            'title' => 'Route Schedule Detail',
            'schedule' => $schedule,
            'subRoute' => $subRoute,
            'history' => $history,
            'dailyOpenCount' => $dailyOpenCount,
            'dailyCloseCount' => $dailyCloseCount,
            'dayLabels' => $dayLabels,
            'breadcrumbs' => [
                'All Route Schedule' => route('routeSchedule.index'),
                'Detail' => '',
            ],
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        RouteScheduleDaily::where('route_schedule_id', $id)->delete();
        RouteSchedule::whereId($id)->delete();

        // เคลียร์ cache
        $this->clearRouteScheduleCache();

        session()->flash('success', __('messages.deleted'));
        return redirect()->route('routeSchedule.index');
    }


    public function calendar($subRouteId)
    {

        $months = [];
        $start = Carbon::now()->subMonths(2)->startOfMonth(); // 2 เดือนก่อน
        $end = Carbon::now()->addMonths(10)->startOfMonth();  // 10 เดือนข้างหน้า

        while ($start <= $end) {
            $months[] = $start->format('Y-m-01'); // หรือ 'Y-m-d' ถ้าอยากได้วันเต็ม
            $start->addMonth();
        }

        $subRoute = SubRoute::whereId($subRouteId)->with(['route'])->first();
        //dd($subRoute);
        $dailyItems = RouteScheduleDaily::where('sub_route_id', $subRouteId)
            ->where('isopen', 'Y')
            ->orderBy('date', 'ASC')
            ->orderBy('created_at', 'DESC') // เอาอันใหม่สุดในวันที่ซ้ำ
            ->get()
            ->unique('date') // เก็บเฉพาะรายการแรกที่เจอของแต่ละ date
            ->pluck('date')
            ->map(function ($date) {
                return Carbon::parse($date)->format('Y-m-d');
            })
            ->toArray();

        //dd($dailyItems);

        //dd(CalendarHelper::getMonthCalendar('2025-06-01'));
        return view('pages.route-schedule.calendar', [
            'months' => $months,
            'dailyItems' => $dailyItems,
            'subRoute' => $subRoute,
            'breadcrumbs' => [
                'All Route Schedule' => route('routeSchedule.index'),
                'View by Calendar' => ''
            ]
        ]);
    }


    public function dailyStore(Request $request, $id)
    {
        $request->validate([
            'startdate' => 'required|string',
            'enddate' => 'required|string',
        ]);

        $ids = [];
        array_push($ids, $id);

        // dd($request->all());

        $this->routeScheduleService->dailyProcess($request->startdate, $request->enddate, [], $request->isopen, $ids);

        // เคลียร์ cache
        $this->clearRouteScheduleCache();

        session()->flash('success', __('messages.saved'));
        return redirect()->route('routeSchedule.calendar', ['subRoute' => $id]);
    }

    /**
     * Delete all route schedules and related daily records.
     */
    public function resetAll(Request $request)
    {
        $request->validate([
            'confirm_text' => 'required|in:RESET',
        ]);

        try {
            DB::transaction(function () {
                DB::table('route_schedule_dailies')->delete();
                DB::table('route_schedules')->delete();
            });

            $this->clearRouteScheduleCache();

            session()->flash('success', 'All route schedules and related data have been deleted.');
        } catch (\Throwable $e) {
            session()->flash('error', 'Failed to reset route schedules: ' . $e->getMessage());
        }

        return redirect()->route('routeSchedule.index');
    }

    /**
     * เคลียร์ cache ของ route schedule index
     */
    private function clearRouteScheduleCache()
    {
        // ดึง list ของ cache keys ที่เก็บไว้
        $cacheListKey = 'route_schedule_cache_keys';
        $cacheKeys = Cache::get($cacheListKey, []);

        // ลบ cache แต่ละตัว
        foreach ($cacheKeys as $key) {
            Cache::forget($key);
        }

        // ลบ list
        Cache::forget($cacheListKey);
    }
}
