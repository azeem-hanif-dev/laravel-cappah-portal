@extends('components.layouts.app')

@section('content')
    @section('title', 'Add Product')<div class="max-w-3xl"><div class="flex items-center gap-2 text-sm mb-6"><a href="{{ route('products.index') }}" class="text-surface-400 hover:text-primary-500">Products</a><x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300"/><span class="text-surface-700 font-medium">Add New</span></div><h1 class="text-2xl font-bold text-surface-900 mb-8">Add New Product</h1>
    <x-card><form class="space-y-5"><div class="grid grid-cols-1 sm:grid-cols-2 gap-5"><x-form-input label="Product Name" name="name" required icon="package"/><x-form-input label="SKU" name="sku" required/></div><div class="grid grid-cols-1 sm:grid-cols-2 gap-5"><x-form-input label="Price" name="price" placeholder="$0.00" icon="shopping-cart"/><x-form-input label="Stock" name="stock" type="number"/></div><div class="flex items-center justify-end gap-3 pt-4 border-t border-surface-100"><x-button variant="outline" href="{{ route('products.index') }}">Cancel</x-button><x-button variant="primary" type="submit" icon="plus">Add Product</x-button></div></form></x-card></div>

@endsection
