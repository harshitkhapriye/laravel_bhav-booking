@extends('layouts.vendors.app')

@section('title', 'Coming Soon - Orders')

@section('content')
    <div class="card border-0 shadow-sm mx-auto mt-4" style="max-width: 520px; border-radius: 14px;">
        <div class="card-body text-center py-5">
            <i class="fa fa-tools text-warning mb-3" style="font-size: 2.2rem;"></i>
            <h4 class="font-weight-bold text-dark mb-2">Coming soon</h4>
            <p class="text-muted mb-4">This feature will be completed in a later phase.</p>
            <a href="{{ route('vendor.orders.list') }}" class="btn btn-primary btn-sm font-weight-bold">
                <i class="fa fa-arrow-left mr-1"></i> Back to Orders
            </a>
        </div>
    </div>
@endsection
