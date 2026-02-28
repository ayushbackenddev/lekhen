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
                            <form id="main_form" action="{{ route('admin.banners.store') }}" method="POST" enctype="multipart/form-data" >
                                @csrf
                                @include('admin.banners.form')
                                <div class="row">
                                    {{-- @can('admin.banners.store') --}}
                                        <div class="col-md-3">
                                            <div>
                                                <button id="submit-btn" class="btn btn-primary waves-effect waves-light" type="submit">
                                                    <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                                                    Submit
                                                </button>
                                            </div>
                                        </div>
                                    {{-- @endcan --}}
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('page_script')
    <script>
        $(document).ready(function () {
            $("#main_form").validate({
                rules: {
                    url: { required: true},
                    banner_image: { required: true},
                    email: {
                        required: true,
                        email: true,
                        remote: {
                            type: 'get',
                            url: "{{route('admin.user-availability-checker')}}",
                            data: {
                                'type': "email",
                                'val': function() {
                                    return $('#email').val();
                                }
                            },
                        },
                    },
                },
                messages: {
                    url: {
                        required: "{{__('admin.errors.url.required')}}",
                    },
                    banner_image: {
                        required: "{{__('admin.errors.banner_image.required')}}",
                    }
                },
                errorClass: "text-danger",
                errorElement: "small",
                highlight: function (element) {
                    $(element).addClass("is-invalid");
                },
                unhighlight: function (element) {
                    $(element).removeClass("is-invalid");
                },
                errorPlacement: function (error, element) {
                    error.insertAfter(element);
                },
                submitHandler: function (form) {
                    // Show loader
                    const submitBtn = $("#submit-btn");
                    submitBtn.prop("disabled", true); // Disable the button to prevent multiple clicks
                    submitBtn.find(".spinner-border").removeClass("d-none"); // Show the spinner
                    submitBtn.contents().last().replaceWith("");
                    submitBtn.contents().last().replaceWith(" <i class='mdi mdi-spin me-1'></i> Sending..."); // Update button text

                    form.submit();
                }
            });
        });
    </script>
@endsection
