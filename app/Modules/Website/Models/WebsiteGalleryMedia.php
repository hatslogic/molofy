<?php

namespace App\Modules\Website\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

/**
 * Marketing gallery image shown on the public website.
 *
 * @property int $id
 * @property string $path
 * @property string $filename
 * @property string $caption
 * @property string $alt
 * @property int $sort_order
 * @property bool $is_wide
 * @property bool $is_tall
 * @property-read string $url
 */
class WebsiteGalleryMedia extends Model
{
    protected $table = 'website_gallery_media';

    protected $fillable = [
        'path',
        'filename',
        'caption',
        'alt',
        'sort_order',
        'is_wide',
        'is_tall',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_wide' => 'boolean',
            'is_tall' => 'boolean',
        ];
    }

    /**
     * Order gallery items by sort_order then id.
     *
     * @param  Builder<WebsiteGalleryMedia>  $query
     * @return Builder<WebsiteGalleryMedia>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Public image URL resolved from the stored root-relative path.
     *
     * @return Attribute<string, never>
     */
    protected function url(): Attribute
    {
        return Attribute::make(
            get: fn (): string => asset(ltrim($this->path, '/')),
        );
    }
}
