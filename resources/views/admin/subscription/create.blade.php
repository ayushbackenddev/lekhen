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
                            <form id="main_form" action="{{ route('admin.subscription.store') }}" method="POST" enctype="multipart/form-data" >
                                @csrf
                                @include('admin.subscription.form')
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
    <!--tinymce js-->
    <script src="{{url('assets/admin/libs/tinymce/tinymce.min.js')}}"></script>

    <!-- init js -->
    <script src="{{url('assets/admin/js/pages/form-editor.init.js')}}"></script>

    <script>
        $(document).ready(function () {
            $("#main_form").validate({
                rules: {
                    name: { required: true},
                    price: { required: true},
                    period_of_time: { required: true},
                    plan_type: { required: true},
                    detail: { required: true},
                    image: { required: true},
                },
                messages: {
                    name: {
                        required: "{{__('admin.errors.plan_name.required')}}",
                    },
                    price: {
                        required: "{{__('admin.errors.price.required')}}",
                    },
                    period_of_time: {
                        required: "{{__('admin.errors.period_of_time.required')}}",
                    },
                    plan_type: {
                        required: "{{__('admin.errors.plan_type.required')}}",
                    },
                    detail: {
                        required: "{{__('admin.errors.detail.required')}}",
                    },
                    image: {
                        required: "{{__('admin.errors.plan_image.required')}}",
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
