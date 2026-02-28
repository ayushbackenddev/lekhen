@extends('layouts.admin.app')

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <h4 class="card-title mb-3">Seller Achievements</h4>

                            <form method="GET" class="row g-2 mb-3">
                                <div class="col-auto">
                                    <select name="year" class="form-control">
                                        @for($y = now()->year; $y >= now()->year - 5; $y--)
                                            <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                                        @endfor
                                    </select>
                                </div>
                                <div class="col-auto">
                                    <select name="quarter" class="form-control">
                                        @for($q = 1; $q <= 4; $q++)
                                            <option value="{{ $q }}" {{ $quarter == $q ? 'selected' : '' }}>Q{{ $q }}</option>
                                        @endfor
                                    </select>
                                </div>
                                <div class="col-auto">
                                    <button class="btn btn-primary">Filter</button>
                                </div>
                            </form>

                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Badge</th>
                                            <th>Seller</th>
                                            <th>Total Score</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($achievements as $ach)
                                            <tr>
                                                <td>{{ $ach->badge }}</td>
                                                <td>{{ $sellers[$ach->seller_id] ?? 'N/A' }}</td>
                                                <td>{{ $ach->total_score }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="3">No records found</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
