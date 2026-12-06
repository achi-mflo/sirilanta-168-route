<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\AgentSubRoute;
use App\Models\Sequencenumber;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;


class AgentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
        $agents = Agent::with(['activeAgentSubRoutes'])->where('type', 'API')->get();

        return view('pages.agent.index', [
            'title' => 'API Management',
            'agents' => $agents,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('pages.agent.create', [
            'title' => 'Create Agent',
            'breadcrumbs' => [
                'All Api' => route('agent.index'),
                'Create Api' => '',
            ],
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // dd($request);
        $request->validate([
            'name' => 'required|string',
            'code' => 'required|string',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048', // สูงสุด 2MB
        ]);

        $agent = Agent::create($request->all());
        $ticketSeq = Sequencenumber::create([
            'name' => 'Ticket ' . $request->code,
            'type' => 'ticket',
            'dateformat' => 'ym',
            'prefix' => $request->prefix,
            'running_digit' => 4,
            'agent_id' => $agent->id,
        ]);
        if (! $agent) {

            session()->flash('error', __('messages.error'));

            return redirect()->back();
        }

        // make wallet
        $wallet = Wallet::create([
            'balance' => 0,
        ]);
        $agent->wallet_id = $wallet->id;
        $agent->update();

        if (! empty($request->logo)) {
            $file = $request->file('logo');
            $extension = $file->getClientOriginalExtension();

            // ตั้งชื่อไฟล์แบบไม่ซ้ำ เช่น ใช้ timestamp + agent code
            $filename = $agent->code . '_' . time() . '.' . $extension;

            // หรือใช้ uniqid()
            // $filename = $agent->code . '_' . uniqid() . '.' . $extension;

            $path = $file->storeAs('agents', $filename, 'public');
            $agent->logo = 'storage/' . $path;
            $agent->save();
        } else {
            $agent->logo = 'images/agent.png';
            $agent->save();
        }

        $this->clearCache();
        session()->flash('success', __('messages.saved'));

        return redirect()->route('agent.show', ['agent' => $agent]);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $agent = Agent::whereId($id)->first();

        return view('pages.agent.show', [
            'title' => 'View Api ' . $agent->name,
            'agent' => $agent,
            'breadcrumbs' => [
                'All Api' => route('agent.index'),
                'View Api' . $agent->name => '',
            ],
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $agent = Agent::whereId($id)->first();
        $ticketSeq = Sequencenumber::where('type', 'ticket')->where('agent_id', $agent->id)->first();

        return view('pages.agent.edit', [
            'title' => 'Edit Api',
            'agent' => $agent,
            'ticketSeq' => $ticketSeq,
            'breadcrumbs' => [
                'All Api' => route('agent.index'),
                'Edit Api' => '',
            ],
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        // dd($request);
        $request->validate([
            'name' => 'required|string',
            'code' => 'required|string',
            'prefix' => 'required|string',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048', // สูงสุด 2MB
        ]);

        $agent = Agent::whereId($id)->first();
        $agent->update([
            'name' => $request->name,
            'code' => $request->code,
            'description' => $request->description,
            'is_use_wallet' => $request->is_use_wallet ?? 'N',
            'is_use_api' => $request->is_use_api ?? 'N',
            'api_key' => $request->api_key,
            'prefix' => $request->prefix,
            'is_regular_open' => $request->is_regular_open,
            'is_child_open' => $request->is_child_open,
            'is_infant_open' => $request->is_infant_open,
        ]);

        if (! empty($request->logo)) {
            $file = $request->file('logo');
            $extension = $file->getClientOriginalExtension();

            // ตั้งชื่อไฟล์แบบไม่ซ้ำ เช่น ใช้ timestamp + agent code
            $filename = $agent->code . '_' . time() . '.' . $extension;

            // หรือใช้ uniqid()
            // $filename = $agent->code . '_' . uniqid() . '.' . $extension;

            $path = $file->storeAs('agents', $filename, 'public');
            $agent->logo = 'storage/' . $path;
        }
        $agent->save();

        // Ticket prefix
        if ($request->prefix_old != $request->prefix) {
            $ticketSeq = Sequencenumber::where('type', 'ticket')->where('agent_id', $agent->id)->first();
            $ticketSeq->prefix = $request->prefix;
            $ticketSeq->save();
        }

        $this->clearCache();
        session()->flash('warning', __('messages.saved'));

        return redirect()->route('agent.edit', ['agent' => $agent]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        Agent::whereId($id)->delete();
        session()->flash('success', __('messages.deleted'));

        return redirect()->route('agent.index');
    }

    public function route($id)
    {
        $agent = Agent::whereId($id)->with(['agentSubRoutes'])->first();
        $depart_station_id = request()->depart_station_id;
        $dest_station_id = request()->dest_station_id;

        $agentSubRoutes = AgentSubRoute::query()
            ->select('agent_sub_routes.*')
            ->join('sub_routes', 'agent_sub_routes.sub_route_id', '=', 'sub_routes.id')
            ->join('routes', 'sub_routes.route_id', '=', 'routes.id')
            ->join('stations as depart_stations', 'routes.depart_station_id', '=', 'depart_stations.id')
            ->when($depart_station_id, function ($query, $depart_station_id) {
                $query->where('routes.depart_station_id', $depart_station_id);
            })
            ->when($dest_station_id, function ($query, $dest_station_id) {
                $query->where('routes.dest_station_id', $dest_station_id);
            })
            ->orderBy('depart_stations.sort', 'asc')
            ->orderBy('sub_routes.depart_time', 'asc')
            ->where('agent_id', $agent->id)
            ->with(['subRoute.route.departStation', 'subRoute.route.destStation'])
            ->get();

        // dd($agent);
        return view('pages.agent.route', [
            'title' => 'View Agent ' . $agent->name,
            'agent' => $agent,
            'agentSubRoutes' => $agentSubRoutes,
            'breadcrumbs' => [
                'All agents' => route('agent.index'),
                'View Agent' . $agent->name => '',
            ],
            'depart_station_id' => $depart_station_id,
            'dest_station_id' => $dest_station_id,
        ]);
    }

    public function wallet($id)
    {

        $agent = Agent::with(['wallet'])->whereId($id)->first();

        // dd($agent);
        return view('pages.agent.wallet', [
            'title' => 'View Agent ' . $agent->name,
            'agent' => $agent,
            'breadcrumbs' => [
                'All agents' => route('agent.index'),
                'View Agent' . $agent->name => '',
            ],
        ]);
    }

    public function user($id)
    {
        $agent = Agent::whereId($id)->first();

        $users = User::where('agent_id', $agent->id)->get();

        return view('pages.agent.user', [
            'title' => 'User for API ' . $agent->name,
            'agent' => $agent,
            'users' => $users,
            'breadcrumbs' => [
                'All API' => route('agent.index'),
                'User for API ' . $agent->name => '',
            ],
        ]);
    }


    public function bulkDelete(Request $request)
    {

        $ids = $request->select_ids;

        AgentSubRoute::whereIn('id', $ids)->delete();

        return redirect()->back()->with('success', count($ids) . ' รายการถูกลบแล้ว');
    }

    private function clearCache()
    {
        Cache::forget('active_api_agents');
        // Cache::forget('dest_station_service');
    }
}
