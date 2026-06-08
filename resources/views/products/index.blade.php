@extends('components.layouts.app')

@section('content')
    @section('title', 'Products')<div class="flex items-center justify-between mb-6"><div><h1 class="text-2xl font-bold text-surface-900">Products</h1><p class="text-sm text-surface-500 mt-1">Manage product catalog and inventory</p></div><x-button variant="primary" size="sm" icon="plus" href="{{ route('products.create') }}">Add Product</x-button></div>
    <x-card padding="p-0"><x-data-table :headers="['name'=>'Product Name','sku'=>'SKU','category'=>'Category','price'=>'Price','stock'=>'Stock','status'=>'Status']" :rows="[['name'=>'Widget Pro','sku'=>'WP-001','category'=>'Widgets','price'=>'$49.99','stock'=>'1,250','status'=>'Active'],['name'=>'Housing V2','sku'=>'HV-002','category'=>'Housing','price'=>'$89.00','stock':'340','status'=>'Active'],['name'=>'Bottle 500ml','sku'=>'BT-500','category'=>'Containers','price'=>'$12.50','stock':'5,800','status'=>'Active'],['name'=>'Seal Ring','sku'=>'SR-010','category'=>'Seals','price'=>'$3.99','stock':'12,000','status':'Discontinued']]"/></x-card>

@endsection
