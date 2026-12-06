<?php

namespace App\Helpers;

use App\Models\Sequencenumber;
use Carbon\Carbon;

//https://medium.com/@icecslox/laravel-5-4-%E0%B8%AA%E0%B8%A3%E0%B9%89%E0%B8%B2%E0%B8%87-helper-%E0%B9%84%E0%B8%A7%E0%B9%89%E0%B9%83%E0%B8%8A%E0%B9%89%E0%B8%87%E0%B8%B2%E0%B8%99-52f93ee1805a
class SequenceNumberHelper
{
    public static function getDocumentno($type, $agentId = null)
    {
        $sequence = Sequencenumber::where("type", $type);

        if (!in_array($type, ['booking', 'payment'])) {
            $sequence = $sequence->where('agent_id', $agentId);
        }

        $sequence = $sequence->first();
        $newSequenceNumber = '0000000000';

        if (!$sequence) {
            return $newSequenceNumber;
        }

        $prefix = $sequence->prefix;
        $dateformat = $sequence->dateformat;
        $currentNumber = $sequence->running;
        $runningDigit = $sequence->running_digit;

        if (!empty($dateformat)) {
            $dateByFormat = Carbon::now()->format($dateformat);

            if ($dateByFormat != $sequence->updated_at->format($dateformat)) {
                $currentNumber = 0;
                $sequence->running = 0;
                $sequence->save();
            }

            $prefix .= $dateByFormat;
        }

        $nextNumber = $currentNumber + 1;
        $newSequenceNumber = $prefix . str_pad($nextNumber, $runningDigit, "0", STR_PAD_LEFT);

        // Update the sequence number in the database
        $sequence->update(['running' => $nextNumber]);

        return $newSequenceNumber;
    }
}
