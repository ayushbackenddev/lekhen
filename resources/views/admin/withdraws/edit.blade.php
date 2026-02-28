<!-- Modal -->
<div class="modal fade" id="assign_table_modal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form class="" name="main_form" id="main_form" method="post" action="{{route('admin.withdraws.update',$data->id)}}" enctype="multipart/form-data">
                @method('PATCH')
                {!! get_error_html($errors) !!}
                @csrf

                <div class="modal-header">
                    @if($request->action_type == "accepted" )
                    <h5 class="modal-title" id="exampleModalLabel">Accept  Request</h5>
                    @else
                    <h5 class="modal-title" id="exampleModalLabel">Reject  Request</h5>
                    @endif
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action_type" value="{{$request->action_type}}">
                    @if($request->action_type == "accepted" )
                    <p>Are You sure?</p>
                    @else
                    <div class="form-group row mb-3">
                        <label for="rejected_reason" class="col-form-label col-md-3"><span
                                class="text-danger">*</span>Reason</label>
                        <div class="col-md-9">
                            <textarea class="form-control" name="reject_reason" id="rejected_reason"></textarea>
                        </div>
                    </div>
                    @endif


                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>

    </div>

</div>
<script>
    $("#main_form").validate({
        rules: {
            rejected_reason: {
                required: true
            },

        },
        messages: {
            rejected_reason: {
                required: "Please enter reject reason"
            },
        },
        submitHandler: function(form) {
            addOverlay();
            form.submit();
        }
    });
</script>