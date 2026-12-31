<div class="py-4 text-center text-xs text-gray-500 dark:text-gray-400">
    <p>
        {{ config('app.name') }}
        &copy; {{ now()->year }}
    </p>

    <p class="mt-1">
        Versión {{ config('system.version') }}
    </p>
</div>
