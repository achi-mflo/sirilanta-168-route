@extends('layouts.default')


@section('content')
<x-agent.header :agent="$agent" active="route" />



<x-card>
    <div class="row mb-3">
        <div class="col-12 col-lg-8">
            <x-form :isshow_button="false" method="GET" :action="route('agent.route',['agent'=>$agent])" id="frm-search">
                <div class="row">
                    <div class="col">

                        <x-route.selection-depart-station name="depart_station_id" label="Station From" :isrequire="false" :selected="$depart_station_id" />
                    </div>
                    <div class="col">

                        <x-route.selection-dest-station :departStationId="$depart_station_id" :isrequire="false" :selected="$dest_station_id" />
                    </div>
                </div>
            </x-form>
        </div>
        <div class="col-12 col-lg-4 text-end">
            <a href="{{ route('agentRoute.create',['agent'=>$agent->id]) }}" class="btn btn-primary"><i class="base-icon ti tabler-route"></i> Add routes to this Agent</a>
        </div>
    </div>

    <div class="row">
        <div class="col-12 mb-3">
            <button class="btn btn-lg btn-outline-danger mb-2" disabled id="deleteBtn"><i class="icon-base ti tabler-trash me-1"></i> Delete Selected (<span id="selectedCount">0</span>)</button>
        </div>
        <div class="col-12">
            <form id="bulk-delete-form" action="{{ route('agent.bulkDelete') }}" method="POST">
                @csrf
                @method('DELETE')
                <x-table.datatabble class="table-sm table-hover">
                    <thead>
                        <tr>
                            <th>
                                <div class="form-check form-check-success mb-0">
                                    <input class="form-check-input" type="checkbox" value="" id="select-all" />
                                    <label class="form-check-label" for="select-all">All</label>
                                </div>
                            </th>
                            <th>Route</th>
                            <th>Icon</th>
                            <th>Time</th>
                            <th>discount type</th>
                            @if ($agent->is_regular_open=='Y')
                            <th>Regular discount </th>
                            @endif
                            @if ($agent->is_child_open=='Y')
                            <th>Child discount </th>
                            @endif

                            @if ($agent->is_infant_open=='Y')
                            <th>Infant discount </th>
                            @endif
                            <th></th>

                        </tr>
                    </thead>
                    <tbody>
                        @php
                        $_route = '';
                        @endphp
                        @foreach ($agentSubRoutes as $item)
                        <tr>
                            <td>
                                <div class="form-check form-check-success">
                                    <input class="form-check-input route-checkbox" type="checkbox" name="select_ids[]" value="{{ $item->id }}" data-id="{{ $item->id }}" />

                                </div>
                            </td>
                            <td>

                                <x-station.label-name :station="$item->subRoute->route->departStation" /> <i class="base-icon ti tabler-circle-chevron-right text-primary"></i>
                                <x-station.label-name :station="$item->subRoute->route->destStation" />


                            </td>
                            <td>
                                <x-route.label-icon-set :icons="$item->subRoute->icon_set" />
                            </td>
                            <td>
                                <span class="text-nowrap">
                                    <x-label-time :time="$item->subRoute->depart_time" />/
                                    <x-label-time :time="$item->subRoute->arrival_time" /></span>

                            </td>
                            <td>
                                <select class="form-control form-control-sm" name="discount_type" id="{{ $item->id }}_discount_type">

                                    <option value="amount" @selected($item->discount_type=='amount')>THB</option>
                                    <option value="percent" @selected($item->discount_type=='percent')>%</option>
                                </select>
                            </td>
                            @if ($agent->is_regular_open=='Y')
                            <td>
                                <x-agent.route-price name="discount_regular_price" :id="$item->id" :discount="$item->discount_regular_price" :price="$item->subRoute->price" />
                            </td>
                            @endif

                            @if ($agent->is_child_open=='Y')
                            <td>
                                <x-agent.route-price name="discount_child_price" :id="$item->id" :discount="$item->discount_child_price" :price="$item->subRoute->child_price" />
                            </td>
                            @endif

                            @if ($agent->is_infant_open=='Y')
                            <td>
                                <x-agent.route-price name="discount_infant_price" :id="$item->id" :discount="$item->discount_infant_price" :price="$item->subRoute->infant_price" />
                            </td>
                            @endif

                            <td class="text-end">
                                <input type="hidden" name="agent_sub_route_id" id="agent_sub_route_id" value="{{ $item->id }}">
                                <div class="d-flex align-items-center">
                                    <button type="button" class="btn btn-success rounded-pill waves-effect btn-icon me-3 save-bt" disabled><i class="base-icon ti tabler-device-floppy"></i></button>

                                    <x-button.delete :url="route('agentRoute.destroy',['agentRoute'=>$item->id])" />

                                </div>

                            </td>

                        </tr>
                        @php
                        $_route = $item->subRoute->route->id;
                        @endphp
                        @endforeach
                    </tbody>
                </x-table.datatabble>
            </form>

        </div>
    </div>
</x-card>

@stop


@section('script')
<script>
    let isFormDirty = false;
    const deleteBtn = document.getElementById('deleteBtn');

    function updateDeleteButton() {
        const checkedCount = document.querySelectorAll('.route-checkbox:checked').length;
        selectedCount.textContent = checkedCount;
        deleteBtn.disabled = checkedCount === 0;
    }

    $(document).ready(function() {

        $('#depart_station_id, #dest_station_id').on('change', function() {
            showLoading();
            $('#frm-search').submit();
        });
        $('#select-all').on('change', function() {
            const isChecked = $(this).is(':checked');

            $('input[name="select_ids[]"]').each(function() {
                $(this).prop('checked', isChecked);
                $(this).closest('tr').toggleClass('row-selected', isChecked);
            });

            updateDeleteButton();
        });

        $('.route-checkbox').on('change', function() {

            updateDeleteButton();
        });

        $(document).on('input change', 'tr input, tr select', function() {
            const $row = $(this).closest('tr'); // หาแถว (row) ที่มี input เปลี่ยน
            const $saveBtn = $row.find('.save-bt'); // หา save button ในแถวเดียวกัน

            // Enable ปุ่ม ถ้ายัง disabled
            if ($saveBtn.prop('disabled')) {
                $saveBtn.prop('disabled', false);
                isFormDirty = true;
            }
        });

        $('#deleteBtn').on('click', function() {
            showLoading();
            $('#bulk-delete-form').submit();
        });


        $('.save-bt').on('click', function() {
            const $row = $(this).closest('tr');
            const $saveBtn = $(this);
            // ดึงข้อมูลจากแต่ละ input/select/checkbox
            const token = $('meta[name="csrf-token"]').attr('content');
            const isActive = $row.find('input[name="isactive"]').is(':checked') ? 1 : 0;
            const discountType = $row.find('select[name="discount_type"]').val();
            const regularPrice = $row.find('input[name="discount_regular_price"]').val();
            const childPrice = $row.find('input[name="discount_child_price"]').val();
            const infantPrice = $row.find('input[name="discount_infant_price"]').val();
            const subRouteId = $row.find('input[name="agent_sub_route_id"]').val();

            $.ajax({
                url: '/api/agent-route/save'
                , method: 'POST'
                , data: {
                    _token: token
                    , is_active: isActive
                    , discount_type: discountType
                    , discount_regular_price: regularPrice
                    , discount_child_price: childPrice
                    , discount_infant_price: infantPrice
                    , agent_sub_route_id: subRouteId
                }
                , success: function(res) {
                    console.log(res.message);
                    //alert('บันทึกสำเร็จ');
                    isFormDirty = false;
                    $saveBtn.prop('disabled', true);
                }
                , error: function() {
                    alert('เกิดข้อผิดพลาด');
                }
            });
        });
    });

    $(document).on('keyup', 'input[data-action="route-discount"]', function() {
        let id = $(this).data('id'); // ดึงค่า data-id
        let name = $(this).data('name');
        let u_id = id + '_' + name;
        let value = parseFloat($(this).val()) || 0; // แปลงเป็นตัวเลข (ถ้าเป็น NaN ให้เป็น 0)
        let discount_type = $(`#${id}_discount_type`).val();
        let price = parseFloat($(this).data('price')) || 0;

        console.log('ID:', id);
        console.log('Value:', value);
        console.log('discount_type:', discount_type);
        console.log('price:', price);

        let total = price;

        if (discount_type === 'amount') {
            total = price - value;
        } else if (discount_type === 'percent') {
            total = price - (price * (value / 100));
        }

        // ป้องกันไม่ให้ค่าติดลบ
        if (total < 0) total = 0;

        // แสดงผลลัพธ์
        $(`#${u_id}_label_result`).text(total.toLocaleString('th-TH', {
            style: 'currency'
            , currency: 'THB'
        }));
    });

    // เตือนก่อนออกจากหน้า ถ้ามีการแก้ไข
    window.addEventListener('beforeunload', function(e) {
        if (isFormDirty) {
            e.preventDefault(); // บาง browser ต้องการ
            e.returnValue = ''; // สำคัญ: ต้องมีค่านี้เพื่อให้ browser แสดง prompt
            return ''; // เผื่อ browser เก่า
        }
    });

</script>

@stop
