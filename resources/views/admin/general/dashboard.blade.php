@extends('layouts.admin.app')

@section('head_css')
<style>
    .my-sub-text {
        font-size: 14px;
        color: #6c757d;
    }
</style>
@endsection

@section('content')
<div class="page-content">
    <div class="container-fluid">
        @include('layouts.admin.breadcrumb')
        <!-- User Statistics -->
        <div class="row">
            <div class="row">
                <div class="col-md-12">
                    <div class="card mini-stats-wid">
                        <div class="card-body">
                            <div class="">
                                <div class="col-md-12 mb-3">
                                    <div class="flex-grow-1">
                                        <div>
                                            <h5>Total Users:  <b>{{ $userCount }}</b></h5>
                                        </div>
                                        {{-- <h4 class="mb-0">{{ $userCount }}</h4> --}}
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="row">
                                        <div class="col-md-3 d-flex justify-content-start">
                                            <div class="mt-2">
                                                <span class="my-sub-text">Free Users: <b>{{ $freeUserCount }}</b></span>
                                            </div>
                                        </div>
                                        <div class="col-md-3 d-flex justify-content-center">
                                            <div class="mt-2">
                                                <span class="my-sub-text">Community: <b>{{ $communityUserCount }}</b></span>
                                            </div>
                                        </div>
                                        <div class="col-md-3 d-flex justify-content-end">
                                            <div class="mt-2">
                                                <span class="my-sub-text">Business: <b>{{ $businessUserCount }}</b></span>
                                            </div>
                                        </div>
                                        <div class="col-md-3 d-flex justify-content-end">
                                            <div class="mini-stat-icon avatar-sm rounded-circle bg-primary">
                                                <span class="avatar-title">
                                                    <i class="bx bx-copy-alt font-size-24"></i>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- User Statistics -->

        <!-- Total Products, Categories, Subcategories -->
        <div class="row">
            <div class="row">
                <!-- Total Products -->
                    <div class="col-md-8">
                        <div class="card mini-stats-wid">
                            <div class="card-body">
                                <div class="">
                                    <div class="col-md-12 mb-3">
                                        <div class="flex-grow-1">
                                            <div>
                                                <h5>Total Products:  <b>{{ $totalProduct }}</b></h5>
                                            </div>
                                            {{-- <h4 class="mb-0">{{ $userCount }}</h4> --}}
                                        </div>
                                    </div>
                                    <div class="col-md-12">
                                        <div class="row">
                                            <div class="col-md-4 d-flex justify-content-start">
                                                <div class="mt-2">
                                                    <span class="my-sub-text">Selling: <b>{{ $sellingProductCount }}</b></span>
                                                </div>
                                            </div>
                                            <div class="col-md-4 d-flex justify-content-center">
                                                <div class="mt-2">
                                                    <span class="my-sub-text">Auction: <b>{{ $auctionProductCount }}</b></span>
                                                </div>
                                            </div>

                                            <div class="col-md-4 d-flex justify-content-end">
                                                <div class="mini-stat-icon avatar-sm rounded-circle bg-primary">
                                                    <span class="avatar-title">
                                                        <i class="bx bx-archive-in font-size-24"></i>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </div>
                    </div>
                <!-- Total Products -->
                <!-- Total Categories -->
                    <div class="col-md-4">
                        <div class="card mini-stats-wid">
                            <div class="card-body">
                                <div class="">
                                    <div class="col-md-12 mb-3">
                                        <div class="flex-grow-1">
                                            <div>
                                                <h5>Category:  <b>{{ $categoryCount }}</b></h5>
                                            </div>
                                            {{-- <h4 class="mb-0">{{ $userCount }}</h4> --}}
                                        </div>
                                    </div>
                                    <div class="col-md-12">
                                        <div class="row">
                                            <div class="col-md-6 d-flex justify-content-start">
                                                <div class="mt-2">
                                                    <span class="my-sub-text">SubCategory: <b>{{ $subCateroryCount }}</b></span>
                                                </div>
                                            </div>
                                            <div class="col-md-6 d-flex justify-content-end">
                                                <div class="mini-stat-icon avatar-sm rounded-circle bg-primary">
                                                    <span class="avatar-title">
                                                        <i class="bx bx-purchase-tag-alt font-size-24"></i>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </div>
                    </div>
                <!-- Total Categories -->
            </div>
        </div>
        <!-- Total Products, Categories, Subcategories -->


        <div class="row">

            <div class="row">
                 <div class="col-md-4">
                    <div class="card mini-stats-wid">
                        <div class="card-body">
                            <div class="d-flex">
                                <div class="flex-grow-1">
                                    <p class="text-muted fw-medium">Total Interest</p>
                                    <h4 class="mb-0">{{ $interestCount }}</h4>
                                </div>
                                <div class="flex-shrink-0 align-self-center">
                                    <div class="avatar-sm rounded-circle bg-primary mini-stat-icon">
                                        <span class="avatar-title">
                                            <i class="bx bx-purchase-tag-alt font-size-24"></i>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card mini-stats-wid">
                        <div class="card-body">
                            <div class="d-flex">
                                <div class="flex-grow-1">
                                    <p class="text-muted fw-medium">Total Banner</p>
                                    <h4 class="mb-0">{{ $bannerCount }}</h4>
                                </div>
                                <div class="flex-shrink-0 align-self-center ">
                                    <div class="avatar-sm rounded-circle bg-primary mini-stat-icon">
                                        <span class="avatar-title">
                                            <i class="bx bx-archive-in font-size-24"></i>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card mini-stats-wid">
                        <div class="card-body">
                            <div class="d-flex">
                                <div class="flex-grow-1">
                                    <p class="text-muted fw-medium">Total Content</p>
                                    <h4 class="mb-0">{{ $contentCount }}</h4>
                                </div>
                                <div class="flex-shrink-0 align-self-center">
                                    <div class="avatar-sm rounded-circle bg-primary mini-stat-icon">
                                        <span class="avatar-title">
                                            <i class="bx bx-purchase-tag-alt font-size-24"></i>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>



            <div class="row">
                <!-- User Registration Trend -->
                <div class="col-md-6">
                    <div class="card shadow rounded-4 h-100">
                        <div class="card-body">
                            <h4 class="card-title mb-4 text-primary">
                                📈 User Registration Trend (Monthly)
                            </h4>
                            <canvas id="userChart" height="120"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Users by Plan -->
                <div class="col-md-6">
                    <div class="card shadow rounded-4 h-100">
                        <div class="card-body">
                            <h4 class="card-title mb-4 text-primary">
                                📊 Total Users by Plan
                            </h4>
                            <canvas id="usersByPlanChart" height="120"></canvas>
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
    const ctx = document.getElementById('userChart').getContext('2d');

    const userChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: [
                'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
                'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'
            ],
            datasets: [{
                label: 'User Registrations',
                data: @json($monthlyUsers),
                borderColor: 'rgba(54, 162, 235, 1)',
                backgroundColor: 'rgba(54, 162, 235, 0.2)',
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false // Hides the legend (button/label above chart)
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    precision: 0
                }
            }
        }
    });

    const ubpc = document.getElementById('usersByPlanChart').getContext('2d');

    new Chart(ubpc, {
        type: 'bar',
        data: {
            labels: ['Free', 'Community', 'Business'],
            datasets: [{
                data: [
                    {{ $finalData[1] }},
                    {{ $finalData[2] }},
                    {{ $finalData[3] }}
                ],
                backgroundColor: [
                    '#4CAF50',
                    '#2196F3',
                    '#FF9800'
                ],
                maxBarThickness: 50,
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: { beginAtZero: true }
            },
            plugins: {
                legend: {
                    display: false
                },
            }
        }
    });
</script>
@endsection
