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
                                {{-- <a href="{{url('product-auto-approve')}}" class="btn btn-primary waves-effect waves-light">Run Command</a> --}}
                            </div>
                            <h4 class="card-title">Selling Products</h4>
                            <table id="selling-table" class="table table-bordered table-striped align-middle w-100">
                                <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Date</th>
                                    <th>Seller Name</th>
                                    <th>User Plan</th>
                                    <th>Title</th>
                                    {{-- <th>Category</th> --}}
                                    {{-- <th>Sub Category</th> --}}
                                    <th>Quantity</th>
                                    <th>Price</th>
                                    <th>Special Price</th>
                                    {{-- <th>Product Condition</th> --}}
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
            $('#selling-table').DataTable({
                processing: true,
                serverSide: true,
                responsive: false,
                autoWidth: false,
                ajax: '{{ route('admin.product.selling-products') }}',
                order: [[0, 'desc']], // default order

                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'date' },
                    { data: 'seller_name', orderable: false },
                    { data: 'user_plan', orderable: false },
                    { data: 'title', orderable: true },
                    // { data: 'category_name', orderable: false },
                    // { data: 'subcategory_name', orderable: false },
                    { data: 'quantity', orderable: true },
                    { data: 'price', orderable: true },
                    { data: 'special_price', orderable: true },
                    // { data: 'product_condition', orderable: false, searchable: false },
                    { data: 'view', orderable: false, searchable: false },
                    { data: 'status', orderable: false, searchable: false },
                ]
            });
        });
    </script>
@endsection
