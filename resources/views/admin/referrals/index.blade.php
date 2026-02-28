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
                            <h4 class="card-title">Referrals</h4>
                            <table id="referrals-table" class="table table-bordered dt-responsive nowrap w-100">
                                <thead>
                                <tr>
                                    <th>#ID</th>
                                    <th>Referrer Name</th>
                                    <th>Referral Code</th>
                                    <th>Amount</th>
                                    {{-- <th>Status</th> --}}
                                    <th>Created At</th>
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
            $('#referrals-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('admin.referrals.index') }}',
                },
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'referrer' },
                    { data: 'referral_code' },
                    { data: 'reward_amount' },
                    // { data: 'status', orderable: false, searchable: false },
                    { data: 'created_at' }
                ]
            });
        });
    </script>
@endsection
