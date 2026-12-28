<?php

namespace App\Modules\Core\Database\Seeders;

use App\Modules\Core\Models\EmailTemplate;
use Illuminate\Database\Seeder;

class EmailTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            'boat_booking_confirmation' => [
                'de' => ['subject' => 'Buchungsbestätigung {{ booking_reference }}', 'body' => 'Ihre Bootsbuchung {{ booking_reference }} wurde bestätigt.'],
                'en' => ['subject' => 'Booking Confirmation {{ booking_reference }}', 'body' => 'Your boat booking {{ booking_reference }} has been confirmed.'],
                'it' => ['subject' => 'Conferma prenotazione {{ booking_reference }}', 'body' => 'La prenotazione {{ booking_reference }} è stata confermata.'],
            ],
            'boat_booking_second_confirmation' => [
                'de' => ['subject' => 'Treffpunkt für {{ booking_reference }}', 'body' => 'Boot, Skipper und genauer Treffpunkt für {{ booking_reference }}.'],
                'en' => ['subject' => 'Meeting Point For {{ booking_reference }}', 'body' => 'Boat, skipper and exact meeting point for {{ booking_reference }}.'],
                'it' => ['subject' => 'Punto d\'incontro per {{ booking_reference }}', 'body' => 'Barca, skipper e punto d\'incontro esatto per {{ booking_reference }}.'],
            ],
            'boat_boarding_details' => [
                'de' => ['subject' => 'Boarding-Details für {{ booking_reference }}', 'body' => 'Hier sind die Boarding-Details für Ihre Buchung {{ booking_reference }}.'],
                'en' => ['subject' => 'Boarding Details for {{ booking_reference }}', 'body' => 'Here are the boarding details for your booking {{ booking_reference }}.'],
                'it' => ['subject' => "Dettagli dell'imbarco per {{ booking_reference }}", 'body' => "Ecco i dettagli dell'imbarco per la prenotazione {{ booking_reference }}."],
            ],
            'boat_booking_cancellation' => [
                'de' => ['subject' => 'Stornierung {{ booking_reference }}', 'body' => 'Die Buchung {{ booking_reference }} wurde storniert.'],
                'en' => ['subject' => 'Cancellation {{ booking_reference }}', 'body' => 'Booking {{ booking_reference }} has been cancelled.'],
                'it' => ['subject' => 'Cancellazione {{ booking_reference }}', 'body' => 'La prenotazione {{ booking_reference }} è stata cancellata.'],
            ],
            'boat_operator_booking' => [
                'de' => ['subject' => 'Neue Buchung {{ booking_reference }}', 'body' => 'Neue Buchung {{ booking_reference }} für Ihr Boot.'],
                'en' => ['subject' => 'New Booking {{ booking_reference }}', 'body' => 'New booking {{ booking_reference }} for your boat.'],
                'it' => ['subject' => 'Nuova prenotazione {{ booking_reference }}', 'body' => 'Nuova prenotazione {{ booking_reference }} per la vostra barca.'],
            ],
        ];

        foreach ($templates as $code => $locales) {
            foreach ($locales as $locale => $template) {
                EmailTemplate::query()->updateOrCreate(
                    [
                        'template_code' => $code,
                        'locale' => $locale,
                        'version' => 1,
                    ],
                    [
                        ...$template,
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
