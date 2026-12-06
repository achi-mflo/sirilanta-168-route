@extends('layouts.default')

@section('content')

<x-card>
    <div class="row">
        <div class="col col-lg-6 mx-auto">
            <x-form :action="route('tag.store')">
                <div class="row">
                    <div class="col-12">
                        <x-form.float.input name="name" label="Name" />
                    </div>
                    <div class="col-12">
                        <x-form.float.input name="name_th" label="Name TH" :isrequire="false" />
                    </div>
                </div>
            </x-form>
        </div>
    </div>
</x-card>
@stop
