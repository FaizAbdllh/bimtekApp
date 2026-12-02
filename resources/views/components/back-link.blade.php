@props(['href', 'label' => 'Kembali'])

<div class="mb-4">
    <a href="{{ $href }}" {{ $attributes->merge(['class' => 'inline-flex items-center text-sm font-medium text-gray-600 hover:text-primary-700 transition-colors focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 rounded']) }}>
        <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        {{ $label }}
    </a>
</div>
