// The first line a visitor reads on a business website, per business type: what the customer wants, not what the shop is.
// No promises an owner has not made (no prices, times or guarantees). An owner's own slogan always comes first (useSiteHero).
import { GROUP_TYPE } from './site-photos/match';
import type { PublicSite, SiteLang } from './site';

type Line = readonly [en: string, hi: string, mr: string];
export const SITE_HOOKS: Record<string, Line> = {
    restaurant: ['Come hungry. Leave happy.', 'भूखे आइए, खुश होकर जाइए।', 'भूक घेऊन या, समाधानाने जा.'],
    cafe: ['Your table is waiting.', 'आपकी टेबल तैयार है।', 'तुमची टेबल वाट पाहतेय.'],
    sweet_shop: ['Good news needs sweets.', 'खुशखबरी है? मुँह मीठा कीजिए।', 'आनंदाची बातमी? तोंड गोड करा.'],
    bakery: ['A cake for every celebration.', 'हर खुशी के लिए एक केक।', 'प्रत्येक आनंदासाठी एक केक.'],
    tiffin: ['Home food, without the cooking.', 'घर जैसा खाना, बिना झंझट।', 'घरचं जेवण, स्वयंपाकाशिवाय.'],
    juice_icecream: ['Hot outside? Cool down here.', 'गर्मी है? कुछ ठंडा हो जाए।', 'उकडतंय? काहीतरी थंड घ्या.'],
    caterer: ['Food your guests will remember.', 'ऐसा खाना कि मेहमान याद रखें।', 'पाहुण्यांच्या लक्षात राहील असं जेवण.'],
    kirana_store: ['Everything on your list, nearby.', 'पूरी लिस्ट, पास की दुकान में।', 'संपूर्ण यादी, जवळच्याच दुकानात.'],
    supermarket: ['One trip. Whole month.', 'एक चक्कर, पूरा महीना।', 'एक फेरी, पूर्ण महिना.'],
    dairy: ['Start the day with fresh milk.', 'दिन की शुरुआत ताज़े दूध से।', 'दिवसाची सुरुवात ताज्या दुधाने.'],
    fruits_vegetables: ['Fresh today. On your plate today.', 'आज का ताज़ा, आज ही थाली में।', 'आजचं ताजं, आजच ताटात.'],
    meat_fish: ['Cut fresh, your way.', 'ताज़ा, और आपकी पसंद से कटा।', 'ताजं, तुम्हाला हवं तसं.'],
    dry_fruits: ['For gifts. For every day.', 'तोहफ़े में भी, रोज़ के लिए भी।', 'भेटीसाठीही, रोजच्यासाठीही.'],
    mobile_shop: ['Your next phone is here.', 'आपका अगला फ़ोन यहाँ है।', 'तुमचा पुढचा फोन इथे आहे.'],
    mobile_repair: ['Broken phone? Let’s fix it.', 'फ़ोन खराब? ठीक करते हैं।', 'फोन बिघडला? दुरुस्त करूया.'],
    electronics_store: ['Bring home something new.', 'घर में कुछ नया लाइए।', 'घरात काहीतरी नवीन आणा.'],
    computer_shop: ['The right computer for your work.', 'आपके काम का सही कंप्यूटर।', 'तुमच्या कामाचा योग्य कॉम्प्युटर.'],
    appliance_repair: ['Machine stopped? Call us.', 'मशीन बंद पड़ी? हमें कॉल कीजिए।', 'मशीन बंद पडली? आम्हाला कॉल करा.'],
    clothing: ['Find the outfit you’ll love.', 'वो कपड़े, जो आप पर जँचें।', 'तुम्हाला शोभतील असे कपडे.'],
    footwear: ['Step into a pair that fits.', 'ऐसी जोड़ी जो सही बैठे।', 'पायाला नीट बसेल अशी जोडी.'],
    jewellery: ['For days you’ll always remember.', 'उन दिनों के लिए, जो हमेशा याद रहें।', 'कायम लक्षात राहणाऱ्या दिवसांसाठी.'],
    boutique_tailor: ['Stitched for you, not for a size.', 'साइज़ से नहीं, आपकी नाप से।', 'साइझने नाही, तुमच्या मापाने.'],
    gifts_stationery: ['Find a gift they’ll smile at.', 'ऐसा तोहफ़ा कि चेहरा खिल जाए।', 'चेहरा खुलेल अशी भेट.'],
    furniture: ['Make home feel like home.', 'घर को घर जैसा बनाइए।', 'घराला घरपण द्या.'],
    optical: ['See clearly. Look good.', 'साफ़ देखिए, अच्छे दिखिए।', 'स्पष्ट पाहा, छान दिसा.'],
    salon: ['Walk in. Walk out sharp.', 'आइए, और निखरकर जाइए।', 'या, आणि रुबाबात बाहेर पडा.'],
    beauty_parlour: ['Take an hour for yourself.', 'एक घंटा सिर्फ़ अपने लिए।', 'एक तास फक्त स्वतःसाठी.'],
    spa: ['Switch off. Breathe. Rest.', 'रुकिए। साँस लीजिए। आराम कीजिए।', 'थांबा. श्वास घ्या. आराम करा.'],
    makeup_mehendi: ['Look your best on your big day.', 'आपके खास दिन, सबसे सुंदर आप।', 'तुमच्या खास दिवशी सर्वात सुंदर तुम्ही.'],
    clinic: ['Not feeling well? See the doctor.', 'तबीयत ठीक नहीं? डॉक्टर से मिलिए।', 'बरं वाटत नाही? डॉक्टरांना भेटा.'],
    dental: ['Smile without hiding it.', 'खुलकर मुस्कुराइए।', 'मनमोकळं हसा.'],
    pharmacy: ['Need a medicine? Just ask.', 'दवा चाहिए? बस पूछिए।', 'औषध हवंय? फक्त विचारा.'],
    diagnostic: ['Know your health, clearly.', 'अपनी सेहत साफ़-साफ़ जानिए।', 'तुमचं आरोग्य नीट जाणून घ्या.'],
    physio: ['Get back to moving freely.', 'फिर से खुलकर चलिए-फिरिए।', 'पुन्हा मोकळेपणाने हालचाल करा.'],
    ayurveda: ['Health, the Ayurveda way.', 'सेहत, आयुर्वेद के रास्ते।', 'आरोग्य, आयुर्वेदाच्या वाटेने.'],
    vet: ['Care for your best friend.', 'आपके सबसे अच्छे दोस्त की देखभाल।', 'तुमच्या जिवलग मित्राची काळजी.'],
    coaching: ['Study with a plan. Write with confidence.', 'तैयारी प्लान से, परीक्षा भरोसे से।', 'अभ्यास नियोजनाने, परीक्षा आत्मविश्वासाने.'],
    tuition: ['Doubts today. Confidence tomorrow.', 'आज डाउट, कल आत्मविश्वास।', 'आज शंका, उद्या आत्मविश्वास.'],
    school: ['A school children love to come to.', 'जहाँ बच्चे खुशी से आएँ।', 'जिथे मुलं आनंदाने येतात.'],
    computer_institute: ['Learn computers. Open new doors.', 'कंप्यूटर सीखिए, नए रास्ते खोलिए।', 'कॉम्प्युटर शिका, नव्या संधी उघडा.'],
    music_dance: ['Everyone has a rhythm. Find yours.', 'हर किसी में एक ताल है, अपनी ढूँढिए।', 'प्रत्येकात एक ताल आहे, तुमचा शोधा.'],
    driving_school: ['Learn to drive without fear.', 'बिना डर के गाड़ी चलाना सीखिए।', 'न घाबरता गाडी शिका.'],
    gym: ['Stronger than last month.', 'पिछले महीने से ज़्यादा मज़बूत।', 'मागच्या महिन्यापेक्षा दमदार.'],
    yoga: ['Begin with one breath.', 'शुरुआत एक साँस से।', 'सुरुवात एका श्वासाने.'],
    sports_academy: ['Champions start with practice.', 'चैंपियन रोज़ के अभ्यास से बनते हैं।', 'चॅम्पियन सरावातूनच घडतात.'],
    sports_shop: ['Gear up. Game on.', 'किट तैयार, खेल शुरू।', 'किट तयार, खेळ सुरू.'],
    car_service: ['Your car, running right.', 'आपकी गाड़ी, फिर से दुरुस्त।', 'तुमची गाडी, पुन्हा तंदुरुस्त.'],
    bike_service: ['Back on the road, smooth.', 'बाइक फिर से एकदम स्मूथ।', 'बाइक पुन्हा एकदम स्मूथ.'],
    vehicle_dealer: ['Drive home something you love.', 'अपनी पसंद की गाड़ी घर ले जाइए।', 'आवडती गाडी घरी न्या.'],
    tyres_batteries: ['Good grip. Sure start.', 'पकड़ मज़बूत, स्टार्ट पक्का।', 'पकड मजबूत, स्टार्ट पक्का.'],
    car_wash: ['That new-car shine, again.', 'नई गाड़ी वाली चमक, फिर से।', 'नव्या गाडीची चमक, पुन्हा.'],
    hotel: ['Rest well. Leave the rest to us.', 'आप आराम कीजिए, बाकी हम पर।', 'तुम्ही आराम करा, बाकी आमच्यावर.'],
    homestay: ['Stay like family.', 'परिवार की तरह ठहरिए।', 'घरच्यासारखे राहा.'],
    hostel_pg: ['Away from home, still at home.', 'घर से दूर, घर जैसा।', 'घरापासून दूर, घरासारखं.'],
    banquet: ['The place for your big day.', 'आपके बड़े दिन की सही जगह।', 'तुमच्या खास दिवसाची योग्य जागा.'],
    travel_agency: ['Where do you want to go?', 'कहाँ चलना है?', 'कुठे जायचंय?'],
    builder: ['The home you’ve planned for.', 'वो घर, जिसका सपना देखा है।', 'तुमच्या स्वप्नातलं घर.'],
    real_estate: ['Find the right address.', 'सही पता ढूँढिए।', 'योग्य पत्ता शोधा.'],
    building_materials: ['Strong from the first brick.', 'पहली ईंट से मज़बूत।', 'पहिल्या विटेपासून मजबूत.'],
    interior: ['Love the room you live in.', 'ऐसा घर कि मन लगे।', 'मन रमेल असं घर.'],
    home_repairs: ['Something broken? Send a photo.', 'कुछ टूटा? फ़ोटो भेजिए।', 'काही बिघडलं? फोटो पाठवा.'],
    solar_water: ['Put your roof to work.', 'अपनी छत से काम लीजिए।', 'तुमच्या छताचा उपयोग करा.'],
    ca_tax: ['Taxes done. Mind at ease.', 'टैक्स का काम हम पर, चैन आपका।', 'टॅक्सचं काम आमचं, निवांतपणा तुमचा.'],
    lawyer: ['Know your rights.', 'अपने अधिकार जानिए।', 'तुमचे हक्क जाणून घ्या.'],
    finance: ['Plan today for tomorrow.', 'कल की ज़रूरतों का प्लान, आज।', 'उद्याच्या गरजांचं नियोजन, आज.'],
    printing: ['Print that makes people look.', 'ऐसा प्रिंट कि नज़र रुक जाए।', 'नजर थांबेल असं प्रिंट.'],
    photo_studio: ['Keep the moment.', 'पल को सँभालकर रखिए।', 'क्षण जपून ठेवा.'],
    events: ['You enjoy the day. We run it.', 'आप जश्न मनाइए, काम हम पर।', 'तुम्ही आनंद घ्या, काम आमच्यावर.'],
    home_services: ['Come back to a clean home.', 'साफ़ घर में लौटिए।', 'स्वच्छ घरात परत या.'],
    agency: ['Let more people find you.', 'ज़्यादा लोग आप तक पहुँचें।', 'जास्त लोक तुमच्यापर्यंत पोहोचू द्या.'],
    other: ['How can we help you?', 'हम आपकी क्या मदद करें?', 'आम्ही तुम्हाला काय मदत करू?'],
    agri_inputs: ['A good crop starts here.', 'अच्छी फसल की शुरुआत यहाँ से।', 'चांगल्या पिकाची सुरुवात इथून.'],
    farm_equipment: ['Less labour. More done.', 'कम मेहनत, ज़्यादा काम।', 'कमी मेहनत, जास्त काम.'],
    nursery: ['Grow something today.', 'आज एक पौधा लगाइए।', 'आज एक रोप लावा.'],
    farm_produce: ['Straight from the farm.', 'सीधे खेत से।', 'थेट शेतातून.'],
    dairy_poultry: ['Fresh from our farm.', 'हमारे फार्म से ताज़ा।', 'आमच्या फार्ममधून ताजं.'],
    manufacturer: ['Tell us the size. We’ll make it.', 'साइज़ बताइए, हम बनाएँगे।', 'साइझ सांगा, आम्ही बनवू.'],
    wholesaler: ['Stock up in bulk.', 'थोक में लीजिए।', 'घाऊक खरेदी करा.'],
    fabrication: ['Built strong, to your size.', 'मज़बूत, आपके नाप का।', 'मजबूत, तुमच्या मापाचं.'],
};

/** Above this a tagline is a description, not a slogan: it goes under the big line. */
const SLOGAN = 38;

/**
 * The words at the top of a website. `big` is the line that catches the eye, `small` says what and where (the words people search for).
 * A tagline that names the place is that second line; a short one without it is the owner's slogan and becomes the big one.
 */
export function siteHero(site: PublicSite): { big: string; small: string; long: boolean } {
    const own = site.custom?.hero;
    if (own?.title || own?.text) {
        const usual = siteHero({ ...site, custom: null });
        return hero(own.title ?? usual.big, own.text ?? usual.small);
    }
    const names = [site.address.area, site.address.city].filter((x): x is string => !!x);
    const place = names.join(', ');
    const what = [site.type.label, place].filter(Boolean).join(' · ');
    const tagline = site.tagline?.trim() ?? '';
    const hasPlace = names.some((x) => tagline.toLowerCase().includes(x.toLowerCase()));
    if (tagline && !hasPlace && tagline.length <= SLOGAN) return hero(tagline, what);

    const line = SITE_HOOKS[site.type.key] ?? SITE_HOOKS[GROUP_TYPE[site.type.group] ?? 'other']!;
    const i = (['en', 'hi', 'mr'] as SiteLang[]).indexOf(site.locale);
    const small = tagline ? (hasPlace || !place ? tagline : `${tagline}${/[.!?।]$/.test(tagline) ? ' ' : ', '}${place}`) : what;
    return hero(line[i < 0 ? 0 : i]!, small);
}
/** `long`: the designs with very large type set it a size smaller. */
const hero = (big: string, small: string) => ({ big, small, long: big.length > 31 });
