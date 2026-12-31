<?php

namespace App\Modules\Provider\Models;

use App\Modules\Provider\Database\Factories\ProviderTypeFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Translatable\HasTranslations;

#[UseFactory(ProviderTypeFactory::class)]
class ProviderType extends Model
{
    /** @use HasFactory<ProviderTypeFactory> */
    use HasFactory;

    use HasTranslations;

    protected $fillable = [
        'code',
        'name',
        'is_active',
    ];

    /** @var list<string> */
    public array $translatable = [
        'name',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsToMany<Provider, $this> */
    public function providers(): BelongsToMany
    {
        return $this->belongsToMany(Provider::class, 'provider_type_assignments');
    }
}
