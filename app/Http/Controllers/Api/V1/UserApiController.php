<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserApiController extends Controller
{
    public function show(Request $request, $id)
    {
        $agent = $request->user();

        $user = User::with([
            'agent',
            'station',
            'salesPartner.agentAccount',
            'salesPartner.brokerPoint',
            'salesPartner.agentApi',
        ])->find($id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'code' => 'US-E-1001',
                'message' => 'User not found',
            ], 404);
        }

        $belongsToAgent = (string) $user->agent_id === (string) $agent->id
            || (string) ($user->salesPartner?->agent_id) === (string) $agent->id;

        if (!$belongsToAgent) {
            return response()->json([
                'success' => false,
                'code' => 'US-E-1001',
                'message' => 'User not found',
            ], 404);
        }

        $salesPartner = $user->salesPartner;
        $agentAccount = $salesPartner?->agentAccount;
        $brokerPoint = $salesPartner?->brokerPoint;
        $userAgent = $user->agent ?? $salesPartner?->agent;

        $data = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'station_id' => $user->station_id,
            'agent_id' => $user->agent_id,
            'sales_partner_id' => $user->sales_partner_id,
            'agent' => $userAgent ? [
                'id' => $userAgent->id,
                'name' => $userAgent->name,
                'code' => $userAgent->code,
                'type' => $userAgent->type,
                'site_url' => $userAgent->site_url,
                'isactive' => $userAgent->isactive,
            ] : null,
            'sales_partner' => $salesPartner ? [
                'id' => $salesPartner->id,
                'name' => $salesPartner->name,
                'code' => $salesPartner->code,
                'type' => $salesPartner->type,
                'isactive' => $salesPartner->isactive,
                'agent_id' => $salesPartner->agent_id,
                'agent_account' => $agentAccount ? [
                    'id' => $agentAccount->id,
                    'type' => $agentAccount->type,
                    'wallet_balance' => $agentAccount->wallet_balance,
                    'credit_balance' => $agentAccount->credit_balance,
                    'credit_limit' => $agentAccount->credit_limit,
                ] : null,
                'broker_point' => $brokerPoint ? [
                    'id' => $brokerPoint->id,
                    'balance' => $brokerPoint->balance,
                ] : null,
            ] : null,
            'station' => $user->station ? [
                'id' => $user->station->id,
                'name_en' => $user->station->name_en,
                'name_th' => $user->station->name_th,
                'nickname' => $user->station->nickname,
            ] : null,
        ];

        return response()->json([
            'success' => true,
            'code' => 'US-S-0001',
            'message' => 'User retrieved successfully',
            'data' => $data,
        ], 200);
    }
}
