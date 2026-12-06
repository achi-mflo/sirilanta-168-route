<?php

namespace App\View\Components\route;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use App\Services\RouteService;

class SelectionDestStation extends Component
{
    protected $routeService;
    public $departStationId;

    public function __construct(RouteService $routeService, $departStationId = null)
    {
        $this->routeService = $routeService;
        $this->departStationId = $departStationId;
    }


    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        $destStations = $this->routeService->avalDestStation($this->departStationId);
        return view('components.route.selection-dest-station', compact('destStations'));
    }
}
