<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\StationResource;
use App\Models\Station;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use App\Models\Section;

class StationApiController extends Controller
{

    public function index(Request $request)
    {
        $stations = Station::where('isactive', 'Y')->orderBy('name_en')->get();

        return response()->json([
            'success' => true,
            'code' => 'ST-S-0001',
            'message' => 'Get Station successfully',
            'data'    => StationResource::collection($stations),
        ], 200);
    }

    public function getStation(Request $request, $id)
    {
        $station = Station::where('isactive', 'Y')->whereId($id)->first();

        return response()->json([
            'success' => true,
            'code' => 'ST-S-0001',
            'message' => 'Station list retrieved successfully',
            'data'    => StationResource::collection([$station])[0],
        ], 200);
    }

    public function departure(Request $request)
    {
        $agent = $request->user();
        $group = $request->group;

        if ($group == 'Y') {

            $stations = Station::select('stations.*', 'sec.name as section_name', 'sec.name_th as section_name_th', 't.sort as tag_sort','st.sort as st_sort', 't.name as tag_name', 't.name_th as tag_name_th', 't.icon_1 as icon', 't.badge_text')
                ->distinct()
                ->join('routes as r', 'r.depart_station_id', '=', 'stations.id')
                ->join('sections as sec', 'sec.id', '=', 'stations.section_id')
                ->join('sub_routes as sr', 'sr.route_id', '=', 'r.id')
                ->join('station_tags as st', 'stations.id', '=', 'st.station_id')
                ->join('tags as t', 'st.tag_id', '=', 't.id')
                ->join('agent_sub_routes as asr', 'asr.sub_route_id', '=', 'sr.id')
                ->where('asr.agent_id', $agent->id)
                ->orderBy('t.sort', 'ASC')
                ->orderBy('st.sort', 'ASC')
                ->get();



            $data = [];

            if (sizeof($stations) == 0) {
                return response()->json([
                    'success' => true,
                    'code' => 'ST-E-1001',
                    'message' => 'Station not found',
                    'data'    => $data,
                ], 404);
            }


            foreach ($stations as $station) {
                if (!isset($data[$station->tag_name])) {
                    $data[$station->tag_name]['sections']['name'] = $station->tag_name;
                    $data[$station->tag_name]['sections']['name_th'] = $station->tag_name_th;
                    $data[$station->tag_name]['sections']['icon'] = $station->icon;
                    $data[$station->tag_name]['sections']['badge_text'] = $station->badge_text;
                }

                $data[$station->tag_name]['stations'][] = [
                    'id' => $station->id,
                    'name' => $station->name_en,
                    'name_th' => $station->name_th,
                    'piername' => $station->piername_en,
                    'piername_th' => $station->piername_th,
                    'nickname' => $station->nickname,
                    'type' => $station->type,
                    'st_sort'=>$station->st_sort
                ];
            }

            return response()->json([
                'success' => true,
                'code' => 'ST-S-0001',
                'message' => 'Station list retrieved successfully',
                'data'    => $data,
            ], 200);
        } else {
            $stations = Station::select('stations.*', 'sec.name as section_name', 'sec.name_th as section_name_th')
                ->distinct()
                ->join('routes as r', 'r.depart_station_id', '=', 'stations.id')
                ->join('sections as sec', 'sec.id', '=', 'stations.section_id')
                ->join('sub_routes as sr', 'sr.route_id', '=', 'r.id')
                ->join('agent_sub_routes as asr', 'asr.sub_route_id', '=', 'sr.id')
                ->where('asr.agent_id', $agent->id)
                ->orderBy('stations.sort', 'ASC')
                ->get();

            $data = [];

            if (sizeof($stations) == 0) {
                return response()->json([
                    'success' => true,
                    'code' => 'ST-E-1001',
                    'message' => 'Station not found',
                    'data'    => $data,
                ], 404);
            }

            return response()->json([
                'success' => true,
                'code' => 'ST-S-0001',
                'message' => 'Station list retrieved successfully',
                'data'    => StationResource::collection($stations),
            ], 200);
        }
    }

    public function destination(Request $request)
    {
        $agent = $request->user();

        if (empty($request->depart_station)) {
            return response()->json(['message' => 'depart_station is required'], 401);
        }
        $depart_station_id = $request->depart_station;
        $group = $request->group;

        if ($group == 'Y') {
            $stations = Station::select('stations.*', 'sec.name as section_name', 'sec.name_th as section_name_th', 'st.sort as st_sort','t.sort as tag_sort', 't.name as tag_name', 't.name_th as tag_name_th', 't.icon_1 as icon', 't.badge_text')
                ->distinct()
                ->join('routes as r', 'r.dest_station_id', '=', 'stations.id')
                ->join('sections as sec', 'sec.id', '=', 'stations.section_id')
                ->join('sub_routes as sr', 'sr.route_id', '=', 'r.id')
                ->join('station_tags as st', 'stations.id', '=', 'st.station_id')
                ->join('tags as t', 'st.tag_id', '=', 't.id')
                ->join('agent_sub_routes as asr', 'asr.sub_route_id', '=', 'sr.id')
                ->where('asr.agent_id', $agent->id)
                ->where('r.depart_station_id', $depart_station_id)
                ->orderBy('t.sort', 'ASC')
                ->orderBy('st.sort', 'ASC')
                ->get();

            $data = [];

            if (sizeof($stations) == 0) {
                return response()->json([
                    'success' => true,
                    'code' => 'ST-E-1001',
                    'message' => 'Station not found',
                    'data'    => $data,
                ], 404);
            }


            foreach ($stations as $station) {
                if (!isset($data[$station->tag_name])) {
                    $data[$station->tag_name]['sections']['name'] = $station->tag_name;
                    $data[$station->tag_name]['sections']['name_th'] = $station->tag_name_th;
                    $data[$station->tag_name]['sections']['icon'] = $station->icon;
                    $data[$station->tag_name]['sections']['badge_text'] = $station->badge_text;
                }

                $data[$station->tag_name]['stations'][] = [
                    'id' => $station->id,
                    'name' => $station->name_en,
                    'name_th' => $station->name_th,
                    'piername' => $station->piername_en,
                    'piername_th' => $station->piername_th,
                    'nickname' => $station->nickname,
                    'type' => $station->type
                ];
            }

            return response()->json([
                'success' => true,
                'data'    => $data,
                'code' => 'ST-S-0001',
                'msg' => 'Station list retrieved successfully',
                'depart_station' => $depart_station_id
            ], 200);
        } else {
            $stations = Station::select('stations.*', 'sec.name as section_name', 'sec.name_th as section_name_th')
                ->distinct()
                ->join('routes as r', 'r.dest_station_id', '=', 'stations.id')
                ->join('sections as sec', 'sec.id', '=', 'stations.section_id')
                ->join('sub_routes as sr', 'sr.route_id', '=', 'r.id')
                ->join('agent_sub_routes as asr', 'asr.sub_route_id', '=', 'sr.id')
                ->where('asr.agent_id', $agent->id)
                ->where('r.depart_station_id', $depart_station_id)
                ->orderBy('stations.sort', 'ASC')
                ->get();

            if (sizeof($stations) == 0) {
                return response()->json([
                    'success' => true,
                    'code' => 'ST-E-1001',
                    'msg' => 'Station not found',
                    'data'    => [],
                ], 404);
            }

            return response()->json([
                'success' => true,
                'code' => 'ST-S-0001',
                'msg' => 'Station list retrieved successfully',
                'data'    => StationResource::collection($stations),
                'depart_station' => $depart_station_id
            ], 200);
        }
    }
}
