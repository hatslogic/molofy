<?php

use App\Modules\Boat\Models\Boat;
use App\Modules\Boat\Models\BoatAmenityCatalog;
use App\Modules\Boat\Models\BoatImage;
use App\Modules\Boat\Models\BoatType;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingCancellation;
use App\Modules\Booking\Models\BoatBookingCancellationItem;
use App\Modules\Booking\Models\BoatBookingCheckIn;
use App\Modules\Booking\Models\BoatBookingConsent;
use App\Modules\Booking\Models\BoatBookingContactDetail;
use App\Modules\Booking\Models\BoatBookingHold;
use App\Modules\Booking\Models\BoatBookingItem;
use App\Modules\Booking\Models\BoatBookingMove;
use App\Modules\Booking\Models\BoatBookingNote;
use App\Modules\Booking\Models\BoatBookingTicket;
use App\Modules\Booking\Models\BoatEmailNotification;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Models\EmailTemplate;
use App\Modules\Core\Models\LegalDocument;
use App\Modules\Experience\Models\BoatCategoryPrice;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Experience\Models\BoatExperienceCategory;
use App\Modules\Experience\Models\BoatExperienceImage;
use App\Modules\Experience\Models\BoatExperienceItinerary;
use App\Modules\Experience\Models\BoatExperienceListItem;
use App\Modules\Experience\Models\BoatExperienceSeason;
use App\Modules\Experience\Models\BoatExperienceType;
use App\Modules\Payments\Models\BoatPayment;
use App\Modules\Payments\Models\BoatRefund;
use App\Modules\Payments\Models\PaymentWebhookEvent;
use App\Modules\Provider\Models\BoatProviderScanAccess;
use App\Modules\Provider\Models\Provider;
use App\Modules\Provider\Models\ProviderAddress;
use App\Modules\Provider\Models\ProviderType;
use App\Modules\Provider\Models\ProviderUser;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

test('boat module models define all expected relationships', function () {
    $boat = new Boat;
    $amenity = new BoatAmenityCatalog;
    $image = new BoatImage;
    $type = new BoatType;

    expect($boat->provider())->toBeInstanceOf(BelongsTo::class)
        ->and($boat->boatType())->toBeInstanceOf(BelongsTo::class)
        ->and($boat->images())->toBeInstanceOf(HasMany::class)
        ->and($boat->amenities())->toBeInstanceOf(BelongsToMany::class)
        ->and($boat->experiences())->toBeInstanceOf(HasMany::class)
        ->and($boat->departures())->toBeInstanceOf(HasMany::class)
        ->and($boat->depositSettings())->toBeInstanceOf(HasMany::class)
        ->and($amenity->boats())->toBeInstanceOf(BelongsToMany::class)
        ->and($image->boat())->toBeInstanceOf(BelongsTo::class)
        ->and($type->boats())->toBeInstanceOf(HasMany::class);
});

test('experience module models define all expected relationships', function () {
    $experience = new BoatExperience;
    $departure = new BoatDeparture;
    $category = new BoatExperienceCategory;
    $categoryPrice = new BoatCategoryPrice;
    $image = new BoatExperienceImage;
    $itinerary = new BoatExperienceItinerary;
    $listItem = new BoatExperienceListItem;
    $season = new BoatExperienceSeason;
    $type = new BoatExperienceType;

    expect($experience->boat())->toBeInstanceOf(BelongsTo::class)
        ->and($experience->experienceType())->toBeInstanceOf(BelongsTo::class)
        ->and($experience->itineraries())->toBeInstanceOf(HasMany::class)
        ->and($experience->includedItems())->toBeInstanceOf(HasMany::class)
        ->and($experience->bringItems())->toBeInstanceOf(HasMany::class)
        ->and($experience->images())->toBeInstanceOf(HasMany::class)
        ->and($experience->categories())->toBeInstanceOf(HasMany::class)
        ->and($experience->seasons())->toBeInstanceOf(HasMany::class)
        ->and($experience->depositSettings())->toBeInstanceOf(HasMany::class)
        ->and($experience->departures())->toBeInstanceOf(HasMany::class)
        ->and($departure->experience())->toBeInstanceOf(BelongsTo::class)
        ->and($departure->boat())->toBeInstanceOf(BelongsTo::class)
        ->and($departure->bookings())->toBeInstanceOf(HasMany::class)
        ->and($departure->holds())->toBeInstanceOf(HasMany::class)
        ->and($departure->cancellations())->toBeInstanceOf(HasMany::class)
        ->and($departure->checkIns())->toBeInstanceOf(HasMany::class)
        ->and($departure->movesFrom())->toBeInstanceOf(HasMany::class)
        ->and($departure->movesTo())->toBeInstanceOf(HasMany::class)
        ->and($category->experience())->toBeInstanceOf(BelongsTo::class)
        ->and($category->prices())->toBeInstanceOf(HasMany::class)
        ->and($category->bookingItems())->toBeInstanceOf(HasMany::class)
        ->and($categoryPrice->experienceCategory())->toBeInstanceOf(BelongsTo::class)
        ->and($categoryPrice->season())->toBeInstanceOf(BelongsTo::class)
        ->and($image->experience())->toBeInstanceOf(BelongsTo::class)
        ->and($itinerary->experience())->toBeInstanceOf(BelongsTo::class)
        ->and($listItem->experience())->toBeInstanceOf(BelongsTo::class)
        ->and($season->experience())->toBeInstanceOf(BelongsTo::class)
        ->and($season->prices())->toBeInstanceOf(HasMany::class)
        ->and($type->experiences())->toBeInstanceOf(HasMany::class);
});

test('booking module models define all expected relationships', function () {
    $booking = new BoatBooking;
    $cancellation = new BoatBookingCancellation;
    $cancellationItem = new BoatBookingCancellationItem;
    $checkIn = new BoatBookingCheckIn;
    $consent = new BoatBookingConsent;
    $contact = new BoatBookingContactDetail;
    $hold = new BoatBookingHold;
    $item = new BoatBookingItem;
    $move = new BoatBookingMove;
    $note = new BoatBookingNote;
    $ticket = new BoatBookingTicket;
    $notification = new BoatEmailNotification;

    expect($booking->departure())->toBeInstanceOf(BelongsTo::class)
        ->and($booking->contactDetail())->toBeInstanceOf(HasOne::class)
        ->and($booking->customer())->toBeInstanceOf(BelongsTo::class)
        ->and($booking->items())->toBeInstanceOf(HasMany::class)
        ->and($booking->payments())->toBeInstanceOf(HasMany::class)
        ->and($booking->holds())->toBeInstanceOf(HasMany::class)
        ->and($booking->moves())->toBeInstanceOf(HasMany::class)
        ->and($booking->checkIns())->toBeInstanceOf(HasMany::class)
        ->and($booking->notes())->toBeInstanceOf(HasMany::class)
        ->and($booking->consents())->toBeInstanceOf(HasMany::class)
        ->and($booking->notifications())->toBeInstanceOf(HasMany::class)
        ->and($booking->ticket())->toBeInstanceOf(HasOne::class)
        ->and($booking->cancellations())->toBeInstanceOf(HasMany::class)
        ->and($cancellation->booking())->toBeInstanceOf(BelongsTo::class)
        ->and($cancellation->departure())->toBeInstanceOf(BelongsTo::class)
        ->and($cancellation->cancelledBy())->toBeInstanceOf(BelongsTo::class)
        ->and($cancellation->cancellationItems())->toBeInstanceOf(HasMany::class)
        ->and($cancellation->refunds())->toBeInstanceOf(HasMany::class)
        ->and($cancellationItem->cancellation())->toBeInstanceOf(BelongsTo::class)
        ->and($cancellationItem->bookingItem())->toBeInstanceOf(BelongsTo::class)
        ->and($checkIn->booking())->toBeInstanceOf(BelongsTo::class)
        ->and($checkIn->departure())->toBeInstanceOf(BelongsTo::class)
        ->and($checkIn->provider())->toBeInstanceOf(BelongsTo::class)
        ->and($checkIn->checkedInBy())->toBeInstanceOf(BelongsTo::class)
        ->and($checkIn->undoneBy())->toBeInstanceOf(BelongsTo::class)
        ->and($consent->booking())->toBeInstanceOf(BelongsTo::class)
        ->and($contact->booking())->toBeInstanceOf(BelongsTo::class)
        ->and($hold->booking())->toBeInstanceOf(BelongsTo::class)
        ->and($hold->departure())->toBeInstanceOf(BelongsTo::class)
        ->and($item->booking())->toBeInstanceOf(BelongsTo::class)
        ->and($item->experienceCategory())->toBeInstanceOf(BelongsTo::class)
        ->and($item->cancellationItems())->toBeInstanceOf(HasMany::class)
        ->and($move->booking())->toBeInstanceOf(BelongsTo::class)
        ->and($move->oldDeparture())->toBeInstanceOf(BelongsTo::class)
        ->and($move->newDeparture())->toBeInstanceOf(BelongsTo::class)
        ->and($move->movedBy())->toBeInstanceOf(BelongsTo::class)
        ->and($note->booking())->toBeInstanceOf(BelongsTo::class)
        ->and($note->user())->toBeInstanceOf(BelongsTo::class)
        ->and($ticket->booking())->toBeInstanceOf(BelongsTo::class)
        ->and($notification->booking())->toBeInstanceOf(BelongsTo::class)
        ->and($notification->provider())->toBeInstanceOf(BelongsTo::class)
        ->and($notification->template())->toBeInstanceOf(BelongsTo::class);
});

test('provider, payments, and core models define all expected relationships and casts', function () {
    $provider = new Provider;
    $address = new ProviderAddress;
    $providerType = new ProviderType;
    $providerUser = new ProviderUser;
    $scanAccess = new BoatProviderScanAccess;
    $payment = new BoatPayment;
    $refund = new BoatRefund;
    $webhook = new PaymentWebhookEvent;
    $auditLog = new AuditLog;
    $emailTemplate = new EmailTemplate;
    $legalDocument = new LegalDocument;

    expect($provider->boats())->toBeInstanceOf(HasMany::class)
        ->and($provider->users())->toBeInstanceOf(BelongsToMany::class)
        ->and($provider->providerTypes())->toBeInstanceOf(BelongsToMany::class)
        ->and($provider->memberships())->toBeInstanceOf(HasMany::class)
        ->and($provider->addresses())->toBeInstanceOf(HasMany::class)
        ->and($provider->scanAccess())->toBeInstanceOf(HasOne::class)
        ->and($provider->checkIns())->toBeInstanceOf(HasMany::class)
        ->and($provider->notifications())->toBeInstanceOf(HasMany::class)
        ->and($provider->auditLogs())->toBeInstanceOf(HasMany::class)
        ->and($address->provider())->toBeInstanceOf(BelongsTo::class)
        ->and($providerType->providers())->toBeInstanceOf(BelongsToMany::class)
        ->and($providerUser->provider())->toBeInstanceOf(BelongsTo::class)
        ->and($providerUser->user())->toBeInstanceOf(BelongsTo::class)
        ->and($scanAccess->provider())->toBeInstanceOf(BelongsTo::class)
        ->and($scanAccess->renewedBy())->toBeInstanceOf(BelongsTo::class)
        ->and($payment->booking())->toBeInstanceOf(BelongsTo::class)
        ->and($payment->refunds())->toBeInstanceOf(HasMany::class)
        ->and($refund->payment())->toBeInstanceOf(BelongsTo::class)
        ->and($refund->cancellation())->toBeInstanceOf(BelongsTo::class)
        ->and($refund->initiatedBy())->toBeInstanceOf(BelongsTo::class)
        ->and($webhook->getCasts())->toHaveKey('received_at')
        ->and($auditLog->user())->toBeInstanceOf(BelongsTo::class)
        ->and($auditLog->provider())->toBeInstanceOf(BelongsTo::class)
        ->and($emailTemplate->notifications())->toBeInstanceOf(HasMany::class)
        ->and($legalDocument->getCasts())->toHaveKey('published_at');
});
