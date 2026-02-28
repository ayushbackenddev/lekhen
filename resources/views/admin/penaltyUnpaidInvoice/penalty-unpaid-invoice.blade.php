@extends('layouts.admin.app')

@section('head_css')
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            @include('layouts.admin.breadcrumb')
            <span><b>Note:</b> This option is used to set a penalty percentage for unpaid invoices. If the winning user does not pay the full amount after winning the bid, and fails to make the payment within 48 hours, then this percentage amount will be deducted from the winner’s account.</span>
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <form id="main_form" action="{{ route('admin.penalty-unpaid-invoice') }}" method="POST">
                                @csrf
                                <div class="row mb-4">
                                    <label for="penalty_unpaid_invoice" class="col-sm-3 col-form-label"><span class="text-danger">*</span>Penalty Unpaid Invoice (%)</label>
                                    <div class="col-sm-9 auth-pass-inputgroup">
                                        <input type="text" class="form-control" id="penalty_unpaid_invoice" value="{{ $requiredAmount ? $requiredAmount->percent : '' }}" name="penalty_unpaid_invoice" placeholder="Enter penalty percentage.">
                                    </div>
                                </div>
                                <div class="row">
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
    <script>
        $(document).ready(function () {
            $("#main_form").validate({
                rules: {
                    penalty_unpaid_invoice: { required: true},
                },
                messages: {
                    penalty_unpaid_invoice: {
                        required: "{{__('admin.errors.penalty_unpaid_invoice.required')}}",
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
                submitHandler: function (form) {
                    // Show loader
                    const submitBtn = $("#submit-btn");
                    submitBtn.prop("disabled", true); // Disable the button to prevent multiple clicks
                    submitBtn.find(".spinner-border").removeClass("d-none"); // Show the spinner
                    submitBtn.contents().last().replaceWith(""); // Update button text
                    submitBtn.contents().last().replaceWith(" <i class='mdi mdi-spin me-1'></i> Sending..."); // Update button text
                    form.submit();
                }
            });
        });
    </script>
@endsection
