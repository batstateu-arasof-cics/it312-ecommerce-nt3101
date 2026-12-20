
@extends('layouts.app')

@section('title', 'My Profile')

@section('content')
<div class="max-w-lg mx-auto bg-white rounded shadow p-6">
    <h1 class="text-xl font-bold mb-4">My Profile</h1>

    @if (session('success'))
        <div class="bg-green-100 text-green-800 p-3 rounded mb-4">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="bg-red-100 text-red-800 p-3 rounded mb-4">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('account.update') }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-sm mb-1">Full Name</label>
            <input
                type="text"
                name="name"
                value="{{ old('name', $user->name) }}"
                required
                class="w-full border rounded px-3 py-2"
            >
        </div>

        <div>
            <label class="block text-sm mb-1">Email Address</label>
            <input
                type="email"
                name="email"
                value="{{ old('email', $user->email) }}"
                required
                class="w-full border rounded px-3 py-2"
            >
        </div>

        <hr>

        <h2 class="font-semibold">Change Password</h2>
        <p class="text-sm text-gray-500">
            Leave these fields blank if you don't want to change your password.
        </p>

        <div>
            <label class="block text-sm mb-1">New Password</label>
            <input
                type="password"
                name="password"
                class="w-full border rounded px-3 py-2"
            >
        </div>

        <div>
            <label class="block text-sm mb-1">Confirm New Password</label>
            <input
                type="password"
                name="password_confirmation"
                class="w-full border rounded px-3 py-2"
            >
        </div>

        <button
            type="submit"
            class="w-full bg-gray-900 text-white rounded py-2"
        >
            Save Changes
        </button>
    </form>
</div>
@endsection
