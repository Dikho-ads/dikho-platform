// Questions customers of each kind of business ask before they visit, for the FAQ step in the Website module. The owner taps
// one and writes the answer: only they know it. Timings, address and contact are answered on their own (site-faqs.ts).
import type { SiteLang } from './site';

type Q = readonly [en: string, hi: string, mr: string];
const COMMON: Q[] = [
    ['Which payments do you accept?', 'आप कौन-से भुगतान लेते हैं?', 'तुम्ही कोणते पेमेंट स्वीकारता?'],
    ['Do you give a GST bill?', 'क्या आप GST बिल देते हैं?', 'तुम्ही GST बिल देता का?'],
    ['Is there parking?', 'क्या पार्किंग है?', 'पार्किंग आहे का?'],
];
const BY_GROUP: Record<string, Q[]> = {
    food: [
        ['Do you have pure veg and Jain food?', 'क्या शुद्ध शाकाहारी और जैन खाना मिलता है?', 'शुद्ध शाकाहारी आणि जैन जेवण मिळतं का?'],
        ['Do you deliver, and how far?', 'क्या आप डिलीवरी करते हैं, कितनी दूर तक?', 'तुम्ही डिलिव्हरी करता का, किती अंतरापर्यंत?'],
        ['How early should I place a big order?', 'बड़ा ऑर्डर कितने दिन पहले देना है?', 'मोठी ऑर्डर किती दिवस आधी द्यायची?'],
        ['Can I tell you about a food allergy?', 'क्या मैं खाने की एलर्जी के बारे में बता सकता हूँ?', 'खाण्याच्या अ‍ॅलर्जीबद्दल सांगू शकतो का?'],
        ['Do you take party orders?', 'क्या आप पार्टी के ऑर्डर लेते हैं?', 'तुम्ही पार्टीच्या ऑर्डर घेता का?'],
    ],
    grocery: [
        ['Do you deliver at home?', 'क्या घर पर डिलीवरी है?', 'घरपोच डिलिव्हरी आहे का?'],
        ['What is the smallest order for delivery?', 'डिलीवरी के लिए कम से कम कितना ऑर्डर?', 'डिलिव्हरीसाठी किमान ऑर्डर किती?'],
        ['When does fresh stock come?', 'ताज़ा माल कब आता है?', 'ताजा माल कधी येतो?'],
        ['Can I return a wrong or damaged item?', 'गलत या खराब सामान लौटा सकते हैं?', 'चुकीची किंवा खराब वस्तू परत करता येते का?'],
        ['Do you sell in bulk?', 'क्या थोक में मिलता है?', 'घाऊक मिळतं का?'],
    ],
    electronics: [
        ['Is there a warranty?', 'क्या वारंटी है?', 'वॉरंटी आहे का?'],
        ['Do you have EMI?', 'क्या EMI है?', 'EMI आहे का?'],
        ['Do you take old devices in exchange?', 'क्या पुराना सामान एक्सचेंज में लेते हैं?', 'जुनी वस्तू एक्स्चेंजमध्ये घेता का?'],
        ['How long does a repair take?', 'रिपेयर में कितना समय लगता है?', 'दुरुस्तीला किती वेळ लागतो?'],
        ['Is my data safe during a repair?', 'रिपेयर के दौरान मेरा डेटा सुरक्षित है?', 'दुरुस्तीदरम्यान माझा डेटा सुरक्षित असतो का?'],
    ],
    retail: [
        ['Can I exchange or return?', 'क्या बदल या लौटा सकते हैं?', 'बदलता किंवा परत करता येतं का?'],
        ['Do you deliver to other cities?', 'क्या दूसरे शहर में भेजते हैं?', 'दुसऱ्या शहरात पाठवता का?'],
        ['Can I see new stock on WhatsApp?', 'क्या नया स्टॉक WhatsApp पर देख सकते हैं?', 'नवीन स्टॉक WhatsApp वर पाहता येईल का?'],
        ['Do you make things to order?', 'क्या ऑर्डर पर बनाते हैं?', 'ऑर्डरप्रमाणे बनवून देता का?'],
        ['Do you alter or repair?', 'क्या आल्टर या रिपेयर करते हैं?', 'आल्टर किंवा दुरुस्ती करता का?'],
    ],
    beauty: [
        ['Do I need to book first?', 'क्या पहले बुक करना ज़रूरी है?', 'आधी बुकिंग करावी लागते का?'],
        ['Which products do you use?', 'आप कौन-से प्रोडक्ट इस्तेमाल करते हैं?', 'तुम्ही कोणती उत्पादनं वापरता?'],
        ['Do you come home?', 'क्या घर पर सेवा है?', 'घरी येऊन सेवा देता का?'],
        ['How long does it take?', 'कितना समय लगता है?', 'किती वेळ लागतो?'],
        ['Can I change my booking?', 'क्या बुकिंग बदल सकते हैं?', 'बुकिंग बदलता येतं का?'],
    ],
    health: [
        ['How do I book an appointment?', 'अपॉइंटमेंट कैसे लें?', 'अपॉइंटमेंट कशी घ्यायची?'],
        ['What are the charges?', 'शुल्क कितना है?', 'शुल्क किती आहे?'],
        ['What should I bring?', 'साथ में क्या लाना है?', 'सोबत काय आणायचं?'],
        ['Do you accept health insurance?', 'क्या हेल्थ इंश्योरेंस चलता है?', 'आरोग्य विमा चालतो का?'],
        ['Can I get reports on WhatsApp?', 'क्या रिपोर्ट WhatsApp पर मिल सकती है?', 'रिपोर्ट WhatsApp वर मिळू शकतो का?'],
        ['Where do I go in an emergency?', 'इमरजेंसी में कहाँ जाएँ?', 'इमर्जन्सीमध्ये कुठे जायचं?'],
    ],
    education: [
        ['When does the next batch start?', 'अगला बैच कब शुरू होगा?', 'पुढची बॅच कधी सुरू होते?'],
        ['What are the fees, and can I pay in parts?', 'फ़ीस कितनी है, क्या किस्तों में दे सकते हैं?', 'फी किती आहे, हप्त्यात भरता येते का?'],
        ['Is there a demo class?', 'क्या डेमो क्लास है?', 'डेमो क्लास आहे का?'],
        ['How many students are in a batch?', 'एक बैच में कितने छात्र हैं?', 'एका बॅचमध्ये किती विद्यार्थी असतात?'],
        ['What if a student misses a class?', 'क्लास छूट जाए तो क्या होगा?', 'क्लास चुकला तर काय?'],
    ],
    fitness: [
        ['Can I try before I join?', 'जॉइन करने से पहले ट्रायल है?', 'जॉइन करण्याआधी ट्रायल आहे का?'],
        ['Are there separate timings for women?', 'क्या महिलाओं के लिए अलग समय है?', 'महिलांसाठी वेगळी वेळ आहे का?'],
        ['Do beginners get a trainer?', 'क्या नए लोगों को ट्रेनर मिलता है?', 'नवीन लोकांना ट्रेनर मिळतो का?'],
        ['Can I pause my membership?', 'क्या मेंबरशिप रोक सकते हैं?', 'मेंबरशिप थांबवता येते का?'],
        ['What age can join?', 'किस उम्र से जॉइन कर सकते हैं?', 'कोणत्या वयापासून जॉइन करता येतं?'],
    ],
    auto: [
        ['Do you pick up and drop the vehicle?', 'क्या गाड़ी लेने-छोड़ने की सुविधा है?', 'गाडी नेण्या-आणण्याची सोय आहे का?'],
        ['How long does a service take?', 'सर्विस में कितना समय लगता है?', 'सर्व्हिसिंगला किती वेळ लागतो?'],
        ['Will you tell me the cost before the work?', 'क्या काम से पहले खर्च बताएँगे?', 'कामाआधी खर्च सांगाल का?'],
        ['Do you use original parts?', 'क्या ओरिजिनल पार्ट लगाते हैं?', 'मूळ पार्ट वापरता का?'],
        ['Is there a warranty on the work?', 'क्या काम पर वारंटी है?', 'कामावर वॉरंटी आहे का?'],
    ],
    hospitality: [
        ['What are the check-in and check-out times?', 'चेक-इन और चेक-आउट का समय क्या है?', 'चेक-इन आणि चेक-आउटची वेळ काय आहे?'],
        ['What is the cancellation policy?', 'कैंसल करने का नियम क्या है?', 'रद्द करण्याचा नियम काय आहे?'],
        ['Is food available?', 'क्या खाना मिलता है?', 'जेवण मिळतं का?'],
        ['Which ID do guests need?', 'मेहमानों को कौन-सा पहचान पत्र लाना है?', 'पाहुण्यांनी कोणतं ओळखपत्र आणायचं?'],
        ['Are children and pets welcome?', 'क्या बच्चे और पालतू आ सकते हैं?', 'मुलं आणि पाळीव प्राणी चालतात का?'],
    ],
    construction: [
        ['Do you visit the site first?', 'क्या पहले साइट देखने आते हैं?', 'आधी साइट पाहायला येता का?'],
        ['Is the estimate free?', 'क्या एस्टीमेट मुफ़्त है?', 'एस्टिमेट मोफत आहे का?'],
        ['How do I pay?', 'भुगतान कैसे करना है?', 'पैसे कसे द्यायचे?'],
        ['How long will the work take?', 'काम में कितना समय लगेगा?', 'कामाला किती वेळ लागेल?'],
        ['Is there a warranty on the work?', 'क्या काम पर वारंटी है?', 'कामावर वॉरंटी आहे का?'],
        ['Is the project registered with RERA?', 'क्या प्रोजेक्ट RERA में रजिस्टर्ड है?', 'प्रकल्प RERA मध्ये नोंदणीकृत आहे का?'],
    ],
    services: [
        ['How do we start?', 'शुरुआत कैसे करें?', 'सुरुवात कशी करायची?'],
        ['What do you charge?', 'आपका शुल्क क्या है?', 'तुमचं शुल्क काय आहे?'],
        ['Which documents do I need?', 'कौन-से कागज़ लगेंगे?', 'कोणती कागदपत्रं लागतील?'],
        ['Can we do this online?', 'क्या यह ऑनलाइन हो सकता है?', 'हे ऑनलाइन होऊ शकतं का?'],
        ['How long will it take?', 'कितना समय लगेगा?', 'किती वेळ लागेल?'],
    ],
    agriculture: [
        ['Do you deliver to the farm?', 'क्या खेत तक डिलीवरी है?', 'शेतापर्यंत डिलिव्हरी आहे का?'],
        ['Do you give advice for my crop?', 'क्या मेरी फसल के लिए सलाह देते हैं?', 'माझ्या पिकासाठी सल्ला देता का?'],
        ['Do you give a bill with batch details?', 'क्या बैच की जानकारी के साथ बिल देते हैं?', 'बॅचच्या माहितीसह बिल देता का?'],
        ['Are subsidy schemes available?', 'क्या सब्सिडी योजना मिलती है?', 'अनुदान योजना मिळते का?'],
        ['Do you sell in bulk?', 'क्या थोक में मिलता है?', 'घाऊक मिळतं का?'],
    ],
    industrial: [
        ['What is the minimum order?', 'कम से कम कितना ऑर्डर देना है?', 'किमान ऑर्डर किती आहे?'],
        ['Can you make to my drawing or sample?', 'क्या मेरी ड्रॉइंग या सैंपल से बनाते हैं?', 'माझ्या ड्रॉइंग किंवा नमुन्यावरून बनवता का?'],
        ['How long does delivery take?', 'डिलीवरी में कितना समय लगता है?', 'डिलिव्हरीला किती वेळ लागतो?'],
        ['Do you send to other states?', 'क्या दूसरे राज्यों में भेजते हैं?', 'इतर राज्यांत पाठवता का?'],
        ['Do you give test certificates?', 'क्या टेस्ट सर्टिफ़िकेट देते हैं?', 'टेस्ट सर्टिफिकेट देता का?'],
    ],
};

/** Ready questions for a group, in the website's language, without the ones already asked. */
export function faqIdeas(group: string | null | undefined, lang: SiteLang, asked: string[]): string[] {
    const i = lang === 'hi' ? 1 : lang === 'mr' ? 2 : 0;
    const have = new Set(asked.map((q) => q.trim().toLowerCase()));
    return [...(BY_GROUP[group ?? ''] ?? []), ...COMMON].map((q) => q[i]).filter((q) => !have.has(q.toLowerCase()));
}
