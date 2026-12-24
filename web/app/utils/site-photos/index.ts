// Photos that stand in on a business website until the owner adds their own: licensed Unsplash and Pexels photos in
// public/images/site (credits and licences: docs/PHOTO_CREDITS.md). TYPE_PHOTOS are the big ones of each business type, first
// screen first; THINGS are pictures of a kind of product or service, found by its name (match.ts).
import SIZES from './sizes.json';

export interface SitePhotoView {
    src: string;
    srcset?: string;
    alt: string;
    /** the owner's own photo */
    own: boolean;
    /** object-position, when the subject is not in the middle */
    focus?: string;
}

/** Where to look, for photos whose subject is off centre. */
const FOCUS: Record<string, string> = {};

/** [width, height] of the large file; every photo also has an 800 px one (-s). */
const sizes = SIZES as unknown as Record<string, [number, number]>;

export function photoOf(id: string): SitePhotoView {
    const [w] = sizes[id] ?? [0];
    const src = `/images/site/${id}`;
    return w > 800
        ? { src: `${src}.webp`, srcset: `${src}-s.webp 800w, ${src}.webp ${w}w`, alt: '', own: false, focus: FOCUS[id] }
        : { src: `${src}-s.webp`, alt: '', own: false, focus: FOCUS[id] };
}

const list = (ids: string) => ids.split(' ');
export const TYPE_PHOTOS: Record<string, string[]> = {
    // Food & sweets
    restaurant: list('indian-spread fine-table chef dining-room'),
    cafe: list('cafe-room latte cafe-counter croissants'),
    sweet_shop: list('ladoo gulab-jamun barfi kaju-katli'),
    bakery: list('bakery-room birthday-cake croissants bread'),
    tiffin: list('thali curry spices indian-spread'),
    juice_icecream: list('citrus smoothies sundae berry-shake'),
    caterer: list('feast-table shared-table rooftop-event long-tables'),
    // Grocery & daily needs
    kirana_store: list('pulses-market pulses nuts-sacks veg-basket'),
    supermarket: list('market-aisle fruit-stall veg-stall veg-basket'),
    dairy: list('cow-field milk-bottle cows milk-jar'),
    fruits_vegetables: list('veg-market fruit-stall veg-dark tomatoes'),
    meat_fish: list('meat-board fish-market hens-flock curry'),
    dry_fruits: list('nuts-sacks cashews spices-dark walnuts'),
    // Mobile & electronics
    mobile_shop: list('phone-scroll two-phones earbuds phone-hand'),
    mobile_repair: list('phone-parts phone-dark phone-hand keyboard'),
    electronics_store: list('ovens headphones speaker tv-room'),
    computer_shop: list('desk-setup laptop-chair cctv keyboard'),
    appliance_repair: list('boiler wrench-hands washer ovens'),
    // Clothes, shoes & shopping
    clothing: list('clothes-shop clothes-rack boutique mannequins'),
    footwear: list('brown-shoes black-shoes canvas-shoes sneakers'),
    jewellery: list('bridal-jewellery bride pendant ring'),
    boutique_tailor: list('tape threads boutique sewing'),
    gifts_stationery: list('toys gift-boxes stationery bouquet'),
    furniture: list('living-leather dining-set bedroom armchair'),
    optical: list('optician glasses glasses-round optician'),
    // Beauty & salon
    salon: list('barber-cut barber-chair barber-scissors barber-fade'),
    beauty_parlour: list('salon-room facial-calm salon-hair facial-hands'),
    spa: list('massage facial-calm flowers ferns'),
    makeup_mehendi: list('bride lipstick bridal-jewellery marigold'),
    // Health & medical
    clinic: list('clinic-bed clinic-reception stethoscope ward'),
    dental: list('dental-tools clinic-reception clinic-bed stethoscope'),
    pharmacy: list('stethoscope clinic-reception clinic-bed ward'),
    diagnostic: list('microscope clinic-reception clinic-bed ward'),
    physio: list('massage gym-white yoga-mats yoga-group'),
    ayurveda: list('spices ferns massage seedlings'),
    vet: list('vet-dog dogs vet-dog dogs'),
    // Education & classes
    coaching: list('lecture classroom reading graduates'),
    tuition: list('homework reading school-desk classroom'),
    school: list('school-lab kids-class campus school-desk'),
    computer_institute: list('computer-lab training laptop-class keyboard'),
    music_dance: list('odissi dancers mic ballet'),
    driving_school: list('driving steering car-key car-front'),
    // Fitness & sports
    gym: list('gym-room deadlift dumbbells gym-dark'),
    yoga: list('yoga-class yoga-mats yoga-sunset yoga-group'),
    sports_academy: list('cricket-nets cricket-match runner cricket-kit'),
    sports_shop: list('cricket-kit cricket-ball dumbbells canvas-shoes'),
    // Vehicles & garage
    car_service: list('car-engine wheel-nut car-front engine'),
    bike_service: list('bike-red engine bike-road bike-tunnel'),
    vehicle_dealer: list('car-showroom car-grey steering car-key'),
    tyres_batteries: list('car-grey wheel-nut car-engine engine'),
    car_wash: list('car-wash car-front car-showroom steering'),
    // Hotels, halls & travel
    hotel: list('pool-deck room-dark lobby pool-villa'),
    homestay: list('coconut-farm bedroom-light garden hills'),
    hostel_pg: list('twin-beds desk-computer dining-set living-art'),
    banquet: list('banquet-hall rooftop-event marigold banquet-gold'),
    travel_agency: list('bay hills beach india-gate'),
    // Home & construction
    builder: list('crane-site engineers steel-site towers'),
    real_estate: list('apartments villa house-modern handshake'),
    building_materials: list('mason pipes building-frame helmets'),
    interior: list('interior-open kitchen-oak dining-dark wardrobe'),
    home_repairs: list('pipe-hands carpenter wrench-hands paint-cans'),
    solar_water: list('solar-panel solar-roof pipes field-hills'),
    // Professional services
    ca_tax: list('paperwork signing charts boardroom'),
    lawyer: list('justice colonnade scales signing'),
    finance: list('handshake charts meeting signing'),
    printing: list('press screen-print stationery notebook'),
    photo_studio: list('camera-pentax wedding-photo photographer prints'),
    events: list('rooftop-event marigold stage long-tables'),
    home_services: list('mopping sofa-clean dry-rack cleaner-window'),
    agency: list('team-room training charts office'),
    other: list('office handshake team-room signing'),
    // Farming & agriculture
    agri_inputs: list('paddy-farmer sprout field-rows seedlings'),
    farm_equipment: list('harvester tractor field-hills wheat-sun'),
    nursery: list('nursery-cart seedlings ferns flowers'),
    farm_produce: list('brinjal-crate tomato-plant field-hills veg-dark'),
    dairy_poultry: list('cow-field hens-green cows milk-jar'),
    // Manufacturing & wholesale
    manufacturer: list('factory-hall tanks molten warehouse'),
    wholesaler: list('warehouse van-boxes boxes factory-hall'),
    fabrication: list('grinder welder steel-site molten'),
};

/** Which photo shows a product or service, by the kind of thing it is (match.ts). A kind without a photo shows none; one with
 *  several gives the next to the next product of that kind. */
export const THINGS: Record<string, string> = {
    // food
    gate: 'steel-site grinder',
    paint: 'paint-cans',
    tyre: 'wheel-nut',
    keys: 'car-key',
    lcar: 'driving car-front',
    wheel: 'steering driving',
    lipstick: 'lipstick',
    dryer: 'salon-hair salon-room',
    earbuds: 'earbuds headphones speaker',
    hen: 'hens hens-flock hens-green',
    icecream: 'sundae sundae-choc milkshake',
    pizza: 'pizza',
    thali: 'thali', curry: 'curry halwa indian-spread', paneer: 'curry halwa indian-spread', biryani: 'biryani sizzler', samosa: 'samosa vada-pav vada', burger: 'burger', chai: 'kulhad-chai', coffee: 'latte coffee-dark cold-coffee', juice: 'orange-juice juice smoothies berry-shake', tiffin: 'thali', chafing: 'feast-table',
    ladoo: 'ladoo-box ladoo', kajukatli: 'kaju-katli', gulabjamun: 'gulab-jamun rasgulla', jalebi: 'jalebi chakli', cake: 'choco-cake birthday-cake red-velvet', cupcake: 'cupcakes cookies donuts', bread: 'bread croissants', mandap: 'marigold',
    milk: 'milk-bottle milk-jar', nuts: 'cashews walnuts nuts-sacks', jars: 'spices spices-dark chillies', flour: 'grain-hand wheat', grain: 'pulses nuts-sacks pulses-market', basket: 'veg-basket veg-stall', onions: 'onions', vegetables: 'veg-flat veg-dark tomatoes', fruits: 'fruit-bag fruit-stall citrus', meat: 'meat-board', fish: 'fish-market',
    // electronics
    phone: 'two-phones phone-hand phone-dark phone-grey', phones: 'two-phones phone-hand phone-grey', watch: 'smartwatch watch-strap', phonerepair: 'phone-parts', laptop: 'laptop-chair keyboard', desktop: 'desk-computer desk-setup', oven: 'ovens',
    // shopping
    dress: 'dress clothes-rack mannequins', shirt: 'shirts shirts-row kurta-shirt suits', washer: 'washer', saree: 'bridal-jewellery', heels: 'heels', sneaker: 'canvas-shoes brown-shoes black-shoes sneakers', necklace: 'pendant gold-earring', ring: 'diamond-ring ring', bangles: 'bride bridal-jewellery', earrings: 'earrings', gift: 'gift-boxes', teddy: 'toys',
    notebook: 'notebook', books: 'reading', pencils: 'stationery', sofa: 'sofa-green living-leather sofa-set', chair: 'armchair', bed: 'bedroom-light bedroom room-calm', lamp: 'armchair', glasses: 'glasses', sunglasses: 'glasses-round', eyechart: 'optician',
    // beauty and health
    razor: 'barber-cut barber-fade barber-tools', comb: 'barber-fade barber-shelf', scissors: 'barber-scissors barber-cut barber-tools', facial: 'facial-calm facial-hands', cream: 'facial-hands facial-calm waxing', makeup: 'lipstick bride', mehendi: 'bride bridal-jewellery', stones: 'massage', spine: 'massage',
    stethoscope: 'stethoscope', testtubes: 'microscope', tooth: 'dental-tools', dog: 'vet-dog', mortar: 'spices spices-dark chillies',
    // classes and sport
    board: 'classroom school-desk lecture', globe: 'kids-class', code: 'computer-lab laptop-class', guitar: 'mic', ghungroo: 'odissi', yoga: 'yoga-class yoga-group yoga-mats', dumbbell: 'dumbbells gym-dark', kettlebell: 'deadlift gym-room', treadmill: 'gym-white', cricket: 'cricket-ball cricket-kit cricket-bat',
    // vehicles
    carwash: 'car-wash', wrench: 'car-engine engine', oilcan: 'engine car-engine', bike: 'bike-road', car: 'car-front car-grey car-showroom', tractor: 'tractor',
    // stay and travel
    room: 'room-dark room-calm room-view bedroom', meal: 'thali indian-spread', kitchen: 'kitchen-oak kitchen-wood kitchen-island', wardrobe: 'wardrobe', living: 'living-warm sofa-dark living-art', hills: 'hills lake', boat: 'bay beach', suitcase: 'beach', hotel: 'room-dark room-calm room-view bedroom', bunk: 'twin-beds', balloons: 'rooftop-event', stage: 'stage',
    // building and home
    building: 'apartments tower-up towers', house: 'house-modern villa house-white', crane: 'crane-site', bricks: 'mason building-frame', pipes: 'pipes steel-site', tap: 'pipe-hands', drill: 'carpenter', helmet: 'helmets', solar: 'solar-roof', cleaning: 'mopping gloves-wipe sofa-clean', spray: 'spray',
    // office
    calculator: 'paperwork charts meeting', gavel: 'justice', scales: 'scales', growth: 'charts graphs meeting', dashboard: 'graphs', megaphone: 'office', printshop: 'screen-print', camera: 'camera-body camera-nikon wedding-photo',
    // farm and factory
    seeds: 'grain-hand', plant: 'seedlings plants-dark ferns', flower: 'flowers bouquet garden', wheat: 'wheat field-rows', cow: 'cows cow-field', welding: 'welder grinder', gears: 'engine car-engine', factory: 'factory-hall tanks', cartons: 'boxes van-boxes', forklift: 'warehouse van-boxes',
};

/** Whether sites show stand-in photos at all. */
export const STANDIN = true;
