
@extends('layouts.app')

@section('title', 'Sales Report')

@section('content')
@include('dashboard::partials.admin-menu')
<div class="mb-6">
    <h1 class="text-2xl font-bold">Sales Report</h1>
    <p class="text-sm text-gray-500">View sales figures within a selected date range.</p>
</div>

{{-- Date range filter --}}
<section class="bg-white rounded shadow p-4 mb-6">
    <form method="GET" action="{{ route('admin.reports.sales') }}">
        <div class="grid md:grid-cols-3 gap-4 items-end">
            <div>
                <label for="from" class="block text-sm font-medium mb-1">
                    Start date
                </label>
                <input
                    type="date"
                    id="from"
                    name="from"
                    value="{{ $validated['from'] ?? '' }}"
                    class="w-full border rounded p-2"
                >
            </div>

            <div>
                <label for="to" class="block text-sm font-medium mb-1">
                    End date
                </label>
                <input
                    type="date"
                    id="to"
                    name="to"
                    value="{{ $validated['to'] ?? '' }}"
                    class="w-full border rounded p-2"
                >
            </div>

            <div>
                <button
                    type="submit"
                    class="bg-blue-600 text-white rounded px-4 py-2 hover:bg-blue-700"
                >
                    Filter report
                </button>

                <a href="{{ route('admin.reports.sales') }}"
                  class="inline-block ml-2 text-gray-600 hover:underline"
                >
                    Reset
                </a>
                <a href="{{ route('admin.reports.export', request()->query()) }}"
                  class="inline-block ml-2 bg-green-600 text-white rounded px-4 py-2 hover:bg-green-700"
                  >
                    Export CSV
                </a>
            </div>
        </div>

        @if ($errors->any())
            <div class="text-red-600 text-sm mt-3">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif
    </form>
</section>

{{-- Sales summary --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
    <div class="bg-white rounded shadow p-4">
        <p class="text-sm text-gray-500">Total sales</p>
        <p class="text-2xl font-bold">
            ₱{{ number_format($summary['total_sales'], 2) }}
        </p>
    </div>

    <div class="bg-white rounded shadow p-4">
        <p class="text-sm text-gray-500">Total orders</p>
        <p class="text-2xl font-bold">
            {{ $summary['order_count'] }}
        </p>
    </div>
</div>

<a href="{{ route('admin.dashboard') }}"
   class="text-blue-600 hover:underline">
    Back to dashboard
</a>
@endsection
