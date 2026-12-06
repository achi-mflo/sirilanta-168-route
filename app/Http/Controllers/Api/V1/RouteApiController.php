<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\RoutePriceHelper;
use App\Http\Controllers\Controller;
use App\Models\AgentSubRoute;
use App\Models\Route;
use App\Models\SubRoute;
use App\Services\RouteService;
use Illuminate\Http\Request;
use App\Http\Resources\StationResource;
use App\Services\AgentService;
use Carbon\Carbon;


class RouteApiController extends Controller
{
    public function index(Request $request)
    {
        $agent = $request->user();

        //check broker or agent
        /*
        $isDiscountByBroker = false;
        $salesPartnerApi = $agent->salesPartnerApi;
        if ($salesPartnerApi) {
            $isDiscountByBroker = true;
        }
            */

        $departStationId = $request->depart_station;  // ค่าจาก request
        $destStationId = $request->dest_station;      // ค่าจาก request
        $departdate = $request->departdate;

        if (!$departdate) {
            $departdate = Carbon::now()->format('Y-m-d');
        }

        $agentSubRoutesQuery = AgentSubRoute::with([
            'subRoute.route.departStation',
            'subRoute.route.destStation'
        ])
            ->where('agent_id', $agent->id);

        //Check close time (only if close_time is not null)
        if ($departdate == Carbon::now()->format('Y-m-d')) {
            $agentSubRoutesQuery->whereHas('subRoute', function ($query) {
                $query->where(function ($q) {
                    $q->where('close_time', '>=', Carbon::now())
                        ->orWhereNull('close_time');
                });
            });
        }

        // Filter depart station
        if (!empty($departStationId)) {
            $agentSubRoutesQuery->whereHas('subRoute.route', function ($query) use ($departStationId) {
                $query->where('depart_station_id', $departStationId);
            });
        }

        // Filter destination station
        if (!empty($destStationId)) {
            $agentSubRoutesQuery->whereHas('subRoute.route', function ($query) use ($destStationId) {
                $query->where('dest_station_id', $destStationId);
            });
        }

        $agentSubRoutes = $agentSubRoutesQuery
            ->join('sub_routes', 'agent_sub_routes.sub_route_id', '=', 'sub_routes.id')
            ->orderBy('sub_routes.depart_time', 'asc')
            ->select('agent_sub_routes.*')
            ->get();


        $data = [];

        $agentService = new AgentService($agent->id);
        $routeService = new RouteService();

        foreach ($agentSubRoutes as $agentSubRoute) {

            $subRoute = $agentSubRoute->subRoute;
            //check schedule
            if ($routeService->checkAvaliable($subRoute->id, $departdate) == false) {
                continue;
            }

            $route = $subRoute->route;
            $departStation = $route->departStation;
            $destStation = $route->destStation;

            $seatamt = $agentService->getRouteSeat($subRoute->id, $departdate);
            if ($seatamt <= 0) {
                continue;
            }

            $prices = RoutePriceHelper::agentSubRouteTicketPrice($agentSubRoute->id);

            $icons = [];
            if (!empty($subRoute->icon_set) && is_array($subRoute->icon_set)) {
                foreach ($subRoute->icon_set as $icon) {
                    $icons[] = asset('images/icon-route/ico-' . $icon . '.png');
                }
            }

            //route time
            if (Carbon::parse($departdate)->isToday()) {
                $nowTime = Carbon::now()->addMinutes(30);
                $departTime = Carbon::parse($subRoute->depart_time);

                if ($departTime->lessThan($nowTime)) {
                    continue;
                }
            }


            $data[] = [
                'id' => $subRoute->id,
                'departure_time' => Carbon::parse($subRoute->depart_time)->format('H:i'),
                'arrival_time' => Carbon::parse($subRoute->arrival_time)->format('H:i'),
                'departure_timezone' => $subRoute->origin_timezone,
                'arrival_timezone' => $subRoute->destination_timezone,
                'boat_type' => $subRoute->boat_type,
                'seatamt' => $seatamt,
                'description' => $subRoute->description,
                'description_2' => $subRoute->description2,
                'departure_station' => StationResource::collection([$departStation])[0],
                'destination_station' => StationResource::collection([$destStation])[0],
                'prices' => $prices,
                'icons' => $icons
            ];
        }

        if (sizeof($data) == 0) {
            return response()->json([
                'success' => true,
                'data'    => $data,
                'code' => 'RT-E-1001',
                'message' => 'Route not found',
                'params' => [
                    'depart_station' => $departStationId,
                    'dest_station' => $destStationId,
                    'departdate' => $departdate
                ]
            ], 404);
        }

        return response()->json([
            'success' => true,
            'code' => 'RT-S-0001',
            'message' => 'Route list retrieved successfully',
            'params' => [
                'depart_station' => $departStationId,
                'dest_station' => $destStationId,
                'departdate' => $departdate
            ],
            'data'    => $data,

        ], 200);
    }


    public function getRoute(Request $request, $subRouteId)
    {
        $agent = $request->user();
        $subRoute = SubRoute::whereId($subRouteId)->with(['route.departStation', 'route.destStation'])->first();

        $agentSubRoute = AgentSubRoute::where('agent_id', $agent->id)->where('sub_route_id', $subRouteId)->first();

        if (!$subRoute || !$agentSubRoute || !$subRoute->route) {
            return response()->json([
                'success' => false,
                'code' => 'RT-E-1001',
                'message' => 'Route not found',
            ], 404);
        }

        $prices = RoutePriceHelper::agentSubRouteTicketPrice($agentSubRoute->id);
        $data = [
            'id' => $subRoute->id,
            'departure_time' => Carbon::parse($subRoute->depart_time)->format('H:i'),
            'arrival_time' => Carbon::parse($subRoute->arrival_time)->format('H:i'),
            'departure_timezone' => $subRoute->origin_timezone,
            'arrival_timezone' => $subRoute->destination_timezone,
            'boat_type' => $subRoute->boat_type,
            'seatamt' => $subRoute->seatamt,
            'departure_station' => StationResource::collection([$subRoute->route->departStation])[0],
            'destination_station' => StationResource::collection([$subRoute->route->destStation])[0],
            'prices' => $prices,
            'description' => $subRoute->description,
            'description_2' => $subRoute->description2,
        ];

        return response()->json([
            'success' => true,
            'data'    => $data,
            'code' => 'RT-S-0001',
            'message' => 'Route list retrieved successfully',
        ], 200);
    }

    public function fetchDailyLowestFerryPrice(Request $request)
    {
        $agent = $request->user();

        $departStationId = $request->depart_station;  // ค่าจาก request
        $destStationId = $request->dest_station;      // ค่าจาก request
        $departdate = $request->departdate;
    }
}
