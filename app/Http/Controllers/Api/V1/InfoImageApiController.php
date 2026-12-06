<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\InfoImage;
use Illuminate\Http\Request;

class InfoImageApiController extends Controller
{
    //

    public function routeMap(Request $request)
    {
        $infoImages = InfoImage::where('type', 'route_map')->get();

        $data = [];
        foreach ($infoImages as $infoImage) {
            $data[] = [
                'id' => $infoImage->id,
                'name' => $infoImage->name,
                'image_path' => env('AWS_URL').'/'.$infoImage->image_path,
            ];
        }
        return response()->json([
            'success' => true,
            'data' => $data,
        ], 200);
    }

    public function timeTable(Request $request)
    {
        $infoImages = InfoImage::where('type', 'time_table')->get();
        $data = [];
        foreach ($infoImages as $infoImage) {
            $data[] = [
                'id' => $infoImage->id,
                'name' => $infoImage->name,
                'image_path' => env('AWS_URL').'/'.$infoImage->image_path,
            ];
        }
        return response()->json([
            'success' => true,
            'data' => $data,
        ], 200);
    }
}
