import { featuredBoats, type FeaturedBoat } from '@/website/data/home';

export type BoatAmenity = {
    icon: string;
    label: string;
};

export type BoatDetail = {
    id: number;
    slug: string;
    name: string;
    headline: string;
    typeLabel: string;
    vessel: string;
    location: string;
    departure: string;
    isNew?: boolean;
    capacity: number;
    priceAdult: string;
    priceChild: string;
    languages: string[];
    included: string[];
    bring?: string[];
    itinerary?: string[];
    requirements?: string[];
    gallery: string[];
    intro: string;
    description: string[];
    specs: Record<string, string>;
    amenities: BoatAmenity[];
    time: string;
    duration: string;
    guidelines: string[];
    policy: string[];
};

const COMMON_GUIDELINES = [
    'Please arrive at the meeting point 20 minutes before departure. The boat cannot wait for late guests.',
    'Bring a valid photo ID, swimwear, a towel, sun protection and a light jacket for the return trip.',
    'Children are welcome; child life jackets are on board. Please share their age in your special requests.',
    'The skipper may adjust the route on the day based on wind, sea conditions and National Park rules.',
    'The La Maddalena Archipelago is a National Park: please leave no litter and do not collect sand, shells or stones.',
];

const POLICY = [
    'Free cancellation: cancel at least 24 hours before departure for a full refund of your online deposit.',
    'Late cancellation or no-show: the online deposit is non-refundable.',
    'Weather cancellation: if the provider cancels because of bad weather, MOLOFY helps with a refund or rebooking.',
    'Cancellation or booking changes: please contact MOLOFY for support.',
];

export const boatDetails: BoatDetail[] = [
    {
        id: 1,
        slug: 'discover-the-caribbean-of-europe',
        name: 'Discover the Caribbean of Europe',
        headline: 'Your day trip to the Caribbean of Europe starts here!',
        typeLabel: 'Boat tour',
        vessel: 'Motor yacht',
        location: 'Port of Palau',
        departure: 'Palau, Sardinia (general departure area)',
        isNew: true,
        capacity: 12,
        priceAdult: '€150',
        priceChild: '€130',
        languages: ['DE', 'EN', 'IT'],
        included: [
            'Skipper',
            'Fuel',
            'Lunch and drinks',
            'Snorkelling equipment',
        ],
        bring: ['Swimwear', 'Towel', 'Sunscreen', 'Light jacket'],
        itinerary: [
            'Departure from Palau',
            'Visit the surrounding islands',
            'Stops for swimming and snorkelling',
            'Lunch break',
            'Return to Palau',
        ],
        requirements: [
            'Adults are ages 9 to 99; children aged 2 to 8 travel at the child rate and must be accompanied by an adult.',
            'Life jackets for all ages are on board. Non-swimmers are welcome but should stay on deck during swim stops.',
            'Please tell us about allergies, limited mobility or pregnancy in your special requests.',
        ],
        gallery: [
            '/images/website/boat-day-excursion.jpg',
            '/images/website/gallery-cove.jpg',
            '/images/website/gallery-aerial-coast.jpg',
            '/images/website/gallery-shallows.jpg',
            '/images/website/gallery-on-deck.jpg',
            '/images/website/hero.jpg',
            '/images/website/gallery-cliff.jpg',
            '/images/website/gallery-anchorage.jpg',
            '/images/website/gallery-islet.jpg',
            '/images/website/gallery-sunset.jpg',
        ],
        intro: 'Explore the beautiful islands, crystal-clear water and beaches of the La Maddalena Archipelago.',
        description: [
            'Our boat trip is more than a simple excursion – it is an unforgettable experience. Dive into a world of beauty, fun and discovery.',
            'We depart Palau at 09:30 and visit the surrounding islands, with stops for swimming and snorkelling plus a lunch break on board. We are back in Palau by 16:30.',
        ],
        specs: {
            'Boat type': 'Motor yacht',
            Duration: '7 hours',
            'Departure time': '09:30',
            'Return time': '16:30',
            'Skipper included': 'Yes',
            Departure: 'Palau, Sardinia (general departure area)',
            Languages: 'German, English, Italian',
        },
        amenities: [],
        time: '09:30 – 16:30',
        duration: '7 hours',
        guidelines: COMMON_GUIDELINES,
        policy: POLICY,
    },
    {
        id: 2,
        slug: 'maddalena-sailing-day',
        name: 'Maddalena sailing day',
        headline: 'Sail between granite islands under white sails',
        typeLabel: 'Sailing yacht',
        vessel: 'Sailing yacht',
        location: 'Cannigione',
        departure: 'Cannigione marina',
        capacity: 8,
        priceAdult: '€135',
        priceChild: '€95',
        languages: ['EN', 'IT'],
        included: ['Light lunch', 'Snorkelling equipment'],
        gallery: [
            '/images/website/boat-sailing-yacht.jpg',
            '/images/website/gallery-anchored.jpg',
            '/images/website/about-detail.jpg',
            '/images/website/gallery-sunset-sail.jpg',
            '/images/website/gallery-islet.jpg',
        ],
        intro: 'Feel the boat lean into the wind as your skipper sets course for the outer islands – no engine noise, just wind, water and the occasional splash.',
        description: [
            'From Cannigione we sail north-east towards Caprera and Santo Stefano. You are welcome to take the helm or help trim the sails – or simply stretch out on the foredeck and watch the islands drift by.',
            'We anchor twice for swimming and snorkelling, and a light lunch of local bread, cheese and fruit is served in the cockpit.',
        ],
        specs: {
            'Boat type': 'Sailing yacht (sloop)',
            Length: '14 m',
            Cabins: '3 (shade and changing)',
            'Skipper included': 'Yes',
            Departure: 'Cannigione marina',
            Languages: 'English, Italian',
        },
        amenities: [
            { icon: 'sailboat', label: 'Learn to sail' },
            { icon: 'utensils', label: 'Light lunch' },
            { icon: 'fish', label: 'Snorkelling equipment' },
            { icon: 'umbrella', label: 'Shaded cockpit' },
            { icon: 'droplet', label: 'Freshwater shower' },
            { icon: 'life-buoy', label: 'Safety equipment' },
        ],
        time: '9:00 – 17:30',
        duration: '8.5 hours',
        guidelines: COMMON_GUIDELINES,
        policy: POLICY,
    },
    {
        id: 3,
        slug: 'private-motor-yacht',
        name: 'Private motor yacht',
        headline: 'Your own yacht and crew for a day',
        typeLabel: 'Motor yacht',
        vessel: 'Motor yacht',
        location: 'Porto Cervo',
        departure: 'Porto Cervo marina',
        capacity: 12,
        priceAdult: '€240',
        priceChild: '€160',
        languages: ['EN', 'IT', 'FR'],
        included: ['Lunch', 'Drinks', 'Towels'],
        gallery: [
            '/images/website/boat-motor-yacht.jpg',
            '/images/website/gallery-helm.jpg',
            '/images/website/gallery-deck-view.jpg',
            '/images/website/gallery-marina-yachts.jpg',
            '/images/website/gallery-mooring.jpg',
        ],
        intro: 'Celebrate, relax or simply enjoy the luxury of space: on a modern motor yacht where a professional crew looks after every detail.',
        description: [
            'From Porto Cervo on the Costa Smeralda, the yacht takes you wherever the day leads: the famous pink sand of Budelli (viewed from the water), the lagoons of Spargi, or a quiet anchorage only locals know.',
            'Lunch is prepared on board and served on the aft deck, with chilled drinks all day. Paddleboards and snorkelling gear are ready whenever you want to get in the water.',
        ],
        specs: {
            'Boat type': 'Flybridge motor yacht',
            Length: '18 m',
            Engines: '2 × 800 HP',
            'Cruising speed': '22 knots',
            'Skipper included': 'Yes',
            Departure: 'Porto Cervo marina',
            Languages: 'English, Italian, French',
        },
        amenities: [
            { icon: 'utensils', label: 'Lunch prepared on board' },
            { icon: 'wine', label: 'Drinks included' },
            { icon: 'sun', label: 'Flybridge sun deck' },
            { icon: 'waves', label: 'Paddleboards' },
            { icon: 'fish', label: 'Snorkelling equipment' },
            { icon: 'droplet', label: 'Shower and WC' },
            { icon: 'music', label: 'Sound system' },
            { icon: 'life-buoy', label: 'Life jackets for all ages' },
        ],
        time: '9:30 – 17:30',
        duration: '8 hours',
        guidelines: COMMON_GUIDELINES,
        policy: POLICY,
    },
];

/**
 * Find a boat detail by slug (or numeric id for legacy lookups).
 */
export function getBoatDetail(
    slugOrId: string | number,
): BoatDetail | undefined {
    return boatDetails.find(
        (boat) => boat.slug === slugOrId || boat.id === Number(slugOrId),
    );
}

/**
 * Related featured boats excluding the current id.
 */
export function getRelatedBoats(id: number): FeaturedBoat[] {
    return featuredBoats.filter((boat) => boat.id !== id).slice(0, 3);
}
