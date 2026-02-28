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
                                <a href="{{route('admin.category.create')}}" class="btn btn-primary waves-effect btn-label waves-light"><i class="bx bx-plus label-icon"></i> Add</a>
                            </div>
                            <h4 class="card-title">All Category</h4>
                            <table id="category-table" class="table table-bordered dt-responsive nowrap w-100">
                                <thead>
                                    <tr>
                                        <th></th>
                                        <th>#ID</th>
                                        <th>Category Image</th>
                                        <th>Category Name</th>
                                        <th>Actions</th>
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
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
    
    <script>   
        $(function () {
            let table = $('#category-table').DataTable({
                processing: true,
                serverSide: true,
                ordering: false,
                ajax: '{{ route('admin.category.index') }}',
                ordering: false,
                columns: [
                    { data: 'drag', orderable: false, searchable: false },
                    { data: 'DT_RowIndex', searchable: false },
                    { data: 'category_image', searchable: false },
                    { data: 'category_name' },
                    { data: 'action', searchable: false }
                ],
                drawCallback: function () {
                    initSortable();
                }
            });

            function initSortable() {
                $("#category-table tbody").sortable({
                    handle: '.drag-handle', // ✅ ONLY drag icon
                    cursor: "move",
                    update: function () {
                        let order = [];

                        $('#category-table tbody tr').each(function () {
                            order.push($(this).attr('id').replace('row_', ''));
                        });

                        $.ajax({
                            url: "{{ route('admin.category.re-order') }}",
                            type: "POST",
                            data: {
                                _token: "{{ csrf_token() }}",
                                order: order
                            }
                        });
                    }
                }).disableSelection();
            }
        });

        // $(function() {
        //     $('#category-table').DataTable({
        //         processing: true,
        //         serverSide: true,
        //         ajax: {
        //             url: '{{ route('admin.category.index') }}',
        //         },
        //         columns: [
        //             { data: 'DT_RowIndex', orderable: false, searchable: false },
        //             { data: 'category_image', orderable: false, searchable: false },
        //             { data: 'category_name'},
        //             { data: 'action', orderable: false, searchable: false }
        //         ]
        //     });
        // });
    </script>
@endsection
