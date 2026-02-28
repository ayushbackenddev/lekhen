@extends('layouts.admin.app')

@section('head_css')
    <style>
        #info-table td:nth-child(2),
        #info-table th:nth-child(2) {
            text-align: center;
            width: 80px;
        }

        /* ID column */
        #info-table td:nth-child(1),
        #info-table th:nth-child(1) {
            width: 60px;
        }

        /* Type column */
        #info-table td:nth-child(4),
        #info-table th:nth-child(4) {
            width: 120px;
            text-transform: capitalize;
        }

        /* Description column wrapping */
        #info-table td:nth-child(5) {
            max-width: 350px;
            white-space: normal;
            word-break: break-word;
        }

        /* Title column wrapping */
        #info-table td:nth-child(3) {
            max-width: 300px;
            white-space: normal;
            word-break: break-word;
        }

        /* Action buttons alignment */
        #info-table td:last-child {
            width: 120px;
            text-align: center;
        }

        /* Icon image size */
        #info-table img {
            width: 80px;
            height: 80px;
            object-fit: contain;
        }
    </style>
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
                                {{-- @can('admin.banners.create') --}}
                                    <a href="{{route('admin.info-settings.create')}}" class="btn btn-primary waves-effect btn-label waves-light"><i class="bx bx-plus label-icon"></i> Add</a>
                                {{-- @endcan --}}
                            </div>
                            <h4 class="card-title">All Info Settings</h4>
                            <table id="info-table" class="table table-bordered table-striped align-middle w-100">
                                <thead>
                                <tr>
                                    <th>#ID</th>
                                    <th>Icon</th>
                                    <th>Title</th>
                                    <th>Type</th>
                                    <th>Description</th>
                                    <th>Status</th>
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
    <script>
        $(function() {
            $(function () {
                $('#info-table').DataTable({
                    processing: true,
                    serverSide: true,
                    responsive: false,
                    autoWidth: false,
                    ajax: {
                        url: '{{ route('admin.info-settings.index') }}',
                    },
                    columns: [
                        { data: 'DT_RowIndex', orderable: false, searchable: false },
                        { data: 'info_icon', orderable: false, searchable: false },
                        { data: 'title' },
                        { data: 'type' },
                        { data: 'description', orderable: false, searchable: true },
                        { data: 'status', orderable: false, searchable: false },
                        { data: 'action', orderable: false, searchable: false }
                    ],
                });
            });
        });
    </script>
@endsection
