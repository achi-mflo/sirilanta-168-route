@extends('layouts.default')

@section('content')

<x-card>
    <div class="row">
        <div class="col text-end mb-3">
            <x-button.new :href="route('tag.create')" />
        </div>
        <div class="col-12">
            <table class="table table-hover" id="myTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Name TH</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tags as $tag)
                    <tr data-id="{{ $tag->id }}">
                        <td>
                            <i class="drag-handle cursor-move icon-base ti tabler-menu-2 align-text-bottom me-2"></i>

                        </td>
                        <td>{{ $tag->name }}</td>
                        <td>{{ $tag->name_th }}</td>
                        <td class="text-end">
                            <x-button.edit :url="route('tag.edit',['tag'=>$tag])" />
                            <x-button.delete :url="route('tag.destroy',['tag'=>$tag->id])" />
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-card>

<form action="{{ route('tag.updateSort') }}" method="POST" id="frm-sort">
    @csrf
</form>
@stop

@section('script')
<script src="{{ asset('assets/vendor/libs/sortablejs/sortable.js') }}"></script>


<script>
    const tbody = document.querySelector('#myTable tbody');

    new Sortable(tbody, {
        animation: 150
        , draggable: 'tr',

        onEnd: async function(evt) {
            showLoading();

            // 1️⃣ ดึงลำดับแถวใหม่ทั้งหมดหลังจาก drag
            const order = Array.from(tbody.querySelectorAll('tr')).map((row, index) => {
                return row.dataset.id;
            });

            console.log(order); // ตรวจสอบก่อนส่ง

            // 2️⃣ ส่งไปอัปเดตที่ backend (ตัวอย่างใช้ fetch)
            const form = document.getElementById('frm-sort');

            // ใส่ hidden input ตามจำนวน ids
            order.forEach(id => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'tag_ids[]';
                input.value = id;
                form.appendChild(input);
            });

            // submit form
            form.submit();
        }
    });

</script>


@stop
