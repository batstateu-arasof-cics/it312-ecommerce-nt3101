@extends('layouts.app')

@section('title', 'Edit product')

@section('content')
<h1 class="text-2xl font-bold mb-6">Edit product</h1>

<form method="POST" action="{{ route('admin.products.update', $product) }}" class="bg-white rounded shadow p-6 max-w-2xl">
    @method('PUT')
    @include('catalog::admin.products._form')
</form>
@endsection
