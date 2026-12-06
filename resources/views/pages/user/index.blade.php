@extends('layouts.default')

@section('content')

<x-card>
    <div class="row">
        <div class="col-12 mb-3 text-end">
            <x-button.new :href="route('user.create')" />
        </div>
        <div class="col-12">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>name</th>
                        <th>email</th>
                        <th>Role</th>
                        <th>Responsible Station</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->role=='ADMIN'?'Admin':'Station Master' }}</td>
                        <td>
                            @if (!empty($user->station))
                            <x-station.label-name :station="$user->station" />
                            @endif
                        </td>
                        <td class="text-end">
                            <x-button.dropdown :editUrl="route('user.edit',['user'=>$user])" :deleteUrl="route('user.destroy',['user'=>$user->id])">

                            </x-button.dropdown>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-card>
@stop
