<span data-check class="relative flex items-center">
    <input type="checkbox" {{ $attributes->class('peer absolute inset-0 m-0 w-full h-full opacity-0 appearance-none cursor-pointer') }}>

    <span data-check-box class="pointer-events-none shrink-0 w-[18px] h-[18px] rounded-md border-2 border-line-3 flex items-center justify-center text-white transition-colors peer-checked:bg-primary peer-checked:border-primary peer-checked:[&>svg]:opacity-100 peer-indeterminate:bg-primary peer-indeterminate:border-primary peer-indeterminate:[&>svg]:hidden after:hidden after:w-2 after:h-0.5 after:bg-white after:content-[''] peer-indeterminate:after:block">
        <x-crudPackage::ui.icon name="check" :size="11" :stroke="3" class="opacity-0" />
    </span>
</span>
