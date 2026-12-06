<?php

namespace App\Helpers;

use App\Models\AgentSubRoute;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RoutePriceHelper
{
    public static function agentSubRouteTicketPrice($agentSubRouteId)
    {
        $item = AgentSubRoute::whereId($agentSubRouteId)->with(['subRoute'])->first();

        if (empty($item) || empty($item->subRoute)) {
            return [
                'regular_subtotal' => 0,
                'child_subtotal' => 0,
                'infant_subtotal' => 0,
                'regular_discount' => 0,
                'child_discount' => 0,
                'infant_discount' => 0,
                'regular' => 0,
                'child' => 0,
                'infant' => 0,
            ];
        }

        $costRegular = RoutePriceHelper::calculateCostPrice($item->subRoute->price, $item->discount_type, $item->discount_regular_price);
        $costChild = RoutePriceHelper::calculateCostPrice($item->subRoute->child_price, $item->discount_type, $item->discount_child_price);
        $costInfant = RoutePriceHelper::calculateCostPrice($item->subRoute->infant_price, $item->discount_type, $item->discount_infant_price);

        $regular = $costRegular + $item->price;
        $child = $costChild + $item->child_price;
        $infant = $costInfant + $item->infant_price;

        return [
            'regular_subtotal' => $item->subRoute->price,
            'child_subtotal' => $item->subRoute->child_price,
            'infant_subtotal' => $item->subRoute->infant_price,

            'regular_discount' => $item->subRoute->price - $costRegular,
            'child_discount' => $item->subRoute->child_price - $costChild,
            'infant_discount' => $item->subRoute->infant_price - $costInfant,
            'regular' => $regular,
            'child' => $child,
            'infant' => $infant
        ];
    }


    public static function calculateCostPrice($price = 0, $discountType = 'percent', $discountValue = 0)
    {
        if (empty($discountValue)) {
            return $price;
        }

        if ($discountType == 'percent') {
            $price = $price - ($price * ($discountValue / 100));
        } else {
            $price = $price - $discountValue;
        }

        return $price;
    }
}
