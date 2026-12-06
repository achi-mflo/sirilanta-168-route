<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use Illuminate\Http\Request;

class AgentApiController extends Controller
{
    public function info(Request $request)
    {
        $agent = $request->user();

        $data = [
            'id' => $agent->id,
            'name' => $agent->name,
        ];

        if ($request->filled('public_key')) {
            $ApiAgent = Agent::where('public_key', $request->public_key)->first();

            if (!$ApiAgent) {
                return response()->json([
                    'success' => false,
                    'message' => 'Agent not found',
                ], 404);
            }

            $data['api_agent'] = [
                'id' => $ApiAgent->id,
                'name' => $ApiAgent->name,
                'api_key' => $ApiAgent->api_key,
            ];
        }

        return response()->json($data, 200);
    }
}
