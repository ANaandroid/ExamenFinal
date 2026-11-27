<x-app-layout>
    <x-slot name="title">Nuevo producto</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Nuevo producto</h2>
    </x-slot>

    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <x-card>
            <form method="POST" action="{{ route('products.store') }}">
                @include('inventory._form')
            </form>
        </x-card>
    </div>
</x-app-layout>
