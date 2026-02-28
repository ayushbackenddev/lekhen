@extends('layouts.admin.app')

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            @include('layouts.admin.breadcrumb')

            {{-- TOP SECTION --}}
            <div class="row mb-4">
                {{-- IMAGE --}}
                <div class="col-md-4">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <img
                                src="{{ $data->images->first() ? url($data->images->first()->image) : asset('images/no-image.png') }}"
                                class="img-fluid rounded"
                                style="max-height:260px; object-fit:cover;"
                            >
                        </div>
                    </div>
                </div>

                {{-- BASIC INFO --}}
                <div class="col-md-8">
                    <div class="card h-100">
                        <div class="card-body">
                            <h4 class="mb-2">{{ $data->title ?? '-' }}</h4>

                            <p class="text-muted mb-3">
                                {{ $data->description ?? 'No description available.' }}
                            </p>

                            <div class="row">
                                @if ($data->in_auction==0)
                                    <div class="col-md-4">
                                        <small class="text-muted">Price</small>
                                        <h6>{{ $data->price ?? '-' }} F</h6>
                                    </div>
                                    <div class="col-md-4">
                                        <small class="text-muted">Special Price</small>
                                        <h6>{{ $data->special_price ?? '-' }} F</h6>
                                    </div>
                                @else
                                    <div class="col-md-4">
                                        <small class="text-muted">Bid Start Price</small>
                                        <h6>{{ $data->bid_start_price ?? '-' }} F</h6>
                                    </div>
                                    <div class="col-md-4">
                                        <small class="text-muted">Buy It Now Price</small>
                                        <h6>{{ $data->buy_it_now_price ?? '-' }} F</h6>
                                    </div>
                                @endif

                                {{-- <div class="col-md-4">
                                    <small class="text-muted">Status</small><br>
                                    @if($data->auction_end==1)
                                        <span class="badge bg-danger text-capitalize">
                                            Auction Ended
                                        </span>
                                    @else
                                        <span class="badge bg-success text-capitalize">
                                            {{ $data->product_status }}
                                        </span>
                                    @endif
                                </div> --}}

                                <div class="col-md-4">
                                    <small class="text-muted">Status</small><br>

                                    @php
                                        $now = \Carbon\Carbon::now();
                                        $auctionStart = $data->auction_start_time
                                            ? \Carbon\Carbon::parse($data->auction_start_time)
                                            : null;
                                    @endphp

                                    @if($data->auction_end == 1)
                                        <span class="badge bg-danger text-capitalize">
                                            Auction Ended
                                        </span>
                                    @elseif($auctionStart && $now->lt($auctionStart))
                                        <span class="badge bg-warning text-capitalize">
                                            Scheduled
                                        </span>
                                    @else
                                        <span class="badge bg-success text-capitalize">
                                            {{ $data->product_status }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="row">
                                @if ($data->in_auction==1)
                                    <div class="col-md-4">
                                        <small class="text-muted">Auction Start Time</small>
                                        <h6>{{ \Carbon\Carbon::parse($data->auction_start_time)->format('d M Y h:i a') ?? '-'  }}</h6>
                                    </div>
                                    <div class="col-md-4">
                                        <small class="text-muted">Auction End Time</small>
                                        <h6>{{ \Carbon\Carbon::parse($data->auction_end_time)->format('d M Y h:i a') ?? '-' }}</h6>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- DETAILS GRID --}}
            <div class="card">
                <div class="card-body">
                    <h5 class="mb-3">Product Details</h5>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <strong>Seller</strong><br>
                            {{ optional($data->user)->first_name }} {{ optional($data->user)->last_name }}
                        </div>

                        <div class="col-md-4">
                            <strong>Category</strong><br>
                            {{ $data->category->category_name ?? '-' }}
                        </div>

                        <div class="col-md-4">
                            <strong>Sub Category</strong><br>
                            {{ $data->subcategory->subcategory_name ?? '-' }}
                        </div>

                        <div class="col-md-4">
                            <strong>Quantity</strong><br>
                            {{ $data->quantity ?? '-' }}
                        </div>

                        <div class="col-md-4">
                            <strong>Product Type</strong><br>
                            {{ $data->product_type == 1 ? 'New' : 'Old' }}
                        </div>

                        <div class="col-md-4">
                            <strong>Reject Reason</strong><br>
                            {{ $data->reject_reason ?? '-' }}
                        </div>

                        @if($data->in_auction == 1 && $data->auction_end == 1)
                            @php
                                $winnerName = '-';
                                $winningPrice = '-';
                                $winType = '-';

                                // 🛒 Buy It Now
                                if ($data->buyNowOrder) {
                                    $winnerName = optional($data->buyNowOrder->order->user)->first_name . ' ' .
                                        optional($data->buyNowOrder->order->user)->last_name;

                                    $winningPrice = number_format($data->buy_it_now_price) . ' F';
                                    $winType = 'Buy It Now';
                                }

                                // 🔨 Bid Winner
                                elseif ($data->winningBid) {
                                    $winnerName = optional($data->winningBid->user)->first_name . ' ' .
                                        optional($data->winningBid->user)->last_name;

                                    $winningPrice = number_format($data->winningBid->amount) . ' F';
                                    $winType = 'Bid Won';
                                }
                            @endphp

                            {{-- <div class="row mt-3"> --}}
                                <div class="col-md-4">
                                    <strong>Winner</strong><br>
                                    {{ $winnerName }}
                                </div>

                                <div class="col-md-4">
                                    <strong>Winning Price</strong><br>
                                    {{ $winningPrice }}
                                </div>

                                <div class="col-md-4">
                                    <strong>Winning Type</strong><br>

                                    @if($winType !== '-')
                                        <span class="badge bg-info">{{ $winType }}</span>
                                    @else
                                        {{ $winType }}
                                    @endif
                                </div>
                            {{-- </div> --}}
                        @endif
                    </div>
                </div>
            </div>

            {{-- Product Rating --}}
            <div class="card mt-4">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-1">Product Rating</h5>

                        <div class="d-flex align-items-center gap-3">
                            <h3 class="mb-0">
                                {{ number_format($data->reviews_avg_rating ?? 0, 1) }}
                            </h3>

                            <div>
                                @for($i = 1; $i <= 5; $i++)
                                    <i class="fa fa-star
                                        {{ $i <= round($data->reviews_avg_rating) ? 'text-warning' : 'text-muted' }}">
                                    </i>
                                @endfor

                                <small class="text-muted ms-2">
                                    ({{ $data->reviews->count() }} reviews)
                                </small>
                            </div>
                        </div>
                    </div>

                    @if($data->reviews->isNotEmpty())
                        <button
                            class="btn btn-outline-primary"
                            data-bs-toggle="modal"
                            data-bs-target="#reviewsModal">
                            View Reviews
                        </button>
                    @endif
                </div>
            </div>

            {{-- Seller Rating --}}
            <div class="card mt-4">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-1">Seller Rating</h5>

                        <div class="d-flex align-items-center gap-3">
                            <h3 class="mb-0">
                                {{ number_format($sellerRating->avg_rating ?? 0, 1) }}
                            </h3>

                            <div>
                                @for($i = 1; $i <= 5; $i++)
                                    <i class="fa fa-star
                                        {{ $i <= round($sellerRating->avg_rating ?? 0) ? 'text-warning' : 'text-muted' }}">
                                    </i>
                                @endfor

                                <small class="text-muted ms-2">
                                    ({{ $sellerRating->total ?? 0 }} reviews)
                                </small>
                            </div>
                        </div>
                    </div>

                    @if(($sellerRating->total ?? 0) > 0)
                        <button
                            class="btn btn-outline-primary"
                            data-bs-toggle="modal"
                            data-bs-target="#sellerReviewsModal">
                            View Reviews
                        </button>
                    @endif
                </div>
            </div>

            {{-- PRODUCT ATTRIBUTES --}}
            @if($data->fields->isNotEmpty())
                <div class="card mt-4">
                    <div class="card-body">
                        <h5 class="mb-3">Product Attributes</h5>

                        <table class="table table-bordered mb-0">
                            <tbody>
                            @foreach($data->fields as $field)
                                <tr>
                                    <th width="30%">{{ $field->attribute }}</th>
                                    <td>{{ $field->value }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            {{-- PRODUCT ACTION BUTTONS --}}
            @if ($data->in_auction==0)
                @if($data->product_status !== 'removed')
                    <div class="card mt-4">
                        <div class="card-body d-flex justify-content-between align-items-center">

                            {{-- STATUS --}}
                            @php
                                $badge = [
                                    'active' => 'success',
                                    'pause' => 'warning',
                                    'cancel' => 'secondary',
                                    'removed' => 'danger'
                                ][$data->product_status] ?? 'dark';
                            @endphp

                            {{-- ACTION BUTTONS --}}
                            <div class="d-flex gap-2">

                                {{-- PAUSE --}}
                                @if($data->product_status === 'active')
                                    <button class="btn btn-warning btn-sm px-3 form-control"
                                        onclick="updateStatus('{{ $data->id }}','pause')">
                                        ⏸ Pause
                                    </button>
                                @endif

                                {{-- PLAY --}}
                                @if(in_array($data->product_status, ['pause','cancel']))
                                    <button class="btn btn-success btn-sm px-3 form-control"
                                        onclick="updateStatus('{{ $data->id }}','active')"> ▶ Play
                                    </button>
                                @endif

                                {{-- CANCEL --}}
                                @if(in_array($data->product_status, ['active','pause','cancel']))
                                    <button class="btn btn-outline-secondary btn-sm px-3 form-control"
                                        onclick="updateStatus('{{ $data->id }}','cancel')"> ✖ Cancel
                                    </button>
                                @endif

                                {{-- REMOVE --}}
                                <button class="btn btn-danger btn-sm px-3 form-control"
                                    onclick="updateStatus('{{ $data->id }}','removed')"> 🗑 Remove
                                </button>
                            </div>
                        </div>
                    </div>
                @endif
            @else
                @if($data->auction_end==0)
                    {{-- added by darpan for autction puase play starts --}}
                     <div class="card mt-4">
                        <div class="card-body d-flex justify-content-between align-items-center">

                            {{-- STATUS --}}
                            @php
                                $badge = [
                                    'active' => 'success',
                                    'pause' => 'warning',
                                    'cancel' => 'secondary',
                                    'removed' => 'danger'
                                ][$data->product_status] ?? 'dark';
                            @endphp

                            {{-- ACTION BUTTONS --}}
                            <div class="d-flex gap-2">

                                {{-- PAUSE --}}
                                @if($data->product_status === 'active')
                                    <button class="btn btn-warning btn-sm px-3 form-control"
                                        onclick="updateStatus('{{ $data->id }}','pause')">
                                        ⏸ Pause
                                    </button>
                                @endif

                                {{-- PLAY --}}
                                @if(in_array($data->product_status, ['pause','cancel']))
                                    <button class="btn btn-success btn-sm px-3 form-control"
                                        onclick="updateStatus('{{ $data->id }}','active')"> ▶ Play
                                    </button>
                                @endif

                                {{-- CANCEL --}}
                                @if(in_array($data->product_status, ['active','pause','cancel']))
                                    <button class="btn btn-outline-secondary btn-sm px-3 form-control"
                                        onclick="updateStatus('{{ $data->id }}','cancel')"> ✖ Cancel
                                    </button>
                                @endif

                                {{-- REMOVE --}}
                                <button class="btn btn-danger btn-sm px-3 form-control"
                                    onclick="updateStatus('{{ $data->id }}','removed')"> 🗑 Remove
                                </button>
                            </div>
                        </div>
                    </div>
                    {{-- added by darpan for autction puase play ends --}}
                    <div class="card mt-4">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            {{-- ACTION BUTTONS --}}
                            <div class="d-flex gap-2">
                                {{-- APPROVE --}}
                                @if($data->product_status === 'in_review')
                                    <button
                                        class="btn btn-success btn-sm px-3 approve-btn"
                                        data-id="{{ $data->id }}">
                                        ✔ Approve
                                    </button>
                                @endif

                                {{-- REJECT --}}
                                @if(in_array($data->product_status, ['in_review','active']))
                                    <button
                                        class="btn btn-danger btn-sm px-3 reject-btn"
                                        data-id="{{ $data->id }}">
                                        ✖ Reject
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

            @endif
        </div>
    </div>

    <!-- Reject Product Modal -->
    <div class="modal fade" id="rejectModal" tabindex="-1">
        <div class="modal-dialog">
            <form id="rejectForm">
                @csrf
                <input type="hidden" name="product_id" id="reject_product_id">

                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Reject Product</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <!-- Validation error -->
                        <div class="alert alert-danger d-none" id="reject-error"></div>
                        <div class="mb-3">
                            <label class="form-label">Reason for rejection</label>
                            <textarea name="reject_reason"
                                    class="form-control"
                                    rows="3"
                                    placeholder="Enter reason"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary"
                                data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">
                            Reject
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Delete Review & Rating --}}
    <div class="modal fade" id="reviewsModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">Product Reviews</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    @foreach($data->reviews as $review)
                        <div class="border-bottom pb-3 mb-3">

                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <strong>
                                        {{ optional($review->user)->first_name }}
                                        {{ optional($review->user)->last_name }}
                                    </strong>

                                    <div class="mt-1">
                                        @for($i = 1; $i <= 5; $i++)
                                            <i class="fa fa-star
                                                {{ $i <= $review->rating ? 'text-warning' : 'text-muted' }}">
                                            </i>
                                        @endfor
                                    </div>
                                </div>

                                <button
                                    class="btn btn-sm btn-danger"
                                    onclick="deleteReview({{ $review->id }})">
                                    🗑 Delete
                                </button>
                            </div>

                            <p class="mt-2 mb-1">
                                {{ $review->description }}
                            </p>

                            <small class="text-muted">
                                {{ $review->created_at }}
                            </small>
                        </div>
                    @endforeach
                </div>

            </div>
        </div>
    </div>

    {{-- Seller Review Modal --}}
    <div class="modal fade" id="sellerReviewsModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">Seller Reviews</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    @foreach(
                        \App\Models\Review::where('review_to', $data->user_id)->latest()->get()
                        as $review
                    )
                        <div class="border-bottom pb-3 mb-3">

                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <strong>
                                        {{ optional($review->buyer)->first_name }}
                                        {{ optional($review->buyer)->last_name }}
                                    </strong>

                                    <div>
                                        @for($i = 1; $i <= 5; $i++)
                                            <i class="fa fa-star
                                                {{ $i <= $review->rating ? 'text-warning' : 'text-muted' }}">
                                            </i>
                                        @endfor
                                    </div>
                                </div>

                                <button
                                    class="btn btn-sm btn-danger"
                                    onclick="deleteReview({{ $review->id }})">
                                    🗑 Delete
                                </button>
                            </div>

                            <p class="mt-2 mb-1">{{ $review->description }}</p>

                            <small class="text-muted">
                                {{ $review->created_at }}
                            </small>
                        </div>
                    @endforeach
                </div>

            </div>
        </div>
    </div>
@endsection

@section('page_script')
    <script>
        // Open reject modal
        function openRejectModal(productId) {
            $('#reject_product_id').val(productId);
            $('#rejectModal').modal('show');
        }

        // Approve product
        $(document).on('click', '.approve-btn', function () {
            let productId = $(this).data('id');

            if (!confirm('Are you sure you want to approve this product?')) {
                return;
            }

            $.post("{{ route('admin.products.approve') }}", {
                _token: "{{ csrf_token() }}",
                product_id: productId
            }, function () {
                location.reload();
            });
        });

        // Reject - open modal
        $(document).on('click', '.reject-btn', function () {
            let productId = $(this).data('id');
            $('#reject_product_id').val(productId);
            $('#rejectModal').modal('show');
        });

        // Submit reject form
        $('#rejectForm').on('submit', function (e) {
            e.preventDefault();

            // Reset previous errors
            $('#reject-error').addClass('d-none').html('');
            $('textarea[name="reject_reason"]').removeClass('is-invalid');

            $.ajax({
                url: "{{ route('admin.products.reject') }}",
                type: "POST",
                data: $(this).serialize(),

                success: function () {
                    $('#rejectModal').modal('hide');
                    $('#selling-table').DataTable().ajax.reload(null, false);
                },

                error: function (xhr) {
                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;
                        let html = '<ul>';

                        $.each(errors, function (key, value) {
                            html += `<li>${value[0]}</li>`;
                        });

                        html += '</ul>';

                        // Show error in modal
                        $('#reject-error')
                            .removeClass('d-none')
                            .html(html);

                        // Highlight textarea
                        $('textarea[name="reject_reason"]').addClass('is-invalid');
                    }
                }
            });
        });

        $('#rejectModal').on('hidden.bs.modal', function () {
            $('#rejectForm')[0].reset(); // clear textarea
            $('#reject-error').addClass('d-none').html('');
            $('textarea[name="reject_reason"]').removeClass('is-invalid');
        });

        function updateStatus(productId, status) {
            if (!confirm(`Are you sure you want to ${status.toUpperCase()} this product?`)) {
                return;
            }

            $.ajax({
                url: "{{ route('admin.product.update-status') }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    product_id: productId,
                    status: status
                },
                success: function (res) {
                    toastr.success(res.message);

                    // 🔁 Redirect after remove
                    if (res.status === 'removed' && res.redirect) {
                        window.location.href = res.redirect;
                    } else {
                        location.reload();
                    }
                },
                error: function (xhr) {
                    toastr.error(xhr.responseJSON?.message || 'Something went wrong');
                }
            });
        }

        function deleteReview(reviewId) {
            if (!confirm('Are you sure you want to delete this review?')) {
                return;
            }

            $.ajax({
                url: "{{ route('admin.product.reviews.delete', '') }}/" + reviewId,
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}"
                },
                success: function (res) {
                    toastr.success(res.message);
                    location.reload();
                },
                error: function () {
                    toastr.error('Failed to delete review');
                }
            });
        }
    </script>
@endsection
