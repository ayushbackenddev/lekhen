@extends('layouts.admin.app')

@section('head_css')
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            @include('layouts.admin.breadcrumb')
            <span><b>Note:</b> This option is used to set a percentage of the bidding amount. Whatever the bid amount is, you can define a percentage here. The participant must first pay this percentage as a deposit, and only then will they be able to participate in the auction.</span>
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <form id="main_form" action="{{ route('admin.minimum-wallet-balance') }}" method="POST">
                                @csrf
                                <div class="row mb-4">
                                    <label for="minimum_wallet_balance" class="col-sm-3 col-form-label"><span class="text-danger">*</span>Minimum Wallet Balance (%)</label>
                                    <div class="col-sm-9 auth-pass-inputgroup">
                                        <input type="text" class="form-control" id="minimum_wallet_balance" value="{{ $requiredAmount ? $requiredAmount->min_wallet_percent : '' }}" name="minimum_wallet_balance" placeholder="Enter minimum wallet balance percent.">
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
                    minimum_wallet_balance: { required: true},
                },
                messages: {
                    minimum_wallet_balance: {
                        required: "{{__('admin.errors.minimum_wallet_balance.required')}}",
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
