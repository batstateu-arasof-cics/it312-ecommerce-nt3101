
@extends('layouts.app')

@section('title', 'Edit Address')

@section('content')
<div class="max-w-lg mx-auto bg-white rounded shadow p-6">

    <h1 class="text-xl font-bold mb-4">Edit Address</h1>

    @if ($errors->any())
        <div class="bg-red-100 text-red-800 p-3 rounded mb-4">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('account.addresses.update', $address) }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-sm mb-1">Recipient Name</label>
            <input type="text" name="recipient" value="{{ old('recipient', $address->recipient) }}" required class="w-full border rounded px-3 py-2">
        </div>

        <div>
            <label class="block text-sm mb-1">Phone Number</label>
            <input type="text" name="phone" value="{{ old('phone', $address->phone) }}" required class="w-full border rounded px-3 py-2">
        </div>

        <div>
            <label class="block text-sm mb-1">Street Address</label>
            <input type="text" name="street" value="{{ old('street', $address->street) }}" required class="w-full border rounded px-3 py-2">
        </div>

        <div>
            <label class="block text-sm mb-1">Barangay</label>
            <input type="text" name="barangay" value="{{ old('barangay', $address->barangay) }}" class="w-full border rounded px-3 py-2">
        </div>

        <div>
            <label class="block text-sm mb-1">City</label>
            <input type="text" name="city" value="{{ old('city', $address->city) }}" required class="w-full border rounded px-3 py-2">
        </div>

        <div>
            <label class="block text-sm mb-1">Province</label>
            <input type="text" name="province" value="{{ old('province', $address->province) }}" required class="w-full border rounded px-3 py-2">
        </div>

        <div>
            <label class="block text-sm mb-1">Region</label>
            <input type="text" name="region" value="{{ old('region', $address->region) }}" class="w-full border rounded px-3 py-2">
        </div>

        <div>
            <label class="block text-sm mb-1">Postal Code</label>
            <input type="text" name="postal_code" value="{{ old('postal_code', $address->postal_code) }}" class="w-full border rounded px-3 py-2">
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input
                type="checkbox"
                name="is_default"
                value="1"
                {{ old('is_default', $address->is_default) ? 'checked' : '' }}
            >
            Set as default address
        </label>

        <button type="submit" class="w-full bg-gray-900 text-white rounded py-2">
            Update Address
        </button>

        <a href="{{ route('account.addresses.index') }}" class="block text-center underline text-sm">
            Cancel
        </a>
    </form>
</div>
@endsection
