<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Forms\Components\CheckboxList;
use Spatie\Permission\Models\Role;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nombre completo')
                    ->required()
                    ->maxLength(255),

                TextInput::make('email')
                    ->label('Correo electrónico')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),

                TextInput::make('password')
                    ->label('Contraseña')
                    ->password()
                    ->revealable()
                    ->minLength(12)
                    ->formatStateUsing(fn() => null)
                    ->required(fn(string $operation): bool => $operation === 'create')
                    ->dehydrated(fn(?string $state): bool => filled($state))
                    ->helperText('Dejar vacío para conservar la contraseña actual.'),

                Toggle::make('is_active')
                    ->label('Activo')
                    ->default(true)
                    ->disabled(fn(?User $record): bool => $record?->id === auth()->id()),

                CheckboxList::make('roles')
                    ->label('Roles asignados')
                    ->relationship('roles', 'name')
                    ->columns(2)
                    ->columnSpanFull()
                    ->visible(
                        fn(): bool =>
                            auth()->user()->can('assignRoles', User::class)
                    )
                    ->disabled(fn(?User $record): bool => $record?->id === auth()->id())
                    ->saveRelationshipsUsing(function (User $record, ?array $state): void {
                        abort_unless(
                            auth()->user()->can('assignRoles', User::class),
                            403
                        );
                        if ($record->id === auth()->id()) {
                            return;
                        }

                        $record->syncRoles(
                            Role::query()
                                ->where('guard_name', 'web')
                                ->whereIn('id', $state ?? [])
                                ->get()
                        );
                    }),

                CheckboxList::make('branches')
                    ->label('Sucursales asignadas')
                    ->visible(
                        fn(): bool =>
                            auth()->user()->can('assignBranches', User::class)
                    )
                    ->relationship('branches', 'name')
                    ->searchable()
                    ->columns(2)
                    ->columnSpanFull()
                    ->helperText('El superadministrador tiene acceso global.'),
            ]);
    }
}
