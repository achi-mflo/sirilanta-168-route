@extends('layouts.default')

@section('content')

<x-card>
    <div class="row">
        <div class="col col-lg-6 mx-auto">
            <x-form :action="route('tag.update',['tag'=>$tag])">
                @method('put')
                <div class="row">
                    <div class="col-12">
                        <x-form.float.input name="name" label="Name" :value="$tag->name" />
                    </div>
                    <div class="col-12">
                        <x-form.float.input name="name_th" label="Name TH" :isrequire="false" :value="$tag->name_th" />
                    </div>
                </div>
            </x-form>
        </div>
    </div>
</x-card>
@stop
