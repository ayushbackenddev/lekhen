@extends('layouts.admin.app')

@section('head_css')
<style>
    .stat-card h6 {
        font-size: 13px;
        color: #6c757d;
        margin-bottom: 6px;
    }

    .stat-card h3 {
        font-weight: 600;
    }

    .nav-tabs .nav-link {
        color: #495057;
        font-weight: 500;
    }

    .nav-tabs .nav-link.active {
        border-bottom: 2px solid #f1b44c; /* matches Image-1 yellow */
        color: #000;
    }

    /* Images */
    .image-section {
        display: flex;
        gap: 20px;
        margin-bottom: 25px;
        flex-wrap: wrap;
    }

    .profile-img {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        object-fit: cover;
    }

    .image-section h5 {
        font-size: 13px;
        margin-bottom: 6px;
    }
</style>
@endsection

@section('content')
<div class="page-content">
    <div class="container-fluid">
        @include('layouts.admin.breadcrumb')

        {{-- ===== MAIN CONTENT ===== --}}
        <div class="row">
            {{-- LEFT: PERSONAL INFO --}}
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title mb-4">Personal Information</h4>
                        <hr>

                        <div class="image-section">
                            <div>
                                <h5>Profile Image</h5>
                                <img src="{{ $data->profile_image ? url($data->profile_image) : asset('images/no-image.png') }}" class="profile-img">
                            </div>
                        </div

                        <p class="mb-1"><strong>Name:</strong></p>
                        <p class="text-muted">{{ ($data->first_name .' '. $data->last_name) ?? '-' }}</p>
                        <hr>

                        <p class="mb-1"><strong>Nickname</strong></p>
                        <p class="text-muted">{{ $data->nickname ?? '-' }}</p>
                        <hr>

                        <p class="mb-1"><strong>Gender</strong></p>
                        <p class="text-muted">{{ $data->gender ?? '-' }}</p>
                        <hr>

                        <p class="mb-1"><strong>Email</strong></p>
                        <p class="text-muted">{{ $data->email ?? '-' }}</p>
                        <hr>

                        <p class="mb-1"><strong>Mobile</strong></p>
                        <p class="text-muted">{{ ($data->country_code .' '. $data->mobile) ?? '-' }}</p>
                        <hr>

                        <p class="mb-1"><strong>Status</strong></p>
                        <p>{!! get_badge_html($data->status) !!}</p>
                    </div>
                </div>
            </div>

            {{-- RIGHT: TABS --}}
            <div class="col-md-9">
                <div class="card">
                    <div class="card-body">
                        <ul class="nav nav-tabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" data-bs-toggle="tab" href="#details">Personal Details</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" href="#documents">Documents</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" href="#subscription">Subscription Details</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" href="#wallet">Wallet History</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" href="#orders">Order List</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" href="#ratings">Rating List</a>
                            </li>
                        </ul>

                        <div class="tab-content pt-4">
                            {{-- Details --}}
                            <div class="tab-pane fade show active" id="details">
                                <p class="text-muted">
                                    Additional user details will appear here.
                                    {{-- bod
city
national_id_number
linkedln_url
facebook_url
instagram_url
twitter_url
other_url
language
wallet --}}
                                </p>
                            </div>

                            {{-- Documents --}}
                            <div class="tab-pane fade" id="documents">
                                <p class="text-muted">
                                    Documents will appear here.
                                </p>
                            </div>

                            {{-- Subscription Details --}}
                            <div class="tab-pane fade" id="subscription">
                                <table class="table table-bordered w-100" id="subscription-table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Plan</th>
                                            <th>Transaction ID</th>
                                            <th>Payment Status</th>
                                            <th>Amount</th>
                                            <th>Start Date</th>
                                            <th>End Date</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>

                                    </tbody>
                                </table>
                            </div>

                            {{-- Wallet --}}
                            <div class="tab-pane fade" id="wallet">
                                <table class="table table-bordered w-100" id="wallet-table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Order ID</th>
                                            <th>Amount</th>
                                            <th>Total Amount</th>
                                            <th>Type</th>
                                        </tr>
                                    </thead>
                                    <tbody>

                                    </tbody>
                                </table>
                            </div>

                            {{-- Orders --}}
                            <div class="tab-pane fade" id="orders">
                                <table class="table table-bordered w-100" id="orders-table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Order No</th>
                                            <th>Total Amount</th>
                                            <th>Payment Method</th>
                                        </tr>
                                    </thead>
                                    <tbody>

                                    </tbody>
                                </table>
                            </div>

                            {{-- Ratings --}}
                            <div class="tab-pane fade" id="ratings">
                                <table class="table table-bordered w-100" id="ratings-table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Name</th>
                                            <th>Rating</th>
                                            <th>Description</th>
                                        </tr>
                                    </thead>
                                    <tbody>

                                    </tbody>
                                </table>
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
    <script>
        $(function () {
            // SUBSCRIPTION DETAILS
            let subscriptionTable = $('#subscription-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('admin.users.subscriptions', $data->id) }}"
                },
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'plan' },
                    { data: 'transaction_id' },
                    { data: 'payments_status' },
                    { data: 'amount' },
                    { data: 'plan_start_at' },
                    { data: 'plan_end_at' },
                    { data: 'status' }
                ]
            });

            // WALLET HISTORY
            let walletTable = $('#wallet-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('admin.users.wallet', $data->id) }}"
                },
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'order_id' },
                    { data: 'amount' },
                    { data: 'total_amount' },
                    { data: 'type' },
                ]
            });

            // ORDERS
            let ordersTable = $('#orders-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('admin.users.orders', $data->id) }}"
                },
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'order_number' },
                    { data: 'total_amount' },
                    { data: 'payment_method' },
                ]
            });

            // RATINGS
            let ratingsTable = $('#ratings-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('admin.users.ratings', $data->id) }}"
                },
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'name' },
                    { data: 'rating' },
                    { data: 'description' },
                ]
            });

            // FIX: Datatable width issue inside tabs
            $('a[data-bs-toggle="tab"]').on('shown.bs.tab', function () {
                $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
            });
        });
    </script>
@endsection
