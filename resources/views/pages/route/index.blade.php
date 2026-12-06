@extends('layouts.default')

@section('content')

<x-card>
    <div class="row">
        <div class="col">
            <x-button.new :href="route('route.create')" />
            <button class="btn btn-lg btn-outline-danger mb-2" disabled id="deleteBtn"><i class="icon-base ti tabler-trash me-1"></i> Delete Selected (<span id="selectedCount">0</span>)</button>
        </div>
        <div class="col">
            <form action="{{ route('route.index') }}" id="frm-search" method="GET">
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
    </div>
    <hr>
    <div class="row">
        <div class="col-12">
            @if (!$hasFilter)
            <div class="text-center py-5 text-muted">
                <i class="icon-base ti tabler-map-search mb-2" style="font-size: 2.5rem;"></i>
                <p class="mb-0 fw-medium">Please select Station From or Station To</p>
                <p class="small mb-0">Choose a station, or select - ALL -, to view routes.</p>
            </div>
            @else
            <x-table.datatabble class="table-sm table-hover">
                <thead>
                    <tr>
                        <th>
                            <div class="form-check form-check-success">
                                <input class="form-check-input" type="checkbox" value="" id="selectAll" />
                                <label class="form-check-label" for="selectAll">Select All</label>
                            </div>
                        </th>
                        <th>Route</th>

                        <th>Time Table</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($routes as $route)
                    <tr>
                        <td>
                            <div class="form-check form-check-success">
                                <input class="form-check-input route-checkbox" type="checkbox" value="{{ $route->id }}" name="route_ids[]" />

                            </div>
                        </td>
                        <td action-url="{{ route('route.edit',['route'=>$route]) }}">
                            <x-station.route-title-small :departStation="$route->departStation" :destStation="$route->destStation" />
                        </td>

                        <td>
                            @foreach ($route->subRoutes as $subRoute)
                            <span class="badge bg-label-secondary">
                                <a href="javascript:void(0);" class="iframe-modal" modal-id="#modal-iframe-time" modal-url="{{ route('subRoute.show',['subRoute'=>$subRoute]) }}">
                                    <x-label-time :time="$subRoute->depart_time" /></a>
                            </span>
                            @endforeach
                        </td>
                        <td>
                            <x-switch :action="route('route.changeStatus',['route'=>$route->id])" :isactive="$route->isactive" />
                        </td>
                        <td class="text-end">
                            <x-button.dropdown :editUrl="route('route.edit',['route'=>$route])" :deleteUrl="route('route.destroy',['route'=>$route->id])">

                            </x-button.dropdown>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">No routes found for the selected station.</td>
                    </tr>
                    @endforelse
                </tbody>
            </x-table.datatabble>
            @endif
        </div>
    </div>
</x-card>

@stop


@section('script')

<script>
    $(document).ready(function() {
        $('#depart_station_id, #dest_station_id').on('change', function() {
            showLoading();
            $('#frm-search').submit();
        });

        $('.iframe-modal').on('click', function() {
            let id = $(this).attr('modal-id');
            let url = $(this).attr('modal-url');
            console.log(url);
            $('#url').attr('src', url);
            //location.reload();
            $(id).modal('show');
        });

        $('td[action-url]').addClass('pointer');
        $('td[action-url]').on('click', function() {
            let url = $(this).attr('action-url');
            window.location.href = url; // เปิดลิงก์ในแท็บใหม่
        });

    });

</script>

<script>
    const selectAllCheckbox = document.getElementById('selectAll');
    const userCheckboxes = document.querySelectorAll('.route-checkbox');
    const deleteBtn = document.getElementById('deleteBtn');
    const selectedCount = document.getElementById('selectedCount');
    const deleteForm = document.getElementById('deleteForm');

    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            userCheckboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
            updateDeleteButton();
        });

        userCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                updateSelectAllCheckbox();
                updateDeleteButton();
            });
        });
    }

    function updateSelectAllCheckbox() {
        if (!selectAllCheckbox) return;
        const totalCheckboxes = userCheckboxes.length;
        const checkedCheckboxes = document.querySelectorAll('.route-checkbox:checked').length;

        selectAllCheckbox.checked = totalCheckboxes === checkedCheckboxes && totalCheckboxes > 0;
        selectAllCheckbox.indeterminate = checkedCheckboxes > 0 && checkedCheckboxes < totalCheckboxes;
    }

    function updateDeleteButton() {
        if (!deleteBtn || !selectedCount) return;
        const checkedCount = document.querySelectorAll('.route-checkbox:checked').length;
        selectedCount.textContent = checkedCount;
        deleteBtn.disabled = checkedCount === 0;
    }

    if (deleteForm) {
        deleteForm.addEventListener('submit', function(e) {
            const checkedCount = document.querySelectorAll('.route-checkbox:checked').length;
            if (!confirm(`Are you sure you want to delete ${checkedCount} route(s)?`)) {
                e.preventDefault();
            }
        });
    }

</script>

@stop

@section('modal')
<x-modal id="modal-iframe-time" title="">
    <iframe id="url" src="" width="100%" height="600" style="border: none;"></iframe>
</x-modal>
@stop
