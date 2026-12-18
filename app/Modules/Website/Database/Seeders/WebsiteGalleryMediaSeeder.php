<?php

namespace App\Modules\Website\Database\Seeders;

use App\Modules\Website\Models\WebsiteGalleryMedia;
use Illuminate\Database\Seeder;

class WebsiteGalleryMediaSeeder extends Seeder
{
    /**
     * Seed the home gallery mosaic from public website images.
     */
    public function run(): void
    {
        $directory = 'images/website';

        $items = [
            [
                'filename' => 'gallery-cove.jpg',
                'caption' => 'Hidden coves',
                'alt' => 'Clear water around a rocky Mediterranean cove',
                'sort_order' => 1,
                'is_wide' => true,
                'is_tall' => true,
            ],
            [
                'filename' => 'gallery-on-deck.jpg',
                'caption' => 'Life on deck',
                'alt' => 'View from a boat deck looking out to open sea',
                'sort_order' => 2,
                'is_wide' => false,
                'is_tall' => true,
            ],
            [
                'filename' => 'gallery-cliff.jpg',
                'caption' => 'Sardinian granite',
                'alt' => 'Granite cliff rising from deep blue water in Sardinia',
                'sort_order' => 3,
                'is_wide' => false,
                'is_tall' => true,
            ],
            [
                'filename' => 'gallery-sunset.jpg',
                'caption' => 'Golden hour',
                'alt' => 'Orange sunset over calm Sardinian sea',
                'sort_order' => 4,
                'is_wide' => false,
                'is_tall' => true,
            ],
            [
                'filename' => 'gallery-shallows.jpg',
                'caption' => 'Turquoise shallows',
                'alt' => 'Turquoise shallow water with boats on the horizon',
                'sort_order' => 5,
                'is_wide' => true,
                'is_tall' => false,
            ],
            [
                'filename' => 'gallery-aerial-coast.jpg',
                'caption' => 'From above',
                'alt' => 'Aerial view of a green rocky headland in turquoise water',
                'sort_order' => 6,
                'is_wide' => false,
                'is_tall' => true,
            ],
            [
                'filename' => 'gallery-anchorage.jpg',
                'caption' => 'Quiet anchorages',
                'alt' => 'Sailing yachts anchored in a calm bay',
                'sort_order' => 7,
                'is_wide' => false,
                'is_tall' => false,
            ],
            [
                'filename' => 'gallery-marina.jpg',
                'caption' => 'Sardinian marinas',
                'alt' => 'Sailboats lined up in a Sardinian marina',
                'sort_order' => 8,
                'is_wide' => false,
                'is_tall' => false,
            ],
        ];

        foreach ($items as $item) {
            WebsiteGalleryMedia::query()->updateOrCreate(
                ['filename' => $item['filename']],
                [
                    'path' => '/'.$directory.'/'.$item['filename'],
                    'caption' => $item['caption'],
                    'alt' => $item['alt'],
                    'sort_order' => $item['sort_order'],
                    'is_wide' => $item['is_wide'],
                    'is_tall' => $item['is_tall'],
                ],
            );
        }
    }
}
