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
                            <h4 class="card-title">All </h4>
                            <table id="user-table" class="table table-bordered dt-responsive nowrap w-100">
                                <thead>
                                <tr>
                                    
                                        <th>#ID</th>
                                        <th>User Info</th>
                                        <th>Amount</th>
                                        <th>Bank Name</th>
                                        <th>Bank Account</th>
                                        <th>IFSC Code</th>
                                        <th>Action</th>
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
        <div id="verify_action_modal_div"></div>
    </div>
@endsection

@section('page_script')
    <script>
        $(function() {
            $('#user-table').DataTable({
                processing: true,
                serverSide: true,
              ajax: {
                url: '{{ route('admin.withdraws.index') }}',
        },

                  columns: [{
                                data: 'DT_RowIndex',
                                name: 'DT_RowIndex',
                                orderable: false,
                                searchable: false
                            },
                    { data: 'user_details', orderable: false, searchable: false },
                    { data: 'amount' },
                    { data: 'bank_number' },
                    { data: 'bank_name' },
                    { data: 'isfc_code' },
                    // { data: 'status', orderable: false, searchable: false },
                    { data: 'action', orderable: false, searchable: false }
                ]
            });
             $('#lang').change(function(){
            oTable.draw();
        });
        });
function changeHoststatus(thisObj,action_type="accept"){
        var $this = $(thisObj);
        $.ajax({
            url: $this.attr('data-url'),
            dataType: 'html',
            data: {
                id: $this.attr('data-id'),
                url: $this.attr('data-url'),
                action_type: action_type
            },
            success: function(r) {
                $("#verify_action_modal_div").html(r);
                $("#assign_table_modal").modal('show');
            }
        });
    }
      

         
    </script>
@endsection






                                      