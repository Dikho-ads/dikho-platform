// Which picture shows a business type, and which one shows a product or service by its name.
// SCENES: per business type (config/business.php `types`), the main thing, what stands behind it, what stands in front.
// The first is also the picture of last resort for that type, then the others in turn, so a tile is never empty.
export const SCENES: Record<string, string[]> = {
    restaurant: ['thali', 'curry', 'chai', 'biryani', 'dosa'], cafe: ['coffee', 'burger', 'cupcake', 'samosa', 'pizza', 'chai'], sweet_shop: ['ladoo', 'gulabjamun', 'kajukatli', 'jalebi', 'gift', 'samosa'],
    bakery: ['cake', 'bread', 'cupcake', 'pizza'], tiffin: ['tiffin', 'thali', 'curry', 'biryani'], juice_icecream: ['juice', 'fruits', 'icecream'], caterer: ['chafing', 'biryani', 'gulabjamun', 'thali'],
    kirana_store: ['basket', 'grain', 'oil', 'jars', 'milk'], supermarket: ['basket', 'fruits', 'milk', 'oil', 'jars'], dairy: ['milk', 'milkcan', 'paneer', 'icecream'], fruits_vegetables: ['fruits', 'vegetables', 'onions'],
    meat_fish: ['meat', 'fish', 'basket'], dry_fruits: ['nuts', 'jars', 'gift'],
    mobile_shop: ['phones', 'watch', 'earbuds', 'charger', 'phone', 'card'], mobile_repair: ['phonerepair', 'toolkit', 'charger', 'phone'], electronics_store: ['tv', 'fridge', 'washer', 'ac', 'laptop'],
    computer_shop: ['laptop', 'desktop', 'printer', 'charger'], appliance_repair: ['washer', 'fridge', 'toolkit', 'ac', 'tv'],
    clothing: ['dress', 'saree', 'shirt', 'fabric'], footwear: ['sneaker', 'bag', 'heels'], jewellery: ['necklace', 'bangles', 'ring'], boutique_tailor: ['sewing', 'dress', 'fabric', 'saree'],
    gifts_stationery: ['gift', 'notebook', 'pencils', 'balloons'], furniture: ['sofa', 'lamp', 'chair', 'bed'], optical: ['glasses', 'eyechart', 'sunglasses'],
    salon: ['salonchair', 'dryer', 'razor', 'scissors', 'comb', 'cream'], beauty_parlour: ['mirror', 'cream', 'lipstick', 'flower', 'dryer'], spa: ['stones', 'flower', 'candle', 'cream'], makeup_mehendi: ['mehendi', 'makeup', 'lipstick', 'mirror'],
    clinic: ['stethoscope', 'heart', 'bp', 'pills', 'syringe'], dental: ['tooth', 'mirror', 'toothbrush'], pharmacy: ['pills', 'heart', 'bp', 'syringe', 'cream'], diagnostic: ['microscope', 'heart', 'testtubes', 'syringe', 'bp'],
    physio: ['spine', 'heart', 'dumbbell', 'yoga'], ayurveda: ['mortar', 'plant', 'oil', 'stones'], vet: ['dog', 'heart', 'cat', 'syringe'],
    coaching: ['books', 'board', 'pencils', 'trophy', 'notebook'], tuition: ['board', 'bag', 'books', 'notebook', 'pencils'], school: ['bag', 'globe', 'books', 'football', 'pencils'], computer_institute: ['code', 'desktop', 'books', 'dashboard'],
    music_dance: ['guitar', 'tabla', 'ghungroo'], driving_school: ['lcar', 'wheel', 'keys', 'notebook'],
    gym: ['kettlebell', 'treadmill', 'dumbbell', 'heart'], yoga: ['yoga', 'flower', 'candle', 'stones'], sports_academy: ['trophy', 'cricket', 'football', 'racket'], sports_shop: ['cricket', 'football', 'racket', 'sneaker', 'dumbbell'],
    car_service: ['car', 'tyre', 'oilcan', 'wrench', 'battery'], bike_service: ['bike', 'tyre', 'oilcan', 'wrench', 'battery'], vehicle_dealer: ['car', 'bike', 'keys', 'scooter'], tyres_batteries: ['tyre', 'battery', 'wrench', 'car'], car_wash: ['carwash', 'cleaning', 'spray'],
    hotel: ['hotel', 'suitcase', 'bed', 'coffee'], homestay: ['cottage', 'hills', 'suitcase', 'bed', 'thali'], hostel_pg: ['bunk', 'bag', 'books', 'thali'], banquet: ['mandap', 'balloons', 'flower', 'chafing', 'stage'], travel_agency: ['plane', 'hills', 'suitcase', 'boat', 'hotel'],
    builder: ['building', 'crane', 'helmet', 'house'], real_estate: ['house', 'building', 'keys'], building_materials: ['bricks', 'pipes', 'cement', 'paint'], interior: ['sofa', 'lamp', 'paint', 'chair'],
    home_repairs: ['drill', 'paint', 'tap', 'bulb', 'toolkit'], solar_water: ['solar', 'purifier', 'bulb'],
    ca_tax: ['calculator', 'growth', 'notebook', 'printshop'], lawyer: ['scales', 'books', 'gavel', 'notebook'], finance: ['growth', 'house', 'calculator', 'car'], printing: ['printshop', 'printer', 'gift', 'shirt'],
    photo_studio: ['camera', 'flower', 'mandap', 'balloons'], events: ['stage', 'balloons', 'gift', 'mandap', 'flower'], home_services: ['cleaning', 'tap', 'spray', 'drill'], agency: ['dashboard', 'megaphone', 'growth', 'phone', 'code'], other: ['shopfront', 'gift', 'phone', 'keys'],
    agri_inputs: ['seeds', 'sprayer', 'grain', 'wheat'], farm_equipment: ['tractor', 'gears', 'wheat', 'sprayer'], nursery: ['plant', 'flower', 'seeds'], farm_produce: ['wheat', 'vegetables', 'onions', 'fruits'], dairy_poultry: ['cow', 'milkcan', 'hen', 'milk'],
    manufacturer: ['factory', 'gears', 'cartons', 'pipes'], wholesaler: ['cartons', 'forklift', 'grain', 'jars'], fabrication: ['gate', 'pipes', 'welding', 'gears'],
};
/** For a type that is not listed (new types): its group's best known kind. */
export const GROUP_TYPE: Record<string, string> = {
    food: 'restaurant', grocery: 'kirana_store', electronics: 'electronics_store', retail: 'gifts_stationery', beauty: 'beauty_parlour', health: 'clinic', education: 'coaching', fitness: 'gym', auto: 'card car_service',
    hospitality: 'hotel', construction: 'builder', services: 'other', agriculture: 'agri_inputs', industrial: 'manufacturer',
};

// What may stand on a website of each group, so an odd word never puts a car on a sweet shop.
const FOOD_ARTS = 'thali biryani curry dosa burger samosa pizza chai coffee ladoo kajukatli jalebi gulabjamun cake bread cupcake tiffin juice icecream chafing grain oil jars basket milk paneer fruits vegetables fish meat nuts gift forklift cartons';
const GROUP_ARTS: Record<string, string> = {
    food: `${FOOD_ARTS} balloons phone chair`,
    grocery: `${FOOD_ARTS} phone spray onions hen milkcan wheat pencils`,
    electronics: 'mixer card phone phones earbuds charger watch phonerepair tv fridge washer ac laptop desktop printer toolkit purifier solar bulb forklift gift battery camera drill dashboard growth',
    retail: 'teddy eyechart sunglasses card shirt saree dress sneaker heels necklace ring bangles sewing fabric gift notebook sofa chair lamp glasses bag pencils balloons bed cartons forklift watch mirror scissors football toolkit drill cream books',
    beauty: 'razor scissors comb dryer salonchair mirror lipstick cream makeup mehendi stones candle flower house gift ring',
    health: 'stethoscope bp syringe heart tooth toothbrush pills microscope testtubes spine mortar dog cat forklift house cream oil plant stones candle yoga dumbbell glasses comb bag phone notebook spray',
    education: 'books board bag globe pencils code guitar tabla ghungroo wheel lcar notebook trophy football laptop desktop calculator car bike scooter phone keys growth camera dashboard',
    fitness: 'dumbbell kettlebell treadmill yoga cricket football racket trophy sneaker heart flower candle stones ghungroo cartons bag shirt house',
    auto: 'car bike scooter wrench tyre battery carwash oilcan keys toolkit gears spray phone forklift growth lcar calculator cleaning',
    hospitality: 'bed hotel cottage bunk mandap suitcase plane hills boat thali coffee chafing car balloons stage flower camera washer books keys house chair dosa',
    construction: 'helmet building crane bricks cement house keys drill paint tap bulb solar purifier toolkit sofa lamp chair bed pipes gate calculator growth notebook gavel cartons forklift ac',
    services: 'card calculator scales gavel growth printshop printer camera balloons stage cleaning spray megaphone dashboard shopfront gift house car heart notebook books washer shirt tap bulb drill mandap flower phone laptop keys code dress purifier forklift building pills',
    agriculture: 'seeds sprayer tractor plant flower wheat onions vegetables fruits cow milkcan milk hen grain gears toolkit tap forklift paneer pipes wrench cartons stethoscope',
    industrial: 'card factory gears cartons forklift welding gate pipes toolkit drill helmet grain jars spray house printshop wrench calculator building',
};

// First rule that fits wins, so the narrow words come before the wide ones. English, Hindi and Marathi. Every word in a rule
// fits at the start of a word ("paint" also fits "painting"); \b at its end asks for the whole word.
// `beauty/` or `salon/` before a rule limits it to that group or type: "colour" is hair colour in a salon and paint in a hardware shop.
const RULES: [string, string][] = [
    // rooms and meals of a place to stay, rooms of a home
    ['room', 'hospitality/room|suite|deluxe|cottage|tent|stay|कमरा|रूम|खोली'], ['meal', 'hospitality/food|meal|breakfast|lunch|dinner|dining|खाना|नाश्ता|जेवण'], ['kitchen', 'kitchen|किचन|स्वयंपाकघर'], ['wardrobe', 'wardrobe|closet|cupboard|almirah|अलमारी|कपाट'], ['living', 'living room|hall design|false ceiling|home interior|full home|decor'],
    // one kind of business or one group first: the same word means another thing there
    ['chair', 'food/((family )?seating|table|फैमिली सीटिंग|फॅमिली सीटिंग|टेबल)'], ['jars', 'grocery/(whole spice|garam|masala|spice|साबुत|खडे|मसाल)'], ['basket', 'grocery/(pack|पैक|पॅक)'], ['spray', 'grocery/(household|clean|घर का|घरगुती)'],
    ['mixer', 'electronics_store/(kitchen|किचन)'], ['forklift', 'electronics_store/emi'], ['card', 'electronics/(emi\\b|exchange|finance|एक्सचेंज)'], ['earbuds', 'mobile_shop/(accessor|एक्सेसरी|ॲक्सेसरी)'], ['phones', 'mobile_shop/(new|नए|नवे|नवीन)'],
    ['heels', 'footwear/(women|ladies|महिला|लेडीज)'], ['sneaker', 'footwear/(men|kids|school|पुरुष|बच्च|मुला)'], ['dress', 'clothing/(kids|बच्च|मुला)'], ['saree', 'clothing/(festive|wedding|त्योहार|सण|शादी|लग्न)'], ['sewing', 'boutique_tailor/(blouse stitch|stitch|alter|ब्लाउज सिलाई|ब्लाउज शिव|सिलाई|शिव|ऑल्टर)'],
    ['ring', 'jewellery/(custom|bridal|कस्टम|दुल्हन|वधू)'], ['eyechart', 'optical/(eye|आँख|आख|डोळे)'], ['sunglasses', 'optical/(sunglass|goggle|धूप|गॉगल|lens|लेंस|लेन्स|contact)'], ['pencils', 'gifts_stationery/(office|ऑफिस)'],
    ['scissors', 'beauty/(hair ?cut|हेयरकट|हेअरकट)'], ['razor', 'beauty/(shav|beard|शेव|दाढी|दाढ)'], ['comb', 'salon/(groom|package|ग्रूमिंग)'], ['comb', 'beauty/(hair ?styl|हेयरस्टाइल|हेअरस्टाइल)'], ['dryer', 'beauty/(hair|बाल|केस|हेयर|हेअर)'], ['cream', 'beauty/(body scrub|बॉडी स्क्रब)'],
    ['toothbrush', 'dental/(check|clean|scal|जाँच|जांच|तपास)'], ['tooth', 'dental/(fill|brace|root|फिलिंग|ब्रेसेस)'], ['cream', 'pharmacy/(baby|बच्च|बाळ)'], ['heart', 'clinic/(regular|नियमित)'], ['heart', 'diagnostic/(health|हेल्थ)'], ['syringe', 'diagnostic/(home|घर)'],
    ['stethoscope', 'vet/(check|जाँच|जांच|तपास)'], ['dog', 'vet/(pet food|पेट फूड)'], ['mortar', 'ayurveda/(medicin|दवा|औषध)'], ['plant', 'ayurveda/(diet|खान|आहार)'], ['pencils', 'education/(art|craft|कला|क्राफ्ट)'],
    ['bed', 'hospitality/(rooms?\\b|कमर|खोल)'], ['thali', 'hospitality/(food|meal|home ?style food|खाना|घर का खाना|घरगुती जेवण|जेवण)'], ['bunk', 'hostel_pg/(single and|double|triple|sharing|सिंगल)'], ['flower', 'hospitality/(decor|सजावट)'], ['boat', 'hospitality/((kerala )?boat)'],
    ['bricks', 'construction/(renov|रेनो|नूतनी)'], ['notebook', 'construction/(plan|estimat|नक्शा|नकाशा)'], ['cement', 'construction/(cement|सीमेंट|सिमेंट)'], ['tap', 'construction/(plumb|pump|bore|प्लंबिंग|पंप|बोर)'], ['lamp', 'construction/(false|फॉल)'], ['solar', 'construction/(solar(?! water)|rooftop|सोलर)'],
    ['printshop', 'printing/(visiting|विजिटिंग|व्हिजिटिंग)'], ['megaphone', 'printing/(flex|banner|फ्लेक्स)'], ['notebook', 'printing/(wedding|invitation|शादी|लग्न)'], ['balloons', 'photo_studio/(event|birthday|कार्यक्रम)'], ['camera', 'photo_studio/(passport|पासपोर्ट)'], ['flower', 'photo_studio/(pre|प्री)'],
    ['stage', 'events/(sound|dj\\b|साउंड)'], ['cleaning', 'home_services/(home clean|deep|घर|sofa)'], ['card', 'services/(loan|credit|fair price|लोन|कर्ज|सही दाम|योग्य दर)'], ['seeds', 'agriculture/(seed|tomato seed|wheat seed|बीज|बियाण)'], ['sprayer', 'agriculture/(crop protect|फसल सुरक्षा|पीक संरक्षण)'],
    ['grain', 'industrial/(rice|sugar|atta|dal\\b)'], ['card', 'industrial/(credit|नियमित खरीदार|नियमित ग्राहक)'], ['cartons', 'bulk|wholesale|बल्क|थोक|घाऊक'],
    ['ac', 'electronics/(ac\\b.*(repair|servic|रिपेयर|सर्विस|सर्व्हिस|दुरुस्ती))'], ['washer', 'electronics/((fridge|फ्रिज).*(washing|वॉशिंग|वॉशिंग).*)'], ['purifier', 'electronics/(ro\\b|water|वॉटर)'],
    ['phonerepair', 'electronics/(screen|display|touch|battery|charging|speaker|software|unlock|स्क्रीन|बैटरी|बॅटरी|चार्जिंग|सॉफ्टवेयर|सॉफ्टवेअर)(?!.*(guard|bank|charger))'], ['toolkit', 'electronics/(repair|servic|annual|amc|रिपेयर|दुरुस्ती|सर्विस|सर्व्हिस|सालाना|वार्षिक)'],
    ['chafing', 'food/(party|special and|group and|ग्रुप और|ग्रुप आणि|खास और|खास आणि|bulk|event|function|wedding|office|पार्टी|बल्क|इवेंट|इव्हेंट|शादी|लग्न|ऑफिस|कार्यक्रम|पूजा|puja)'],
    ['charger', 'charger|cable|adapter|power ?bank|चार्जर|केबल'], ['tv', 'tvs?\\b|television|led tv|home theatre|टीवी|टीव्ही'], ['earbuds', 'earbud|earphone|headphone|headset|neckband|airdop|buds|audio|speaker|इयरफोन|स्पीकर'], ['watch', 'smart ?watch|watch(es)?\\b|घडी|घड्याळ'],
    ['laptop', 'laptop|macbook|लैपटॉप|लॅपटॉप'], ['printer', 'printer|toner|cartridge|scanner|xerox|photocop|प्रिंटर|झेरॉक्स|जेरॉक्स'], ['desktop', 'desktop|computer|pc\\b|monitor|keyboard|cctv|network|कंप्यूटर|कॉम्प्युटर'],
    ['phones', 'screen ?guard|tempered|back ?cover|phone cover|accessor|exchange|emi\\b|एक्सेसरी|ॲक्सेसरी|एक्सचेंज'], ['phone', 'iphone|galaxy|samsung|vivo|oppo|redmi|xiaomi|realme|oneplus|motorola|nokia|5g\\b|mobile|smartphone|phone|मोबाइल|मोबाईल|फोन|स्मार्टफोन'],
    ['fridge', 'fridge|refrigerator|freezer|appliance|home appliance|घरेलू उपकरण|घरगुती उपकरण|फ्रिज'], ['washer', 'washing machine|washer|laundry|iron|वॉशिंग|लॉन्ड्री|लॉन्ड्री|धुलाई'], ['ac', 'acs?\\b|air ?condition|cooler|एसी|कूलर'],
    ['purifier', 'purifier|ro\\b|water filter|water purif|heater|geyser|solar water|प्यूरीफायर|प्युरिफायर|वॉटर'], ['solar', 'solar|rooftop|सोलर'], ['bulb', 'electri|विजे|wiring|lights?\\b|fans?\\b|inverter|switch|बिजली|इलेक्ट्रि|वायरिंग|लाइट'],
    // food
    ['thali', 'thali|meals?\\b|lunch|dinner|rice plate|bhakri|थाली|थाळी|जेवण|भोजन'], ['biryani', 'biryani|pulao|fried rice|rice|बिर्याणी|बिरयानी|पुलाव'], ['dosa', 'dosa|idli|uttapam|south indian|vada|breakfast|poha|misal|sabudana|नाश्ता|डोसा|मिसळ|पोहे'],
    ['gulabjamun', 'gulab|rasgulla|rasmalai|rabdi|गुलाब ?जामुन|रसगुल्ला'], ['jalebi', 'jalebi|imarti|जलेबी|जिलेबी'], ['kajukatli', 'katli|barfi|burfi|pedha|peda|बर्फी|काजू कतली|पेढे'], ['ladoo', 'ladoo|laddu|modak|sweet|mithai|shrikhand|लड्डू|लाडू|मिठाई|मोदक|श्रीखंड'],
    ['cupcake', 'cupcake|pastry|muffin|brownie|cookie|biscuit|khari|कुकी|बिस्किट'], ['cake', 'cake|birthday|anniversary|केक|वाढदिवस|जन्मदिन'], ['bread', 'bread|pav\\b|bun\\b|toast|ब्रेड|पाव\\b'], ['pizza', 'pizza|पिज्जा|पिझ्झा'], ['burger', 'burger|sandwich|fast food|roll|frank|बर्गर'], ['samosa', 'samosa|snack|farsan|namkeen|kachori|chaat|chivda|vada ?pav|bhel|समोसा|स्नैक|स्नॅक|फरसाण|नमकीन|चाट|वडापाव|भेल'],
    ['coffee', 'coffee|cappuccino|latte|कॉफी|कॉफी'], ['chai', 'tea\\b|chai|चाय|चहा'], ['icecream', 'ice ?cream|kulfi|gelato|falooda|आइसक्रीम|आईस्क्रीम|कुल्फी'], ['juice', 'juice|shake|smoothie|mocktail|lassi|taak|buttermilk|cold drink|beverage|drinks|जूस|ज्यूस|शेक|लस्सी|ताक'],
    ['tiffin', 'tiffin|dabba|parcel|takeaway|take away|monthly plan|टिफिन|डब्बा|डबा|पार्सल'], ['chafing', 'cater|buffet|banquet food|party order|केटरिंग|कॅटरिंग'], ['curry', 'curry|sabzi|sabji|gravy|masala|veg\\b|non.?veg|starter|main course|paneer butter|सब्जी|भाजी|करी'],
    ['paneer', 'paneer|tofu|पनीर'], ['milk', 'milk|curd|dahi|ghee|butter|cheese|dairy|दूध|दही|घी|तूप|लोणी|मक्खन'], ['oil', 'oil\\b(?!.*(change|engine|hair))|sunflower|mustard oil|तेल'], ['nuts', 'dry ?fruit|almond|cashew|raisin|walnut|pista|dates|badam|kaju|मेवा|बादाम|काजू|सुकामेवा'],
    ['flour', 'atta|flour|wheat|आटा|गव्हा|गेहूँ|पीठ'], ['grain', 'dal\\b|pulse|sugar|salt|jowar|bajra|grocery|staple|ration|डाळ|दाल|साखर|किराणा|राशन'], ['jars', 'spice|pickle|papad|jam|sauce|pooja|agarbatti|मसाल|अचार|लोणचं|पापड|पूजा'], ['spray', 'surf|detergent|soap|dettol|साबुन|साबण'],
    ['onions', 'onion|potato|garlic|कांदा|प्याज|बटाटा|आलू'], ['vegetables', 'vegetable|leafy|tomato|भाजीपाला|सब्जियाँ|सब्जियाँ|पालेभाज'], ['fruits', 'fruit|mango|banana|apple|orange|grape|pomegranate|फल|फळ|आंबा|केळी'], ['hen', 'chicken|egg|poultry|broiler|चिकन|अंडी|अंडे|कोंबडी'], ['fish', 'fish|prawn|seafood|surmai|pomfret|मासे|मछली|कोळंबी'], ['meat', 'mutton|meat|keema|मटण|मटन'],
    // looks
    ['mehendi', 'mehendi|mehndi|henna|मेहंदी|मेंदी'], ['makeup', 'makeup|make-up|bridal|bride|मेकअप|ब्राइडल|नववधू'], ['lipstick', 'lipstick|nail|manicure|pedicure|cosmetic|नेल'], ['cream', 'facial|skin|cleanup|clean-up|bleach|waxing|threading|scrub|cream|फेशियल|स्किन|वैक्स|वॅक्स'],
    ['dryer', 'beauty/(colou?r|highlight|smooth|keratin|straight|blow|spa|कलर|स्मूद)'], ['comb', 'beauty/(style|styling|groom|kids|स्टाइल)'], ['scissors', 'hair ?cut|cut\\b|shave|beard|trim|barber|हेयर|हेअर|दाढी|दाढी|कटिंग'], ['stones', 'massage|spa\\b|therap|panchakarma|body|मसाज|पंचकर्म'], ['candle', 'aroma|relax|meditation|steam|sauna|ध्यान'],
    ['ring', 'ring\\b|diamond|solitaire|अंगूठी|अंगठी|हीरा|हिरा'], ['bangles', 'bangle|bracelet|kada|patli|चूडी|बांगड|कडा|पाटल्या'], ['necklace', 'gold|silver|necklace|mangalsutra|chain|jewel|haar|earring|सोना|सोन्या|चाँदी|चांदी|मंगलसूत्र|हार'],
    ['saree', 'saree|sari|paithani|lehenga|dupatta|साडी|साडी|पैठणी|लहंगा'], ['shirt', 'shirt|men|jeans|trouser|formal|uniform|suit|शर्ट|पुरुष'], ['dress', 'dress|kurti|kurta|gown|women|ladies|kids wear|blouse|ethnic|ड्रेस|कुर्त|ब्लाउज|महिला|लेडीज'], ['fabric', 'fabric|cloth|linen|cotton|curtain|bedsheet|alter|कपडा|कापड|पडदे|परदे'], ['sewing', 'stitch|tailor|embroid|सिलाई|शिलाई|शिवण'],
    ['heels', 'heel|sandal|chappal|ladies foot|slipper|चप्पल|सैंडल|सँडल'], ['sneaker', 'shoe|sneaker|sports foot|boot|जूत|शूज|बूट'], ['bag', 'bags?\\b|backpack|luggage|purse|बैग|बॅग'], ['glasses', 'glasses|spectacle|frame|lens|sunglass|eye test|eye check|optical|चश्म'],
    ['teddy', 'toy|doll|game|खिलौन|खेळणी'], ['gift', 'gift|hamper|surprise|return gift|गिफ्ट|तोहफ|भेटवस्तू'], ['notebook', 'notebook|stationery|books? and|register|diary|project|नोटबुक|वही|स्टेशनरी'], ['pencils', 'pen\\b|pencil|art|craft|drawing|colou?r box|पेन|चित्रकला'],
    ['sofa', 'living|लिविंग|लिव्हिंग'], ['bed', 'bed|mattress|bedroom|room|suite|deluxe|stay|बेड|पलंग|गादी'], ['chair', 'chair|dining|table|office furniture|खुर्ची|कुर्सी|टेबल'], ['lamp', 'lamp|decor|wallpaper|false ceiling|डेकोर|सजावट'], ['sofa', 'sofa|couch|living|wardrobe|furniture|modular|kitchen|interior|सोफा|फर्नीचर|फर्निचर|किचन'],
    // health
    ['tooth', 'tooth|teeth|dental|root canal|braces|implant|denture|crown|filling|whiten|दाँत|दांत|दात'], ['toothbrush', 'scaling|gum\\b|polish.*teeth|मसूड'], ['syringe', 'vaccin|injection|immuni|blood collect|home collection|टीक|लस|इंजेक्शन'], ['testtubes', 'blood|tests?\\b|cbc|thyroid|sugar test|lipid|urine|pathology|package|जाँच|तपासणी|रक्त'],
    ['bp', 'bp\\b|pressure|diabet|check-?up|monitor|ecg|बीपी|चेक ?अप'], ['spine', 'back pain|knee|spine|joint|neck pain|sciatica|posture|rehab|physio|कमर|गुडघ|घुटन|सांधे'], ['heart', 'heart|cardi|emergency|elder|family care|follow-?up|दिल|हृदय'], ['pills', 'medicin|tablet|pharma|syrup|vitamin|supplement|दवा|औषध'],
    ['mortar', 'ayurved|herbal|kadha|churna|natural|आयुर्वेद|जडी|काढ'], ['cat', 'cat|kitten|बिल्ली|मांजर'], ['dog', 'dog|pets?\\b|puppy|animal|कुत्त|पाळीव|पालतू'], ['stethoscope', 'consult|doctor|clinic|fever|child|paediat|opd\\b|treatment|सलाह|सल्ला|डॉक्टर|उपचार'],
    // learning and sport
    ['code', 'coding|programming|web design|python|java|software|tally|excel|ms-?cit|dtp|typing|कोडिंग|टैली'], ['guitar', 'guitar|keyboard class|piano|music|vocal|singing|गिटार|संगीत|गायन'], ['tabla', 'tabla|dhol|drum|harmonium|तबला|ढोल'], ['ghungroo', 'dance|kathak|bharat|zumba|नृत्य|डान्स|डांस|कथक'],
    ['lcar', 'driving|learn.*(car|drive)|licen[cs]e|rto|ड्राइविंग|ड्रायव्हिंग|लाइसेंस|लायसन्स'], ['globe', 'geography|language|english|spoken|abroad|social|भाषा|इंग्लिश|इंग्रजी'], ['board', 'math|science|class|batch|std\\b|ssc|cbse|icse|board|tuition|गणित|विज्ञान|क्लास|वर्ग|बैच|बॅच'], ['books', 'exam|jee|neet|upsc|mpsc|entrance|competit|course|study|library|admission|परीक्षा|कोर्स|अभ्यास|प्रवेश'],
    ['cricket', 'cricket|bat\\b|क्रिकेट'], ['racket', 'badminton|tennis|racket|shuttle|बैडमिंटन|बॅडमिंटन'], ['football', 'football|volleyball|basketball|sports? (kit|goods)|ground|फुटबॉल|मैदान'], ['trophy', 'trophy|tournament|coaching camp|medal|award|result|ट्रॉफी|स्पर्धा'],
    ['treadmill', 'cardio|treadmill|weight loss|fat loss|running|कार्डियो|वजन'], ['yoga', 'yoga|pranayam|flexib|stretch|prenatal|योग|प्राणायाम'], ['dumbbell', 'strength|muscle|weights|personal train|dumbbell|fitness|मसल|फिटनेस'], ['kettlebell', 'gym|membership|crossfit|workout|जिम|मेंबरशिप'],
    // vehicles
    ['carwash', 'car wash|foam|polish|ceramic|detailing|vacuum|वॉश'], ['oilcan', 'oil change|engine oil|lubric|servic(e|ing) (pack|plan)|periodic|ऑइल|ऑयल'], ['tyre', 'tyre|tire|puncture|alignment|balancing|wheel|टायर|पंक्चर|पंचर'], ['battery', 'battery|बैटरी|बॅटरी'],
    ['bike', 'bike|motorcycle|two.?wheeler|दोपहिया|बाइक|बाईक|दुचाकी'], ['scooter', 'scooter|activa|scooty|ev\\b|स्कूटर'], ['car', 'cars?\\b|sedan|suv|hatchback|four.?wheeler|dent|denting|insurance claim|taxi|cab|कैब|कॅब|कार\\b|गाडी|गाडी'], ['wrench', 'auto/(service|repair|engine|brake|clutch|gear|general|सर्विस|दुरुस्ती)'],
    // stay and travel
    ['mandap', 'wedding|marriage|mandap|reception|engagement|शादी|लग्न|विवाह|साखरपुडा'], ['plane', 'flight|ticket|टिकट|तिकीट|visa|international|honeymoon|फ्लाइट|विमान|वीजा|व्हिसा'], ['boat', 'boat|cruise|goa|beach|kerala|नाव|समुद्र'], ['hills', 'tour|trek|hill|himachal|kashmir|sightsee|nature|package tour|यात्रा|टूर|सहल|पर्यटन'], ['suitcase', 'travel|holiday|trips?\\b|pickup|transfer|check-?in|यात्रा|प्रवास'],
    ['hotel', 'hotel|resort|lodge|banquet|hall\\b|हॉटेल|होटल|हॉल'], ['bunk', 'sharing|hostel|pg\\b|dorm|हॉस्टेल|वसतिगृह'], ['balloons', 'party|celebrat|balloon|kids event|पार्टी'], ['stage', 'stage|sound|dj\\b|lighting setup|corporate event|concert|स्टेज|साउंड'],
    // building
    ['solar', 'solar'], ['paint', 'paint|whitewash|waterproof|colou?r|putty|texture|रंग|पेंट|वॉटरप्रूफ'], ['tap', 'plumb|tap|leak|bathroom|sanitary|pipe ?line|नल|प्लंब'], ['pipes', 'pipe|rod|tmt|steel|iron|metal|channel|पाइप|सळई|सरिया|लोखंड'], ['cement', 'cement|concrete|sand|plaster|सीमेंट|सिमेंट|वाळू|रेत'], ['bricks', 'brick|block|tile|marble|granite|flooring|masonry|ईंट|वीट|टाइल|फरशी'],
    ['drill', 'drill|carpent|install|fitting|hardware|handyman|कारपेंटर|बढई|सुतार|फिटिंग'], ['keys', 'rent|possession|resale|key|lock|loan|किराये|भाड्याने|चाबी|कुलूप'], ['house', 'house|home loan|bungalow|villa|row house|plot|land|renovat|घर|बंगला|प्लॉट|जमीन|जमीन'], ['building', 'flat|apartment|bhk\\b|project|construction|commercial|office space|फ्लैट|फ्लॅट|बांधकाम|निर्माण'], ['crane', 'crane|contract|site|civil|ठेका|साइट'], ['helmet', 'safety|supervis|structural|सुरक्षा'],
    ['cleaning', 'cleaning|housekeep|deep clean|sofa clean|maid|सफाई|सफाई|स्वच्छता'], ['spray', 'pest|sanitiz|termite|कीट|पेस्ट'],
    // office
    ['calculator', 'gst\\b|tax|itr\\b|account|audit|return|payroll|bookkeep|टैक्स|कर\\b|अकाउंट|हिशोब'], ['gavel', 'court|litigation|criminal|bail|case|कोर्ट|न्यायालय|केस'], ['scales', 'legal|law|agreement|divorce|property dispute|notary|कानून|कायदेशीर|वकील|करार'], ['phone', '([^ ]+ )*whatsapp'], ['growth', 'invest|mutual|insurance|sip\\b|finance|share|wealth|growth|seo|निवेश|गुंतवणूक|बीमा|विमा'],
    ['megaphone', 'marketing|advert|social media|promotion|brand|मार्केटिंग|जाहिरात|विज्ञापन'], ['dashboard', 'website|digital|app\\b|ads|वेबसाइट|डिजिटल'], ['printshop', 'print|visiting|banner|flex|card|brochure|invitation|sticker|logo|छपाई|प्रिंट|बैनर|बॅनर|पत्रिका'], ['camera', 'photo|video|shoot|album|passport|reel|फोटो|फोटो|व्हिडिओ|वीडियो'],
    // farm and factory
    ['seeds', 'seed|बीज|बियाण'], ['sprayer', 'pesticide|insecticide|fungicide|spray|drip|irrigation|कीटनाशक|कीडनाशक|फवारणी|ठिबक'], ['grain', 'fertili[sz]er|urea|manure|compost|feed|खत|खाद|पशुखाद्य'], ['tractor', 'tractor|harvest|rotavator|plough|implement|ट्रैक्टर|ट्रॅक्टर|नांगर|औजार|अवजार'],
    ['flower', 'flower|rose|garland|bouquet|फूल|फुल|गुलाब'], ['plant', 'plant|sapling|garden|landscap|pots?\\b|nursery|bonsai|पौध|रोप|झाड|बाग|कुंडी|गमल'], ['wheat', 'wheat|crop|organic|farm|गेहूँ|गहू|शेत|खेती|सेंद्रिय'], ['cow', 'cow|buffalo|cattle|गाय|भैंस|म्हैस'],
    ['welding', 'weld|fabricat|वेल्डिंग'], ['gate', 'gate|grill|railing|shed|shutter|staircase|गेट|ग्रिल|रेलिंग|शेड'], ['gears', 'machin|cnc|part|component|tool|mould|spare|मशीन|पार्ट|स्पेयर|सुटे'], ['cartons', 'bulk|wholesale|pack|carton|supply|dispatch|थोक|घाऊक|पैकिंग|पॅकिंग'], ['forklift', 'deliver|transport|logistic|warehouse|डिलीवरी|डिलिव्हरी|वाहतूक'], ['factory', 'manufactur|custom order|production|oem|job work|निर्मिती|उत्पादन'],
    ['toolkit', 'repair|servic|maintenance|amc|fix|मरम्मत|रिपेयर|दुरुस्ती|सर्विस|सर्व्हिस'],
];
// Names are matched as words between single spaces (the real \b only knows English letters), and without the dot under
// letters that people often leave out in Hindi.
const plain = (text: string) => text.normalize('NFD').replace(/[\u093c\u200c\u200d]/g, '');
const COMPILED = RULES.map(([art, rule]) => {
    const m = rule.match(/^([a-z_]+)\/(.*)$/);
    return { art, only: m ? m[1]! : null, test: new RegExp(` (?:${plain((m ? m[2]! : rule).replaceAll('\\b', ' '))})`, 'iu') };
});
const asWords = (text: string) => ` ${plain(text).replace(/[^\p{L}\p{M}\p{N}]+/gu, ' ').trim()} `;
const allowed = new Map(Object.entries(GROUP_ARTS).map(([group, arts]) => [group, new Set(arts.split(' '))]));

/** What a product or service is a picture of, by its name, then its category; null when nothing fits. */
export function thingFor(name: string, type?: string | null, group?: string | null, category?: string | null): string | null {
    const own = SCENES[type ?? ''] ?? [];
    const fits = (art: string) => own.includes(art) || (allowed.get(group ?? '')?.has(art) ?? true);
    for (const text of [name, category]) {
        if (!text) continue;
        const words = asWords(text);
        const hit = COMPILED.find((x) => (!x.only || x.only === type || x.only === group) && fits(x.art) && x.test.test(words));
        if (hit) return hit.art;
    }
    return null;
}
