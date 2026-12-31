<div style="width: min(18rem, 45vw); margin-inline-start: 0.75rem;">    <x-filament::input.wrapper>
        <x-filament::input.select
            wire:model.live="selectedBranch"
            wire:loading.attr="disabled"
            aria-label="Sucursal activa"
        >
            <option value="">Seleccionar sucursal</option>

            @foreach ($branches as $branch)
                <option value="{{ $branch->id }}">
                    {{ $branch->code }} - {{ $branch->name }}
                </option>
            @endforeach
        </x-filament::input.select>
    </x-filament::input.wrapper>
</div>
