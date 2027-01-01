<?php

namespace App\Models;

use App\Enums\DocumentType;
use App\Enums\PatientSex;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'organization_id',
    'first_names',
    'last_names',
    'document_type',
    'document_number',
    'birth_date',
    'sex',
    'phone',
    'email',
    'address',
    'is_active',
])]
class Patient extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'sex' => PatientSex::class,
            'document_type' => DocumentType::class,
            'is_active' => 'boolean',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    protected function fullName(): Attribute
    {
        return Attribute::make(
            get: fn(): string => "{$this->first_names} {$this->last_names}",
        );
    }

    protected function age(): Attribute
    {
        return Attribute::make(
            get: fn(): ?int => $this->birth_date?->age,
        );
    }
}
