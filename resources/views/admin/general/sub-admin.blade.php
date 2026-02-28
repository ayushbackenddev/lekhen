@extends('layouts.admin.app')

@section('head_css')
@endsection

@section('content')
<div class="page-content">
    <div class="container-fluid">
        @include('layouts.admin.breadcrumb')
        <div class="row">
            <div class="row">
                <div class="col-md-12">
                    <div class="card mini-stats-wid">
                        <div class="card-body">
                            <div class="d-flex">
                                <div class="flex-grow-1">
                                    <span class="text-muted fw-medium">Welcome,
                                        <h4>{{ auth()->user()->first_name .' '. auth()->user()->last_name }}</h4>
                                    </span>
                                </div>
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
