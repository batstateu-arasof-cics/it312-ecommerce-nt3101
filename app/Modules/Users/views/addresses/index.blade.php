
@extends('layouts.app')

@section('title', 'My Addresses')

@section('content')
<div class="max-w-4xl mx-auto bg-white rounded shadow p-6">

    <div class="flex justify-between items-center mb-6">
        <h1 class="text-xl font-bold">My Address Book</h1>

        <a href="{{ route('account.addresses.create') }}"
           class="bg-gray-900 text-white px-4 py-2 rounded">
            + Add Address
        </a>
    </div>

    @if (session('success'))
        <div class="bg-green-100 text-green-800 p-3 rounded mb-4">
            {{ session('success') }}
        </div>
    @endif

    @if ($addresses->isEmpty())
        <p class="text-gray-500">You haven't added any addresses yet.</p>
    @else
        <div class="space-y-4">
            @foreach ($addresses as $address)
                <div class="border rounded p-4">
                    <div class="flex justify-between items-start">
                        <div>
                            <h2 class="font-semibold">
                                {{ $address->recipient }}
                            </h2>

                            <p class="text-sm text-gray-600">
                                {{ $address->phone }}
                            </p>

                            <p class="mt-2">
                                {{ $address->fullAddress() }}
                            </p>

                            @if ($address->region)
                                <p>{{ $address->region }}</p>
                            @endif

                            @if ($address->is_default)
                                <span class="inline-block mt-2 bg-green-100 text-green-800 px-2 py-1 rounded text-xs">
                                    Default Address
                                </span>
                            @endif
                        </div>

                        <div class="flex flex-col gap-2">
                            <a href="{{ route('account.addresses.edit', $address) }}"
                               class="text-blue-600 underline text-sm">
                                Edit
                            </a>

                            @unless ($address->is_default)
                                <form method="POST"
                                      action="{{ route('account.addresses.default', $address) }}">
                                    @csrf
                                    @method('PATCH')

                                    <button type="submit"
                                            class="text-green-600 underline text-sm">
                                        Set Default
                                    </button>
                                </form>
                            @endunless

                            <form method="POST"
                                  action="{{ route('account.addresses.destroy', $address) }}"
                                  onsubmit="return confirm('Are you sure you want to delete this address?')">
                                @csrf
                                @method('DELETE')

                                <button type="submit"
                                        class="text-red-600 underline text-sm">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="mt-6">
        <a href="{{ route('account.edit') }}" class="underline text-sm">
            Back to Profile
        </a>
    </div>

</div>
@endsection
