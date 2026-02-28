@extends('layouts.admin.app')

@section('head_css')
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            @include('layouts.admin.breadcrumb')

            <div class="row">
                <div class="col-4">
                    <div class="card">
                        <div class="card-body">
                            {{-- <h4 class="card-title mb-4">Personal Information</h4>
                            <hr> --}}
                            <h5 class="font-size-15">Name:</h5>
                            <p class="text-muted">{{$data->name}}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('page_script')
@endsection
