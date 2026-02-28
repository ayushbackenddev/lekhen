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
                            <div class="text-end">
                                <a href="{{url('product-auto-approve')}}" class="btn btn-primary waves-effect waves-light">Run Command</a>
                            </div>
                            <h4 class="card-title">Auction Products</h4>
                            <table id="auction-table" class="table table-bordered table-striped align-middle w-100">
                                <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Date</th>
                                    <th>Seller Name</th>
                                    <th>User Plan</th>
                                    <th>Title</th>
                                    <th>Timer</th>
                                    <th>Starting Bid</th>
                                    <th>Buy It Now</th>
                                    {{-- <th>Buy Now On/Off</th> --}}
                                    <th>Last Bid</th>
                                    <th>Winning Price</th>
                                    <th>Winning Type</th>
                                    {{-- <th>Live Users</th>
                                    <th>Bids Made</th> --}}
                                    <th>View</th>
                                    <th>Status</th>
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
@endsection

@section('page_script')
    <script>
        $(function() {
            $('#auction-table').DataTable({
                processing: true,
                serverSide: true,
                responsive: false,
                autoWidth: false,
                scrollX: true,
                ajax: {
                    url: '{{ route('admin.product.auction-products') }}',
                },
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'date', orderable: false },
                    { data: 'seller_name', orderable: false },
                    { data: 'user_plan', orderable: false },
                    { data: 'title', orderable: true },
                    { data: 'timer', orderable: false },
                    { data: 'bid_start_price',  orderable: true },
                    { data: 'buy_it_now_price', orderable: true },
                    // { data: 'buy_now_status', orderable: false, searchable: false },
                    { data: 'last_bid_price', orderable: false },
                    // { data: 'live_users', orderable: false },
                    // { data: 'bids_made', orderable: false },
                    { data: 'winning_price', orderable: false, searchable: false },
                    { data: 'winning_type', orderable: false, searchable: false },
                    { data: 'view', orderable: false, searchable: false },
                    { data: 'status', orderable: false, searchable: false }
                ]
            });
        });
    </script>
@endsection
