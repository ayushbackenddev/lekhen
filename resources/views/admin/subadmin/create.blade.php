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
                            <form id="main_form" action="{{ route('admin.sub-admin.store') }}" method="POST" enctype="multipart/form-data" >
                                @csrf
                                @include('admin.subadmin.form')
                                <div class="row">
                                    <div class="col-md-3">
                                        <div>
                                            <button id="submit-btn" class="btn btn-primary waves-effect waves-light" type="submit">
                                                <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                                                Submit
                                            </button>
                                        </div>
                                    </div>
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
                    first_name: { required: true},
                    last_name: { required: true},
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
                    password: { required: true},
                    plan: { required: true},
                },
                messages: {
                    first_name: {
                        required: "{{__('admin.errors.first_name.required')}}",
                    },
                    last_name: {
                        required: "{{__('admin.errors.last_name.required')}}",
                    }
                    email: {
                        required: "{{__('admin.errors.email.required')}}",
                    },
                    password: {
                        required: "{{__('admin.errors.password.required')}}",
                    },
                    plan: {
                        required: "{{__('admin.errors.plan.required')}}",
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
