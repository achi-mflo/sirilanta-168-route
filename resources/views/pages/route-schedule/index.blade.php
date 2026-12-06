@extends('layouts.default')

@section('content')
<x-card>
    <div class="row">
        <div class="col-12 col-lg-8">
            <form action="{{ route('routeSchedule.index') }}" id="frm-search" method="GET">
                <div class="row">
                    <div class="col">
                        <x-station.selection name="depart_station_id" label="Station From" :isrequire="false" :selected="$depart_station_id" empty="" :showAll="true" />
                    </div>
                    <div class="col">
                        <x-station.selection name="dest_station_id" label="Station To" :isrequire="false" :selected="$dest_station_id" empty="" :showAll="true" />
                    </div>
                </div>
            </form>

        </div>
        <div class="col-12 col-lg-4 text-end">
            <div class="d-inline-flex flex-wrap gap-2 justify-content-end mb-2">
                <button type="button" class="btn btn-outline-danger btn-hover" data-bs-toggle="modal" data-bs-target="#modal-reset-all">
                    <i class="icon-base ti tabler-trash me-md-2"></i>
                    <span class="d-md-inline-block d-none">Reset All</span>
                </button>
                <x-button.new :href="route('routeSchedule.create')" />
            </div>
        </div>
    </div>
    <hr>
    <div class="row">
        <div class="col-12">
            @if (!$hasFilter)
            <div class="text-center py-5 text-muted">
                <i class="icon-base ti tabler-map-search mb-2" style="font-size: 2.5rem;"></i>
                <p class="mb-0 fw-medium">Please select Station From or Station To</p>
                <p class="small mb-0">Choose a station, or select - ALL -, to view route schedules.</p>
            </div>
            @else
            <x-table.datatabble>
                <thead>
                    <tr>
                        <th>Route</th>
                        <th>Time</th>
                        <th>Last Action</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($subRoutes as $item)
                    <tr>
                        <td>
                            <x-station.route-title-normal :departStation="$item->route->departStation" :destStation="$item->route->destStation" />

                        </td>
                        <td>
                            <x-label-time :time="$item->depart_time" /> <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-chevrons-right">
                                <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                <path d="M7 7l5 5l-5 5" />
                                <path d="M13 7l5 5l-5 5" /></svg>
                            <x-label-time :time="$item->arrival_time" />
                        </td>

                        <td>
                            @if ($item->lastSchedule)
                            <x-route-schedule.title :schedule="$item->lastSchedule" />
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-flex align-items-center">
                                <a href="{{ route('routeSchedule.calendar',['subRoute'=>$item->id]) }}" class="btn btn-secondary text-white me-2 btn-icon  waves-effect waves-light rounded-pill " data-bs-toggle="tooltip" target="_blank"><i class="base-icon ti tabler-calendar-clock"></i></a>

                            </div>

                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted py-4">No route schedules found for the selected station.</td>
                    </tr>
                    @endforelse
                </tbody>
            </x-table.datatabble>
            @endif
        </div>
    </div>
</x-card>
@stop

@section('modal')
<x-modal id="modal-reset-all" title="Reset All Route Schedules" size="modal-md">
    <form action="{{ route('routeSchedule.resetAll') }}" method="POST" id="frm-reset-all" class="p-4">
        @csrf
        <div class="alert alert-danger d-flex align-items-start gap-2 mb-3" role="alert">
            <i class="icon-base ti tabler-alert-triangle mt-1"></i>
            <div>
                <strong class="d-block mb-1">This action cannot be undone.</strong>
                <span class="small">
                    Reset All will permanently delete every route schedule record and all related daily open/close data.
                </span>
            </div>
        </div>

        <div class="mb-3">
            <p class="fw-semibold mb-2">The following data will be deleted:</p>
            <ul class="mb-0 ps-3">
                <li>All records in <code>route_schedules</code></li>
                <li>All records in <code>route_schedule_dailies</code></li>
            </ul>
        </div>

        <div class="mb-3">
            <label for="confirm_text" class="form-label">
                Type <strong>RESET</strong> to confirm
            </label>
            <input type="text" class="form-control @error('confirm_text') is-invalid @enderror" id="confirm_text" name="confirm_text" autocomplete="off" placeholder="RESET" required>
            @error('confirm_text')
            <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-flex justify-content-end gap-2 pt-2 border-top">
            <button type="button" class="btn btn-label-secondary waves-effect" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-danger waves-effect" id="btn-confirm-reset" disabled>
                <i class="icon-base ti tabler-trash me-1"></i>
                Confirm Reset All
            </button>
        </div>
    </form>
</x-modal>
@stop

@section('script')

<script>
    $(document).ready(function() {
        $('#depart_station_id, #dest_station_id').on('change', function() {
            showLoading();
            $('#frm-search').submit();
        });

        const $confirmInput = $('#confirm_text');
        const $confirmBtn = $('#btn-confirm-reset');

        $confirmInput.on('input', function() {
            $confirmBtn.prop('disabled', $(this).val().trim() !== 'RESET');
        });

        $('#frm-reset-all').on('submit', function() {
            if ($confirmInput.val().trim() !== 'RESET') {
                return false;
            }
            $confirmBtn.prop('disabled', true);
            if (typeof showLoading === 'function') {
                showLoading();
            }
        });


    });

</script>

@stop
