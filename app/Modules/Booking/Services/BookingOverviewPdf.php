<?php

namespace App\Modules\Booking\Services;

use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingItem;
use App\Modules\Website\Services\WebsiteCatalogService;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Builds the printable booking overview as a PDF for guest booking emails.
 */
class BookingOverviewPdf
{
    /**
     * Create the booking overview PDF service.
     */
    public function __construct(
        private readonly BookingTicketService $tickets,
        private readonly WebsiteBookingService $bookings,
        private readonly WebsiteCatalogService $catalog,
    ) {}

    /**
     * Safe attachment name for the booking overview.
     */
    public function filename(BoatBooking $booking): string
    {
        $reference = preg_replace('/[^A-Za-z0-9-]/', '', (string) $booking->booking_reference) ?: 'booking';

        return 'booking-overview-'.$reference.'.pdf';
    }

    /**
     * Render the booking overview in the given language.
     */
    public function render(BoatBooking $booking, string $locale): string
    {
        $booking->loadMissing(['contactDetail', 'items.experienceCategory', 'departure.experience', 'departure.boat', 'ticket']);
        $previousLocale = app()->getLocale();
        app()->setLocale($locale);

        try {
            return Pdf::setOption([
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
                'isJavascriptEnabled' => false,
                'isFontSubsettingEnabled' => true,
            ])->loadView('pdf.booking-overview', $this->viewData($booking, $locale))->output();
        } finally {
            app()->setLocale($previousLocale);
        }
    }

    /**
     * Prepare the confirmation page details for the PDF view.
     *
     * @return array<string, mixed>
     */
    private function viewData(BoatBooking $booking, string $locale): array
    {
        $departure = $booking->departure;
        $contact = $booking->contactDetail;
        $experience = $this->catalog->detailForBooking($booking);
        $quote = $this->bookings->quoteFromBooking($booking);
        $qr = $booking->ticket === null ? '' : $this->tickets->payload($booking->ticket);

        $date = $departure->departure_at->copy()->setTimezone((string) ($departure->boat->timezone ?: config('app.timezone')));
        $date->locale($locale);
        $longDate = $date->isoFormat('dddd, D MMMM YYYY');
        $boardingTime = trim((string) strtok($experience['time'], '–-'));
        $reference = (string) $booking->booking_reference;
        $firstName = (string) $contact?->first_name;
        $leadGuest = trim($firstName.' '.$contact?->last_name);
        $email = (string) $contact?->email;
        $address = implode(', ', array_filter([
            $contact?->address_line_1,
            trim($contact?->postal_code.' '.$contact?->city),
            WebsiteBookingService::countryLabel($contact?->country_code),
        ]));

        $prices = [];

        foreach ($quote['lines'] as $line) {
            $prices[] = ['label' => $line['label'], 'detail' => $line['detail'], 'amount' => $line['lineTotal']['formatted']];
        }

        return [
            'locale' => $locale,
            'thankYou' => $this->translate('Thank you, {name}! Your day on the water is booked.', ['name' => $firstName]),
            'received' => __('We have received your booking for'),
            'on' => __('on'),
            'sentTo' => __('A confirmation would be sent to'),
            'email' => $email,
            'longDate' => $longDate,
            'reference' => $reference,
            'qr' => $qr === '' ? null : $this->qrImage($qr),
            'pass' => [
                __('Reference') => $reference,
                __('Date') => $date->isoFormat('D MMM YYYY'),
                __('Boarding') => $boardingTime,
                __('Guests') => $quote['guests'],
                __('Lead Guest') => $leadGuest,
            ],
            'experience' => $experience,
            'image' => $this->localImage($experience['gallery'][0] ?? null),
            'vessel' => $this->translate('{vessel} · up to {count} guests', ['vessel' => $experience['vessel'], 'count' => $experience['capacity']]),
            'details' => [
                __('Date') => [$longDate, ''],
                __('Time') => [$experience['time'], $experience['duration'] === '' ? '' : "({$experience['duration']})"],
                __('Guests') => [
                    $this->guestSummary($booking, $experience['adultLabel'], $experience['childLabel']),
                    '· '.$this->translate('{count} in total', ['count' => $quote['guests']]),
                ],
                __('Departure') => [$experience['departure'], ''],
            ],
            'contact' => array_filter([
                __('Name') => $leadGuest,
                __('Email') => $email,
                __('Phone') => $contact?->mobile_number,
                __('Address') => $address,
                __('Special Requests') => $booking->special_requests,
            ]),
            'prices' => $prices,
            'totals' => [
                [__('Booking Total'), $quote['total']['formatted'], 'total'],
                [__('Deposit (Paid Online)'), $quote['deposit']['formatted'], ''],
                [__('Pay on Site (Cash or Card)'), $quote['balance']['formatted'], 'due'],
            ],
            'steps' => [
                __('Check Your Inbox') => __('Your booking confirmation and meeting-point details would arrive by email.'),
                __('Arrive 20 Minutes Early') => $this->translate(
                    'The exact meeting point in {location} is shared on the day of departure. Be there before {time} and show your QR code to board.',
                    ['location' => $experience['location'], 'time' => $boardingTime],
                ),
                __('Pay the Rest on Site') => $this->translate(
                    '{amount} in cash or by card. Bring swimwear, a towel and sun protection.',
                    ['amount' => $quote['balance']['formatted']],
                ),
            ],
        ];
    }

    /**
     * Translate a website label and fill its {placeholder} values.
     *
     * @param  array<string, int|string>  $values
     */
    private function translate(string $key, array $values): string
    {
        $text = __($key);
        $replacements = [];

        foreach ($values as $name => $value) {
            $replacements['{'.$name.'}'] = (string) $value;
        }

        return strtr(is_string($text) ? $text : $key, $replacements);
    }

    /**
     * Guest counts from the tickets that are still active.
     */
    private function guestSummary(BoatBooking $booking, string $adultLabel, string $childLabel): string
    {
        $adults = 0;
        $children = 0;

        foreach ($booking->items as $item) {
            /** @var BoatBookingItem $item */
            $remaining = max(0, (int) $item->quantity - (int) $item->cancelled_quantity);

            if ($item->experienceCategory?->code === 'child') {
                $children += $remaining;
            } else {
                $adults += $remaining;
            }
        }

        return "{$adults} {$adultLabel}".($children > 0 ? ", {$children} {$childLabel}" : '');
    }

    /**
     * Local file path of a public JPEG, PNG or WebP gallery image, or null when it is missing or unsafe.
     */
    private function localImage(?string $url): ?string
    {
        $url = str_replace("\0", '', (string) $url);
        $storageUrl = rtrim((string) config('filesystems.disks.public.url'), '/');
        $stored = str_starts_with($url, "{$storageUrl}/");
        $root = (string) realpath($stored ? storage_path('app/public') : public_path());
        $file = realpath($root.($stored ? substr($url, strlen($storageUrl)) : $url));

        if ($root === '' || $file === false || ! is_file($file) || ! str_starts_with($file, $root.DIRECTORY_SEPARATOR)) {
            return null;
        }

        $image = @getimagesize($file);

        return $image !== false && in_array($image[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) ? $file : null;
    }

    /**
     * Build an embedded SVG image of the boarding QR code.
     */
    private function qrImage(string $payload): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(300, 2), new SvgImageBackEnd));
        $svg = $writer->writeString($payload, Encoder::DEFAULT_BYTE_MODE_ENCODING, ErrorCorrectionLevel::M());

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
