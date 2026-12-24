@extends('layouts.app')

@section('title', 'Add product')

@section('content')
<h1 class="text-2xl font-bold mb-6">Add product</h1>

<form method="POST" action="{{ route('admin.products.store') }}" class="bg-white rounded shadow p-6 max-w-2xl">
    @include('catalog::admin.products._form')
</form>
@endsection
