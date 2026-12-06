@props([
'id'=>'datatable'
])
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.10.21/css/jquery.dataTables.min.css" />
<div class="table-responsive">
    <table id="{{ $id }}" {{ $attributes->merge(['class' => 'display']) }} style="width: 100%;">

        {{ $slot }}
    </table>
</div>


@section('script')
@parent

<script src="https://cdn.datatables.net/1.10.21/js/jquery.dataTables.min.js"></script>
<script>
    $(document).ready(function() {
        $("#datatable").DataTable();
    });

</script>
@stop
