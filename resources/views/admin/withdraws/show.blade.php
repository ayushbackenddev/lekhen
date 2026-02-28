@extends('layouts.admin.app')

@section('head_css')
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            @include('layouts.admin.breadcrumb')

            <div class="row">
                @if(in_array($data->is_admin_review, ['in_review','rejected']))
                <div class="col-12">
                @else
                <div class="col-4">
                @endif
                    <div class="card">
                        <div class="card-body">
                            <h4 class="card-title mb-4">Personal Information</h4>
                            <hr>
                            <h5 class="font-size-15">Name:</h5>
                            <p class="text-muted">{{$data->name}}</p>
                            <hr>
                            <h5 class="font-size-15">Email:</h5>
                            <p class="text-muted">{{$data->email}}</p>
                            <hr>
                            <h5 class="font-size-15">Mobile:</h5>
                            <p class="text-muted">{{$data->country_code}} {{$data->mobile}}</p>
                            <hr>
                            <h5 class="font-size-15">Location:</h5>
                            <p class="text-muted">{{$data->location}}</p>
                            <hr>
                            <h5 class="font-size-15">City:</h5>
                            <p class="text-muted">{{$data->city}}</p>
                            <hr>
                            <h5 class="font-size-15">State:</h5>
                            <p class="text-muted">{{$data->state}}</p>
                            <hr>
                            <h5 class="font-size-15">Zipcode:</h5>
                            <p class="text-muted">{{$data->zipcode}}</p>
                            <hr>
                            <h5 class="font-size-15">Status:</h5>
                            <p class="text-muted">{!! get_badge_html($data->status) !!}</p>
                            <hr>
                            <div style="width: 100%"><iframe width="100%" height="450" frameborder="0" scrolling="no" marginheight="0" marginwidth="0" src="https://maps.google.com/maps?hl=en&q={{ $data->lat }},{{ $data->long }}&z=14&output=embed"></iframe></div>
                        </div>
                    </div>
                </div>
                
                @if(in_array($data->is_admin_review, ['pending','accepted']))
                <div class="col-8">
                    <div class="card">
                        <div class="card-body">
                            <h4 class="card-title mb-4">Details</h4>
                            <hr>
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@section('page_script')
@endsection
