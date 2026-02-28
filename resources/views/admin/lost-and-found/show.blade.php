@extends('layouts.admin.app')

@section('head_css')
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            @include('layouts.admin.breadcrumb')
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <h4 class="card-title">Lost And Found Item Details</h4>

                            <div class="row mt-3">
                                <div class="col-md-4">
                                    <h5>Image</h5>
                                    {!! get_fancy_box_html($data->image) !!}
                                </div>
                                <div class="col-md-8">
                                    <h5>Item Name</h5>
                                    <p>{{$data->item_name}}</p>

                                    <h5>Description</h5>
                                    <p>{{$data->description ?? '-'}}</p>

                                    <h5>Location</h5>
                                    <p>{{$data->location ?? '-'}}</p>

                                    <h5>Latitude, Longitude</h5>
                                    <p>{{ $data->lat ?? '-' }}, {{ $data->lng ?? '-' }}</p>

                                    <h5>Posted By</h5>
                                    <p>{{ $data->user ? ($data->user->first_name . ' ' . $data->user->last_name) : '-' }}</p>

                                    <h5>Created At</h5>
                                    <p>{{ $data->created_at ? $data->created_at->format('d/m/Y H:i') : '-' }}</p>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('page_script')
@endsection
