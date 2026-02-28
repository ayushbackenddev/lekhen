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
                            <form id="main_form" action="{{ route('admin.bidding-terms-conditions.update', $termsCondition->id) }}" method="POST" enctype="multipart/form-data" >
                                @csrf
                                @method('PATCH')
                                <div class="row mb-4">
                                    <label for="title" class="col-sm-3 col-form-label"><span class="text-danger">*</span>Title</label>
                                    <div class="col-sm-9">
                                        <input class="form-control" type="text" id="title" name="title" value="{{@$termsCondition->title}}" placeholder="Please enter title">
                                    </div>
                                </div>
                                <div class="row mb-4">
                                    <label for="details" class="col-sm-3 col-form-label"><span class="text-danger">*</span>Details</label>
                                    <div class="col-sm-9">
                                        <textarea id="content" name="details">{{@$termsCondition->content}}</textarea>
                                    </div>
                                </div>
                                <div class="row justify-content-end">
                                    <div class="col-sm-9">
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
                    title: { required: true },
                    details: { required: true },
                },
                messages: {
                    title: {
                        required: "{{__('admin.errors.title.required')}}",
                    },
                    details: {
                        required: "{{__('admin.errors.details.required')}}",
                    },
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
