@extends('layouts.default')

@section('content')

@if (session('success'))
<div class="alert alert-success">{{ session('success') }}</div>
@endif

<form action="{{ route('paymentSettings.update') }}" method="POST">
    @csrf
    @method('PUT')

    <x-card style="display: none;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="mb-1">Payment Methods</h5>
                <p class="text-muted mb-0 small">เปิด/ปิดวิธีชำระเงินที่ระบบอนุญาต (ใช้ร่วมกับ payment_condition ของ booking)</p>
            </div>
            <button type="submit" class="btn btn-primary">Save</button>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th style="width:90px">Enabled</th>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Name TH</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($methods as $method)
                    <tr>
                        <td>
                            <label class="switch switch-success switch-square">
                                <input type="checkbox" class="switch-input" name="enabled[]" value="{{ $method->code }}" @checked($method->is_enabled === 'Y')>
                                <span class="switch-toggle-slider">
                                    <span class="switch-on"><i class="icon-base ti tabler-check"></i></span>
                                    <span class="switch-off"><i class="icon-base ti tabler-x"></i></span>
                                </span>
                            </label>
                        </td>
                        <td><code>{{ $method->code }}</code></td>
                        <td>{{ $method->name }}</td>
                        <td>{{ $method->name_th }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-card>

    <x-card class="mt-4">
        <div class="mb-3">
            <h5 class="mb-1">2C2P Channels</h5>
            <p class="text-muted mb-0 small">ช่องทางบนหน้า hosted payment เมื่อเลือกบัตร/2C2P</p>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th style="width:90px">Enabled</th>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Name TH</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($channels as $channel)
                    <tr>
                        <td>
                            <label class="switch switch-success switch-square">
                                <input type="checkbox" class="switch-input" name="enabled[]" value="{{ $channel->code }}" @checked($channel->is_enabled === 'Y')>
                                <span class="switch-toggle-slider">
                                    <span class="switch-on"><i class="icon-base ti tabler-check"></i></span>
                                    <span class="switch-off"><i class="icon-base ti tabler-x"></i></span>
                                </span>
                            </label>
                        </td>
                        <td><code>{{ $channel->code }}</code></td>
                        <td>{{ $channel->name }}</td>
                        <td>{{ $channel->name_th }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="text-end mt-3">
            <button type="submit" class="btn btn-primary">Save</button>
        </div>
    </x-card>
</form>
@stop
