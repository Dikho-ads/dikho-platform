// Registrations and certificates an owner can put on the website. The keys and the fixed forms of their numbers are also
// in config/site_rules.php (`certificates`); keep the two the same. `label` is what customers read, so it says what the
// paper is and nothing more. `for` puts the usual ones for a trade first (business types, or `group:` and a group).

type Words = { en: string; hi: string; mr: string };
export type CertificateKind = { key: string; label: Words; example?: string; pattern?: RegExp; for?: string[] };
export type Certificate = { kind: string; name: string | null; number: string | null; url: string | null; logo: string | null };

export const CERTIFICATES: CertificateKind[] = [
    { key: 'udyam', label: { en: 'Udyam (MSME) registration', hi: 'उद्यम (MSME) पंजीकरण', mr: 'उद्यम (MSME) नोंदणी' }, example: 'UDYAM-MH-18-0012345', pattern: /^UDYAM-[A-Z]{2}-\d{2}-\d{7}$/ },
    { key: 'gst', label: { en: 'GSTIN', hi: 'GSTIN', mr: 'GSTIN' }, example: '27ABCDE1234F1Z5', pattern: /^\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/ },
    { key: 'shop_act', label: { en: 'Shop Act licence', hi: 'शॉप एक्ट लाइसेंस', mr: 'शॉप ॲक्ट परवाना' } },
    { key: 'trade', label: { en: 'Trade licence', hi: 'ट्रेड लाइसेंस', mr: 'व्यापार परवाना' } },
    { key: 'iso', label: { en: 'ISO certificate', hi: 'ISO प्रमाणपत्र', mr: 'ISO प्रमाणपत्र' }, example: 'ISO 9001:2015, no. 12345', for: ['group:industrial', 'group:construction', 'diagnostic'] },
    { key: 'drug', label: { en: 'Drug licence', hi: 'ड्रग लाइसेंस', mr: 'औषध परवाना' }, example: '20B-000000, 21B-000000', for: ['pharmacy', 'clinic', 'ayurveda', 'vet'] },
    { key: 'ayush', label: { en: 'AYUSH licence', hi: 'आयुष लाइसेंस', mr: 'आयुष परवाना' }, for: ['ayurveda'] },
    { key: 'clinic', label: { en: 'Clinical establishment registration', hi: 'क्लिनिकल एस्टैब्लिशमेंट पंजीकरण', mr: 'वैद्यकीय आस्थापना नोंदणी' }, for: ['clinic', 'dental', 'physio', 'ayurveda', 'diagnostic'] },
    { key: 'nabh', label: { en: 'NABH accreditation', hi: 'NABH मान्यता', mr: 'NABH मान्यता' }, for: ['clinic', 'dental', 'ayurveda'] },
    { key: 'nabl', label: { en: 'NABL accreditation', hi: 'NABL मान्यता', mr: 'NABL मान्यता' }, for: ['diagnostic'] },
    { key: 'hallmark', label: { en: 'BIS hallmark registration', hi: 'BIS हॉलमार्क पंजीकरण', mr: 'BIS हॉलमार्क नोंदणी' }, for: ['jewellery'] },
    { key: 'bis', label: { en: 'BIS licence', hi: 'BIS लाइसेंस', mr: 'BIS परवाना' }, example: 'CM/L-0000000000', for: ['group:industrial', 'group:electronics'] },
    { key: 'agmark', label: { en: 'AGMARK certificate', hi: 'एगमार्क प्रमाणपत्र', mr: 'ॲगमार्क प्रमाणपत्र' }, for: ['group:grocery', 'group:agriculture'] },
    { key: 'organic', label: { en: 'Organic certificate', hi: 'जैविक प्रमाणपत्र', mr: 'सेंद्रिय प्रमाणपत्र' }, for: ['group:agriculture'] },
    { key: 'agri', label: { en: 'Seed, fertiliser or pesticide licence', hi: 'बीज, खाद या कीटनाशक लाइसेंस', mr: 'बियाणे, खत किंवा कीटकनाशक परवाना' }, for: ['group:agriculture'] },
    { key: 'factory', label: { en: 'Factory licence', hi: 'फैक्टरी लाइसेंस', mr: 'कारखाना परवाना' }, for: ['group:industrial'] },
    { key: 'electrical', label: { en: 'Electrical contractor licence', hi: 'इलेक्ट्रिकल ठेकेदार लाइसेंस', mr: 'विद्युत ठेकेदार परवाना' }, for: ['home_repairs', 'solar_water', 'builder'] },
    { key: 'contractor', label: { en: 'Government contractor registration', hi: 'सरकारी ठेकेदार पंजीकरण', mr: 'शासकीय ठेकेदार नोंदणी' }, for: ['group:construction'] },
    { key: 'education', label: { en: 'Affiliation or recognition', hi: 'संबद्धता या मान्यता', mr: 'संलग्नता किंवा मान्यता' }, for: ['group:education'] },
    { key: 'driving', label: { en: 'Motor driving school licence', hi: 'ड्राइविंग स्कूल लाइसेंस', mr: 'मोटार ड्रायव्हिंग स्कूल परवाना' }, for: ['driving_school'] },
    { key: 'tourism', label: { en: 'Tourism department registration', hi: 'पर्यटन विभाग पंजीकरण', mr: 'पर्यटन विभाग नोंदणी' }, for: ['group:hospitality', 'travel_agency'] },
    { key: 'security', label: { en: 'Security agency licence (PSARA)', hi: 'सुरक्षा एजेंसी लाइसेंस (PSARA)', mr: 'सुरक्षा एजन्सी परवाना (PSARA)' } },
    { key: 'fire', label: { en: 'Fire safety certificate', hi: 'अग्नि सुरक्षा प्रमाणपत्र', mr: 'अग्निसुरक्षा प्रमाणपत्र' }, for: ['group:hospitality', 'banquet'] },
    { key: 'startup', label: { en: 'Startup India recognition (DPIIT)', hi: 'स्टार्टअप इंडिया मान्यता (DPIIT)', mr: 'स्टार्टअप इंडिया मान्यता (DPIIT)' }, example: 'DIPP00000' },
    { key: 'trademark', label: { en: 'Trademark registration', hi: 'ट्रेडमार्क पंजीकरण', mr: 'ट्रेडमार्क नोंदणी' } },
    { key: 'iec', label: { en: 'Import Export Code', hi: 'आयात निर्यात कोड', mr: 'आयात निर्यात कोड' }, example: 'ABCDE1234F', pattern: /^[0-9A-Z]{10}$/ },
];

const BY_KEY = Object.fromEntries(CERTIFICATES.map((c) => [c.key, c]));
export const certificateOf = (key: string): CertificateKind | undefined => BY_KEY[key];

/** Numbers with a fixed form have no spaces and capital letters; the others stay as the owner wrote them. */
export function cleanNumber(kind: string, value: string): string {
    return certificateOf(kind)?.pattern ? value.replace(/\s/g, '').toUpperCase() : value.trim();
}
export function numberLooksWrong(kind: string, value: string): boolean {
    const pattern = certificateOf(kind)?.pattern;
    return !!pattern && !!value.trim() && !pattern.test(cleanNumber(kind, value));
}

/** All kinds, the usual ones for this trade first. */
export function certificatesFor(type: string | null, group: string | null): CertificateKind[] {
    const fits = (c: CertificateKind) => !!c.for?.some((f) => f === type || f === `group:${group}`);
    const everyone = CERTIFICATES.slice(0, 3);
    return [...new Set([...everyone, ...CERTIFICATES.filter(fits), ...CERTIFICATES])];
}

// Official marks may not be redrawn, so Dikho shows one only from its real file: app/assets/legal/<key>.svg (or .png,
// .webp), for example fssai.svg, udyam.png or iso.png. A logo the owner uploads comes first.
const files = import.meta.glob('~/assets/legal/*.{svg,png,webp}', { eager: true, import: 'default', query: '?url' }) as Record<string, string>;
export const officialLogo = (key: string): string | null => Object.entries(files).find(([path]) => path.split('/').pop()!.split('.')[0] === key)?.[1] ?? null;
