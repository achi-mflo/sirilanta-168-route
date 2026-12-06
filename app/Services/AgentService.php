<?php

namespace App\Services;

use App\Models\SubRoute;
use Illuminate\Support\Facades\DB;

class AgentService
{
    public $AgentId;
    /**
     * Create a new class instance.
     */
    public function __construct($agentId)
    {
        $this->AgentId = $agentId;
    }

    public function getRouteSeat($subRouteId, $travelDate)
    {
        $subRoute = SubRoute::whereId($subRouteId)->first();

        if (!$subRoute) {
            return 0;
        }

        $useSeat = DB::table('bookings as b')
            ->join('booking_sub_routes as bsr', 'b.id', '=', 'bsr.booking_id')
            ->where('bsr.sub_route_id', $subRoute->id)
            ->where('b.agent_id', $this->AgentId)
            ->where('b.status', '!=', 'VO')
            ->whereDate('bsr.traveldate', $travelDate)
            ->count('bsr.id');

        $maxSeat = $subRoute->seatamt;

        return $maxSeat - $useSeat;
    }


    public function getNettPrice($regularPrice,$agentId,$totalPassenger=1){
        if($agentId == '01990fa3-a4de-731f-9ae4-45e6f1bc6a11'){
            $defaultServicePrice = 50;

            $_regularPrice = $regularPrice/$totalPassenger;

            if($_regularPrice >= 1000){
                $defaultServicePrice = (($_regularPrice)*0.05);
            }

            $defaultServicePrice = $defaultServicePrice*$totalPassenger;

            $vat = $defaultServicePrice*0.07;

            $total = $regularPrice-($defaultServicePrice)-($vat);
            $transferFee = $total*0.001;

            return $total-$transferFee;
        }

        return $regularPrice;

    }
}
