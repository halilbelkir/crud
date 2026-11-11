@props([
    'export'  => true,
    'creates' => [],
])

<div data-table-actions {{ $attributes->class('ml-auto flex items-center gap-2.5 flex-none') }}>
    @if ($export)
        <x-crudPackage::ui.datatable.export />
    @endif

    @foreach ($creates as $action)
        <x-crudPackage::ui.datatable.create :create="$action" />
    @endforeach
</div>
