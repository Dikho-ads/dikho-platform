<?php

/*
|--------------------------------------------------------------------------
| Business types
|--------------------------------------------------------------------------
|
| The one list of what a business can be. A shop picks a type (sub-category); the type decides
| everything downstream, so no other code should branch on anything else:
|
|   group     main category shown first in setup
|   (design)  every type has its own website design under the type's key: a base layout below (`templates`)
|             with the type's colours and fonts (web/app/utils/site-designs.ts). Type keys never equal a layout key.
|   playbook  copy playbook in App\Services\Playbooks (mobile|kirana|sweets|salon|clinic|coaching|general)
|   industry  template industry sent to dikho-backend for poster search
|   schema    schema.org @type for the website's JSON-LD
|   keywords  words owners type (English, Hinglish, हिन्दी, मराठी) for the instant match in setup
|
| `shops.category` keeps the playbook key for the code that already reads it; `shops.business_type`
| is the type below and `shops.site_template` the chosen design: a layout key or a type key (defaults to the type's).
|
*/

return [

    'templates' => [
        'rasoi' => ['name' => 'Rasoi', 'for' => 'Restaurants & cafés', 'groups' => ['food', 'hospitality']],
        'dukaan' => ['name' => 'Dukaan', 'for' => 'Retail shops', 'groups' => ['retail', 'grocery']],
        'circuit' => ['name' => 'Circuit', 'for' => 'Electronics, mobile & repair', 'groups' => ['electronics', 'industrial']],
        'care' => ['name' => 'Care', 'for' => 'Healthcare & clinics', 'groups' => ['health', 'beauty']],
        'glow' => ['name' => 'Glow', 'for' => 'Beauty salons & spas', 'groups' => ['beauty', 'retail']],
        'counsel' => ['name' => 'Counsel', 'for' => 'Professional & general', 'groups' => ['services', 'education']],
        'build' => ['name' => 'Build', 'for' => 'Construction & real estate', 'groups' => ['construction', 'industrial']],
        'vidya' => ['name' => 'Vidya', 'for' => 'Educational institutes', 'groups' => ['education', 'services']],
        'stay' => ['name' => 'Stay', 'for' => 'Hotels & accommodation', 'groups' => ['hospitality', 'food']],
        'garage' => ['name' => 'Garage', 'for' => 'Automotive & repair', 'groups' => ['auto', 'electronics']],
        'fit' => ['name' => 'Fit', 'for' => 'Fitness & sports', 'groups' => ['fitness', 'health']],
        'kirana' => ['name' => 'Kirana', 'for' => 'Grocery & supermarkets', 'groups' => ['grocery', 'agriculture']],
        'krishi' => ['name' => 'Krishi', 'for' => 'Agriculture & farming', 'groups' => ['agriculture', 'grocery']],
        'forge' => ['name' => 'Forge', 'for' => 'Manufacturing & industrial', 'groups' => ['industrial', 'construction']],
    ],

    'groups' => [
        'food' => ['label' => ['en' => 'Food & sweets', 'hi' => 'खाना और मिठाई', 'mr' => 'खाद्य आणि मिठाई'], 'icon' => 'food', 'template' => 'rasoi'],
        'grocery' => ['label' => ['en' => 'Grocery & daily needs', 'hi' => 'किराना और रोज़ का सामान', 'mr' => 'किराणा आणि रोजच्या वस्तू'], 'icon' => 'basket', 'template' => 'kirana'],
        'electronics' => ['label' => ['en' => 'Mobile & electronics', 'hi' => 'मोबाइल और इलेक्ट्रॉनिक्स', 'mr' => 'मोबाईल आणि इलेक्ट्रॉनिक्स'], 'icon' => 'phone', 'template' => 'circuit'],
        'retail' => ['label' => ['en' => 'Clothes, shoes & shopping', 'hi' => 'कपड़े, जूते और शॉपिंग', 'mr' => 'कपडे, चपला आणि खरेदी'], 'icon' => 'bag', 'template' => 'dukaan'],
        'beauty' => ['label' => ['en' => 'Beauty & salon', 'hi' => 'ब्यूटी और सैलून', 'mr' => 'ब्युटी आणि सलून'], 'icon' => 'scissors', 'template' => 'glow'],
        'health' => ['label' => ['en' => 'Health & medical', 'hi' => 'स्वास्थ्य और मेडिकल', 'mr' => 'आरोग्य आणि मेडिकल'], 'icon' => 'health', 'template' => 'care'],
        'education' => ['label' => ['en' => 'Education & classes', 'hi' => 'शिक्षा और क्लासेस', 'mr' => 'शिक्षण आणि क्लासेस'], 'icon' => 'book', 'template' => 'vidya'],
        'fitness' => ['label' => ['en' => 'Fitness & sports', 'hi' => 'फिटनेस और खेल', 'mr' => 'फिटनेस आणि खेळ'], 'icon' => 'dumbbell', 'template' => 'fit'],
        'auto' => ['label' => ['en' => 'Vehicles & garage', 'hi' => 'गाड़ी और गैराज', 'mr' => 'गाडी आणि गॅरेज'], 'icon' => 'car', 'template' => 'garage'],
        'hospitality' => ['label' => ['en' => 'Hotels, halls & travel', 'hi' => 'होटल, हॉल और ट्रैवल', 'mr' => 'हॉटेल, हॉल आणि प्रवास'], 'icon' => 'bed', 'template' => 'stay'],
        'construction' => ['label' => ['en' => 'Home & construction', 'hi' => 'घर और निर्माण', 'mr' => 'घर आणि बांधकाम'], 'icon' => 'home', 'template' => 'build'],
        'services' => ['label' => ['en' => 'Professional services', 'hi' => 'प्रोफेशनल सेवाएँ', 'mr' => 'व्यावसायिक सेवा'], 'icon' => 'briefcase', 'template' => 'counsel'],
        'agriculture' => ['label' => ['en' => 'Farming & agriculture', 'hi' => 'खेती और कृषि', 'mr' => 'शेती आणि कृषी'], 'icon' => 'leaf', 'template' => 'krishi'],
        'industrial' => ['label' => ['en' => 'Manufacturing & wholesale', 'hi' => 'मैन्युफैक्चरिंग और होलसेल', 'mr' => 'उत्पादन आणि घाऊक'], 'icon' => 'factory', 'template' => 'forge'],
    ],

    'types' => [
        // Food & sweets
        'restaurant' => ['group' => 'food', 'label' => ['en' => 'Restaurant', 'hi' => 'रेस्टोरेंट', 'mr' => 'रेस्टॉरंट'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'Restaurant',
            'keywords' => ['restaurant', 'dhaba', 'biryani', 'thali', 'family restaurant', 'pure veg', 'non veg', 'bhojanalay', 'khanaval', 'hotel food', 'dining', 'रेस्टॉरंट', 'रेस्टोरेंट', 'ढाबा', 'भोजनालय', 'खानावळ', 'बिर्याणी', 'थाळी']],
        'cafe' => ['group' => 'food', 'label' => ['en' => 'Café & snacks', 'hi' => 'कैफ़े और नाश्ता', 'mr' => 'कॅफे आणि नाश्ता'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'CafeOrCoffeeShop',
            'keywords' => ['cafe', 'café', 'coffee', 'tea', 'chai', 'snacks', 'vada pav', 'misal', 'nashta', 'sandwich', 'pizza', 'burger', 'fast food', 'chinese', 'tapri', 'चहा', 'नाश्ता', 'वडापाव', 'मिसळ', 'कॅफे']],
        'sweet_shop' => ['group' => 'food', 'label' => ['en' => 'Sweets & farsan', 'hi' => 'मिठाई और नमकीन', 'mr' => 'मिठाई आणि फरसाण'], 'playbook' => 'sweets', 'industry' => 'sweets', 'schema' => 'FoodEstablishment',
            'keywords' => ['sweets', 'sweet', 'mithai', 'farsan', 'namkeen', 'halwai', 'modak', 'pedha', 'kaju katli', 'chakli', 'bakarwadi', 'mithaiwala', 'मिठाई', 'फरसाण', 'नमकीन', 'स्वीट', 'पेढा', 'मोदक']],
        'bakery' => ['group' => 'food', 'label' => ['en' => 'Bakery & cakes', 'hi' => 'बेकरी और केक', 'mr' => 'बेकरी आणि केक'], 'playbook' => 'sweets', 'industry' => 'sweets', 'schema' => 'Bakery',
            'keywords' => ['bakery', 'cake', 'cakes', 'pastry', 'bread', 'biscuit', 'cookies', 'cake shop', 'बेकरी', 'केक']],
        'tiffin' => ['group' => 'food', 'label' => ['en' => 'Tiffin & cloud kitchen', 'hi' => 'टिफ़िन और क्लाउड किचन', 'mr' => 'डबा आणि क्लाउड किचन'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'FoodEstablishment',
            'keywords' => ['tiffin', 'dabba', 'mess', 'cloud kitchen', 'home food', 'ghar ka khana', 'meals', 'lunch box', 'डबा', 'मेस', 'टिफिन', 'घरगुती जेवण']],
        'juice_icecream' => ['group' => 'food', 'label' => ['en' => 'Juice & ice cream', 'hi' => 'जूस और आइसक्रीम', 'mr' => 'ज्यूस आणि आईस्क्रीम'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'IceCreamShop',
            'keywords' => ['juice', 'ice cream', 'icecream', 'kulfi', 'shake', 'milkshake', 'falooda', 'lassi', 'ज्यूस', 'आइसक्रीम', 'आईस्क्रीम', 'कुल्फी']],
        'caterer' => ['group' => 'food', 'label' => ['en' => 'Caterers', 'hi' => 'कैटरर्स', 'mr' => 'केटरर्स'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'FoodEstablishment',
            'keywords' => ['catering', 'caterer', 'caterers', 'wedding food', 'party orders', 'bulk food', 'केटरिंग', 'कैटरिंग', 'केटरर']],

        // Grocery & daily needs
        'kirana_store' => ['group' => 'grocery', 'label' => ['en' => 'Kirana / general store', 'hi' => 'किराना / जनरल स्टोर', 'mr' => 'किराणा / जनरल स्टोअर'], 'playbook' => 'kirana', 'industry' => 'grocery', 'schema' => 'GroceryStore',
            'keywords' => ['kirana', 'grocery', 'general store', 'provision', 'ration', 'daily needs', 'traders', 'किराना', 'किराणा', 'जनरल स्टोअर', 'राशन']],
        'supermarket' => ['group' => 'grocery', 'label' => ['en' => 'Supermarket', 'hi' => 'सुपरमार्केट', 'mr' => 'सुपरमार्केट'], 'playbook' => 'kirana', 'industry' => 'grocery', 'schema' => 'GroceryStore',
            'keywords' => ['supermarket', 'super market', 'mart', 'bazaar', 'hypermarket', 'department store', 'सुपरमार्केट', 'मार्ट']],
        'dairy' => ['group' => 'grocery', 'label' => ['en' => 'Dairy & milk', 'hi' => 'डेयरी और दूध', 'mr' => 'डेअरी आणि दूध'], 'playbook' => 'kirana', 'industry' => 'grocery', 'schema' => 'GroceryStore',
            'keywords' => ['dairy', 'milk', 'paneer', 'ghee', 'curd', 'dahi', 'doodh', 'दूध', 'डेअरी', 'डेयरी', 'तूप', 'पनीर']],
        'fruits_vegetables' => ['group' => 'grocery', 'label' => ['en' => 'Fruits & vegetables', 'hi' => 'फल और सब्ज़ी', 'mr' => 'फळे आणि भाजीपाला'], 'playbook' => 'kirana', 'industry' => 'grocery', 'schema' => 'GroceryStore',
            'keywords' => ['fruits', 'fruit', 'vegetables', 'vegetable', 'sabzi', 'sabji', 'bhaji', 'फळे', 'भाजी', 'सब्ज़ी', 'सब्जी', 'फल']],
        'meat_fish' => ['group' => 'grocery', 'label' => ['en' => 'Chicken, mutton & fish', 'hi' => 'चिकन, मटन और मछली', 'mr' => 'चिकन, मटण आणि मासे'], 'playbook' => 'kirana', 'industry' => 'grocery', 'schema' => 'GroceryStore',
            'keywords' => ['chicken', 'mutton', 'fish', 'meat', 'eggs', 'seafood', 'मटण', 'मटन', 'मासे', 'मछली', 'चिकन', 'अंडी']],
        'dry_fruits' => ['group' => 'grocery', 'label' => ['en' => 'Dry fruits & spices', 'hi' => 'ड्राई फ्रूट्स और मसाले', 'mr' => 'सुका मेवा आणि मसाले'], 'playbook' => 'kirana', 'industry' => 'grocery', 'schema' => 'GroceryStore',
            'keywords' => ['dry fruits', 'dryfruits', 'masala', 'spices', 'kaju', 'badam', 'मसाले', 'सुका मेवा', 'ड्राई फ्रूट']],

        // Mobile & electronics
        'mobile_shop' => ['group' => 'electronics', 'label' => ['en' => 'Mobile shop', 'hi' => 'मोबाइल शॉप', 'mr' => 'मोबाईल शॉपी'], 'playbook' => 'mobile', 'industry' => 'mobile_shop', 'schema' => 'MobilePhoneStore',
            'keywords' => ['mobile', 'mobiles', 'phone', 'phones', 'smartphone', 'sim', 'recharge', 'mobile accessories', 'mobile shop', 'मोबाईल', 'मोबाइल', 'फोन']],
        'mobile_repair' => ['group' => 'electronics', 'label' => ['en' => 'Mobile repair', 'hi' => 'मोबाइल रिपेयर', 'mr' => 'मोबाईल रिपेअर'], 'playbook' => 'mobile', 'industry' => 'mobile_shop', 'schema' => 'MobilePhoneStore',
            'keywords' => ['mobile repair', 'phone repair', 'screen replacement', 'battery replacement', 'display', 'service centre', 'repairing', 'रिपेअर', 'रिपेयर', 'दुरुस्ती']],
        'electronics_store' => ['group' => 'electronics', 'label' => ['en' => 'Electronics & appliances', 'hi' => 'इलेक्ट्रॉनिक्स और उपकरण', 'mr' => 'इलेक्ट्रॉनिक्स आणि उपकरणे'], 'playbook' => 'mobile', 'industry' => 'mobile_shop', 'schema' => 'ElectronicsStore',
            'keywords' => ['electronics', 'tv', 'led tv', 'fridge', 'refrigerator', 'ac', 'washing machine', 'appliances', 'home appliances', 'इलेक्ट्रॉनिक्स']],
        'computer_shop' => ['group' => 'electronics', 'label' => ['en' => 'Computers & CCTV', 'hi' => 'कंप्यूटर और CCTV', 'mr' => 'संगणक आणि CCTV'], 'playbook' => 'mobile', 'industry' => 'mobile_shop', 'schema' => 'ComputerStore',
            'keywords' => ['computer', 'computers', 'laptop', 'laptops', 'printer', 'cctv', 'camera installation', 'it solutions', 'कॉम्प्युटर', 'संगणक', 'लॅपटॉप']],
        'appliance_repair' => ['group' => 'electronics', 'label' => ['en' => 'AC & appliance repair', 'hi' => 'AC और उपकरण रिपेयर', 'mr' => 'AC आणि उपकरण दुरुस्ती'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'HomeAndConstructionBusiness',
            'keywords' => ['ac repair', 'ac service', 'fridge repair', 'washing machine repair', 'ro service', 'water purifier', 'inverter', 'tv repair', 'refrigeration']],

        // Clothes, shoes & shopping
        'clothing' => ['group' => 'retail', 'label' => ['en' => 'Clothing store', 'hi' => 'कपड़ों की दुकान', 'mr' => 'कपड्यांचे दुकान'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'ClothingStore',
            'keywords' => ['clothes', 'clothing', 'garments', 'saree', 'sarees', 'kurti', 'fashion', 'menswear', 'kidswear', 'readymade', 'textile', 'collection', 'dresses', 'कपडे', 'कपड़े', 'साडी', 'साड़ी', 'ड्रेस']],
        'footwear' => ['group' => 'retail', 'label' => ['en' => 'Footwear', 'hi' => 'जूते-चप्पल', 'mr' => 'चपला आणि बूट'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'ShoeStore',
            'keywords' => ['shoes', 'footwear', 'chappal', 'sandals', 'slippers', 'shoe', 'चप्पल', 'चपला', 'बूट', 'जूते']],
        'jewellery' => ['group' => 'retail', 'label' => ['en' => 'Jewellery', 'hi' => 'ज्वेलरी', 'mr' => 'दागिने'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'JewelryStore',
            'keywords' => ['jewellery', 'jewelry', 'jeweller', 'jewellers', 'gold', 'silver', 'saraf', 'imitation jewellery', 'सोने', 'चांदी', 'ज्वेलर्स', 'सराफ', 'दागिने']],
        'boutique_tailor' => ['group' => 'retail', 'label' => ['en' => 'Boutique & tailor', 'hi' => 'बुटीक और दर्ज़ी', 'mr' => 'बुटीक आणि टेलर'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'ClothingStore',
            'keywords' => ['boutique', 'tailor', 'tailors', 'stitching', 'blouse', 'darzi', 'alteration', 'designer wear', 'शिलाई', 'टेलर', 'दर्जी']],
        'gifts_stationery' => ['group' => 'retail', 'label' => ['en' => 'Gifts, toys & stationery', 'hi' => 'गिफ़्ट, खिलौने और स्टेशनरी', 'mr' => 'गिफ्ट, खेळणी आणि स्टेशनरी'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'Store',
            'keywords' => ['gift', 'gifts', 'toys', 'stationery', 'books', 'book depot', 'school supplies', 'novelty', 'खेळणी', 'स्टेशनरी', 'गिफ्ट']],
        'furniture' => ['group' => 'retail', 'label' => ['en' => 'Furniture & home décor', 'hi' => 'फ़र्नीचर और होम डेकोर', 'mr' => 'फर्निचर आणि होम डेकोर'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'FurnitureStore',
            'keywords' => ['furniture', 'sofa', 'mattress', 'decor', 'home decor', 'curtains', 'furnishing', 'फर्निचर', 'फ़र्नीचर']],
        'optical' => ['group' => 'retail', 'label' => ['en' => 'Optical & eyewear', 'hi' => 'चश्मे की दुकान', 'mr' => 'चष्म्याचे दुकान'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'Optician',
            'keywords' => ['optical', 'opticals', 'spectacles', 'eyewear', 'glasses', 'lens', 'chashma', 'चष्मा', 'चश्मा', 'ऑप्टिकल']],

        // Beauty & salon
        'salon' => ['group' => 'beauty', 'label' => ['en' => 'Hair salon', 'hi' => 'हेयर सैलून', 'mr' => 'हेअर सलून'], 'playbook' => 'salon', 'industry' => 'beauty_salon', 'schema' => 'HairSalon',
            'keywords' => ['salon', 'hair cut', 'haircut', 'barber', 'gents parlour', 'unisex salon', 'hair', 'सलून', 'सैलून', 'न्हावी', 'हेअर']],
        'beauty_parlour' => ['group' => 'beauty', 'label' => ['en' => 'Beauty parlour', 'hi' => 'ब्यूटी पार्लर', 'mr' => 'ब्युटी पार्लर'], 'playbook' => 'salon', 'industry' => 'beauty_salon', 'schema' => 'BeautySalon',
            'keywords' => ['parlour', 'parlor', 'beauty parlour', 'facial', 'threading', 'waxing', 'ladies', 'beauty', 'पार्लर', 'ब्युटी', 'ब्यूटी']],
        'spa' => ['group' => 'beauty', 'label' => ['en' => 'Spa & massage', 'hi' => 'स्पा और मसाज', 'mr' => 'स्पा आणि मसाज'], 'playbook' => 'salon', 'industry' => 'beauty_salon', 'schema' => 'DaySpa',
            'keywords' => ['spa', 'massage', 'wellness', 'body massage', 'स्पा', 'मसाज']],
        'makeup_mehendi' => ['group' => 'beauty', 'label' => ['en' => 'Makeup & mehendi artist', 'hi' => 'मेकअप और मेहंदी', 'mr' => 'मेकअप आणि मेहंदी'], 'playbook' => 'salon', 'industry' => 'beauty_salon', 'schema' => 'BeautySalon',
            'keywords' => ['makeup artist', 'make up', 'mehendi', 'mehndi', 'henna', 'bridal', 'nail art', 'मेहंदी', 'मेकअप']],

        // Health & medical
        'clinic' => ['group' => 'health', 'label' => ['en' => "Doctor's clinic", 'hi' => 'डॉक्टर का क्लिनिक', 'mr' => 'डॉक्टरांचा दवाखाना'], 'playbook' => 'clinic', 'industry' => 'healthcare_clinic', 'schema' => 'MedicalClinic',
            'keywords' => ['clinic', 'doctor', 'dr', 'physician', 'hospital', 'nursing home', 'child specialist', 'pediatric', 'gynaec', 'skin', 'दवाखाना', 'डॉक्टर', 'क्लिनिक', 'हॉस्पिटल']],
        'dental' => ['group' => 'health', 'label' => ['en' => 'Dental clinic', 'hi' => 'डेंटल क्लिनिक', 'mr' => 'दातांचा दवाखाना'], 'playbook' => 'clinic', 'industry' => 'healthcare_clinic', 'schema' => 'Dentist',
            'keywords' => ['dental', 'dentist', 'teeth', 'tooth', 'braces', 'root canal', 'दात', 'डेंटल']],
        'pharmacy' => ['group' => 'health', 'label' => ['en' => 'Medical store', 'hi' => 'मेडिकल स्टोर', 'mr' => 'मेडिकल स्टोअर'], 'playbook' => 'clinic', 'industry' => 'healthcare_clinic', 'schema' => 'Pharmacy',
            'keywords' => ['medical store', 'medical', 'chemist', 'pharmacy', 'medicines', 'druggist', 'औषध', 'मेडिकल', 'केमिस्ट']],
        'diagnostic' => ['group' => 'health', 'label' => ['en' => 'Lab & diagnostics', 'hi' => 'पैथोलॉजी लैब', 'mr' => 'पॅथॉलॉजी लॅब'], 'playbook' => 'clinic', 'industry' => 'healthcare_clinic', 'schema' => 'MedicalClinic',
            'keywords' => ['lab', 'pathology', 'blood test', 'x-ray', 'xray', 'scan', 'sonography', 'diagnostic', 'diagnostics', 'लॅब', 'लैब', 'पॅथॉलॉजी']],
        'physio' => ['group' => 'health', 'label' => ['en' => 'Physiotherapy', 'hi' => 'फ़िज़ियोथेरेपी', 'mr' => 'फिजिओथेरपी'], 'playbook' => 'clinic', 'industry' => 'healthcare_clinic', 'schema' => 'MedicalClinic',
            'keywords' => ['physio', 'physiotherapy', 'physiotherapist', 'rehab', 'फिजिओ']],
        'ayurveda' => ['group' => 'health', 'label' => ['en' => 'Ayurveda & homeopathy', 'hi' => 'आयुर्वेद और होम्योपैथी', 'mr' => 'आयुर्वेद आणि होमिओपॅथी'], 'playbook' => 'clinic', 'industry' => 'healthcare_clinic', 'schema' => 'MedicalClinic',
            'keywords' => ['ayurveda', 'ayurvedic', 'homeopathy', 'homoeopathy', 'vaidya', 'panchakarma', 'आयुर्वेद', 'होमिओपॅथी', 'होम्योपैथी']],
        'vet' => ['group' => 'health', 'label' => ['en' => 'Pet clinic & pet shop', 'hi' => 'पशु क्लिनिक और पेट शॉप', 'mr' => 'पशु दवाखाना आणि पेट शॉप'], 'playbook' => 'clinic', 'industry' => 'healthcare_clinic', 'schema' => 'VeterinaryCare',
            'keywords' => ['vet', 'veterinary', 'pet', 'pets', 'pet shop', 'dog', 'cat', 'पशु', 'पेट']],

        // Education & classes
        'coaching' => ['group' => 'education', 'label' => ['en' => 'Coaching classes', 'hi' => 'कोचिंग क्लासेस', 'mr' => 'कोचिंग क्लासेस'], 'playbook' => 'coaching', 'industry' => 'coaching_classes', 'schema' => 'EducationalOrganization',
            'keywords' => ['coaching', 'classes', 'academy', 'jee', 'neet', 'mpsc', 'upsc', 'competitive exam', 'institute', 'क्लासेस', 'कोचिंग', 'अकॅडमी']],
        'tuition' => ['group' => 'education', 'label' => ['en' => 'Tuition', 'hi' => 'ट्यूशन', 'mr' => 'शिकवणी'], 'playbook' => 'coaching', 'industry' => 'coaching_classes', 'schema' => 'EducationalOrganization',
            'keywords' => ['tuition', 'tuitions', 'tutor', 'home tuition', 'ssc', 'hsc', 'cbse', 'शिकवणी', 'ट्यूशन']],
        'school' => ['group' => 'education', 'label' => ['en' => 'School / play school', 'hi' => 'स्कूल / प्ले स्कूल', 'mr' => 'शाळा / प्ले स्कूल'], 'playbook' => 'coaching', 'industry' => 'coaching_classes', 'schema' => 'School',
            'keywords' => ['school', 'play school', 'playschool', 'preschool', 'kindergarten', 'nursery school', 'शाळा', 'स्कूल']],
        'computer_institute' => ['group' => 'education', 'label' => ['en' => 'Computer & skill courses', 'hi' => 'कंप्यूटर और स्किल कोर्स', 'mr' => 'संगणक आणि कौशल्य कोर्स'], 'playbook' => 'coaching', 'industry' => 'coaching_classes', 'schema' => 'EducationalOrganization',
            'keywords' => ['computer course', 'computer classes', 'ms-cit', 'mscit', 'tally', 'typing', 'spoken english', 'skill', 'training', 'कोर्स']],
        'music_dance' => ['group' => 'education', 'label' => ['en' => 'Music, dance & art classes', 'hi' => 'संगीत, नृत्य और कला क्लासेस', 'mr' => 'संगीत, नृत्य आणि कला वर्ग'], 'playbook' => 'coaching', 'industry' => 'coaching_classes', 'schema' => 'EducationalOrganization',
            'keywords' => ['music', 'dance', 'art', 'drawing', 'guitar', 'tabla', 'singing', 'classical', 'kathak', 'संगीत', 'नृत्य', 'डान्स', 'चित्रकला']],
        'driving_school' => ['group' => 'education', 'label' => ['en' => 'Driving school', 'hi' => 'ड्राइविंग स्कूल', 'mr' => 'ड्रायव्हिंग स्कूल'], 'playbook' => 'coaching', 'industry' => 'coaching_classes', 'schema' => 'DrivingSchool',
            'keywords' => ['driving school', 'driving classes', 'motor training', 'licence', 'ड्रायव्हिंग']],

        // Fitness & sports
        'gym' => ['group' => 'fitness', 'label' => ['en' => 'Gym', 'hi' => 'जिम', 'mr' => 'जिम'], 'playbook' => 'coaching', 'industry' => 'general', 'schema' => 'ExerciseGym',
            'keywords' => ['gym', 'fitness', 'workout', 'crossfit', 'bodybuilding', 'health club', 'जिम', 'व्यायामशाळा']],
        'yoga' => ['group' => 'fitness', 'label' => ['en' => 'Yoga & Zumba', 'hi' => 'योग और ज़ुम्बा', 'mr' => 'योगा आणि झुंबा'], 'playbook' => 'coaching', 'industry' => 'general', 'schema' => 'SportsActivityLocation',
            'keywords' => ['yoga', 'zumba', 'aerobics', 'meditation', 'pilates', 'योग', 'योगा']],
        'sports_academy' => ['group' => 'fitness', 'label' => ['en' => 'Sports academy & turf', 'hi' => 'स्पोर्ट्स अकादमी और टर्फ', 'mr' => 'क्रीडा अकादमी आणि टर्फ'], 'playbook' => 'coaching', 'industry' => 'general', 'schema' => 'SportsActivityLocation',
            'keywords' => ['cricket', 'football', 'badminton', 'swimming', 'karate', 'taekwondo', 'skating', 'sports academy', 'turf', 'box cricket', 'क्रिकेट', 'टर्फ']],
        'sports_shop' => ['group' => 'fitness', 'label' => ['en' => 'Sports shop', 'hi' => 'स्पोर्ट्स शॉप', 'mr' => 'स्पोर्ट्स शॉप'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'SportingGoodsStore',
            'keywords' => ['sports shop', 'sports goods', 'sports store', 'bat', 'cycle', 'cycles', 'bicycle', 'सायकल']],

        // Vehicles & garage
        'car_service' => ['group' => 'auto', 'label' => ['en' => 'Car garage & service', 'hi' => 'कार गैराज और सर्विस', 'mr' => 'कार गॅरेज आणि सर्व्हिस'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'AutoRepair',
            'keywords' => ['garage', 'car service', 'car repair', 'mechanic', 'denting', 'painting', 'auto works', 'motors', 'गॅरेज', 'गैराज', 'मेकॅनिक']],
        'bike_service' => ['group' => 'auto', 'label' => ['en' => 'Two-wheeler service', 'hi' => 'बाइक सर्विस', 'mr' => 'टू-व्हीलर सर्व्हिस'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'MotorcycleRepair',
            'keywords' => ['bike', 'bike service', 'two wheeler', 'scooter', 'activa', 'motorcycle', 'bike repair', 'बाईक', 'बाइक', 'दुचाकी']],
        'vehicle_dealer' => ['group' => 'auto', 'label' => ['en' => 'Vehicle showroom & used cars', 'hi' => 'गाड़ियों का शोरूम', 'mr' => 'वाहन शोरूम आणि जुन्या गाड्या'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'AutoDealer',
            'keywords' => ['showroom', 'car dealer', 'bike showroom', 'used cars', 'second hand', 'pre-owned', 'e-bike', 'electric scooter', 'शोरूम']],
        'tyres_batteries' => ['group' => 'auto', 'label' => ['en' => 'Tyres, batteries & spare parts', 'hi' => 'टायर, बैटरी और पार्ट्स', 'mr' => 'टायर, बॅटरी आणि पार्ट्स'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'AutoPartsStore',
            'keywords' => ['tyre', 'tyres', 'tire', 'battery', 'batteries', 'spare parts', 'auto parts', 'puncture', 'alignment', 'टायर', 'बॅटरी']],
        'car_wash' => ['group' => 'auto', 'label' => ['en' => 'Car wash & detailing', 'hi' => 'कार वॉश', 'mr' => 'कार वॉश'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'AutoWash',
            'keywords' => ['car wash', 'detailing', 'ceramic coating', 'car spa', 'polish', 'वॉश']],

        // Hotels, halls & travel
        'hotel' => ['group' => 'hospitality', 'label' => ['en' => 'Hotel & lodge', 'hi' => 'होटल और लॉज', 'mr' => 'हॉटेल आणि लॉज'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'Hotel',
            'keywords' => ['lodge', 'lodging', 'rooms', 'stay', 'accommodation', 'hotel rooms', 'check in', 'लॉज', 'रूम']],
        'homestay' => ['group' => 'hospitality', 'label' => ['en' => 'Homestay & resort', 'hi' => 'होमस्टे और रिसॉर्ट', 'mr' => 'होमस्टे आणि रिसॉर्ट'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'Resort',
            'keywords' => ['homestay', 'resort', 'farm stay', 'farmhouse', 'villa', 'cottage', 'agro tourism', 'campsite', 'रिसॉर्ट', 'फार्महाऊस']],
        'hostel_pg' => ['group' => 'hospitality', 'label' => ['en' => 'Hostel & PG', 'hi' => 'हॉस्टल और पीजी', 'mr' => 'हॉस्टेल आणि पीजी'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'Hostel',
            'keywords' => ['pg', 'paying guest', 'hostel', 'girls hostel', 'boys hostel', 'हॉस्टेल']],
        'banquet' => ['group' => 'hospitality', 'label' => ['en' => 'Wedding hall & lawn', 'hi' => 'शादी हॉल और लॉन', 'mr' => 'मंगल कार्यालय आणि लॉन'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'EventVenue',
            'keywords' => ['banquet', 'hall', 'lawn', 'lawns', 'mangal karyalay', 'marriage hall', 'wedding hall', 'party hall', 'मंगल कार्यालय', 'लॉन्स', 'हॉल']],
        'travel_agency' => ['group' => 'hospitality', 'label' => ['en' => 'Travels, tours & cabs', 'hi' => 'ट्रैवल्स, टूर और कैब', 'mr' => 'ट्रॅव्हल्स, टूर आणि कॅब'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'TravelAgency',
            'keywords' => ['travels', 'tours', 'tour', 'travel agency', 'cab', 'taxi', 'bus booking', 'ticket booking', 'yatra', 'ट्रॅव्हल्स', 'ट्रैवल्स', 'यात्रा']],

        // Home & construction
        'builder' => ['group' => 'construction', 'label' => ['en' => 'Builder & developer', 'hi' => 'बिल्डर और डेवलपर', 'mr' => 'बिल्डर आणि डेव्हलपर'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'HomeAndConstructionBusiness',
            'keywords' => ['builder', 'builders', 'developer', 'developers', 'construction', 'constructions', 'flats', 'project', 'बिल्डर', 'बांधकाम']],
        'real_estate' => ['group' => 'construction', 'label' => ['en' => 'Property dealer', 'hi' => 'प्रॉपर्टी डीलर', 'mr' => 'इस्टेट एजंट'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'RealEstateAgent',
            'keywords' => ['property', 'real estate', 'estate agent', 'property dealer', 'plots', 'plot', 'rent', 'resale', 'प्रॉपर्टी', 'इस्टेट', 'प्लॉट']],
        'building_materials' => ['group' => 'construction', 'label' => ['en' => 'Hardware, paints & building material', 'hi' => 'हार्डवेयर, पेंट और बिल्डिंग मटेरियल', 'mr' => 'हार्डवेअर, पेंट आणि बांधकाम साहित्य'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'HardwareStore',
            'keywords' => ['hardware', 'cement', 'steel', 'tiles', 'sanitary', 'sanitaryware', 'paints', 'paint', 'plywood', 'electricals', 'pipes', 'हार्डवेअर', 'सिमेंट', 'टाइल्स']],
        'interior' => ['group' => 'construction', 'label' => ['en' => 'Interior & carpentry', 'hi' => 'इंटीरियर और कारपेंटरी', 'mr' => 'इंटिरियर आणि सुतारकाम'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'GeneralContractor',
            'keywords' => ['interior', 'interiors', 'modular kitchen', 'carpenter', 'false ceiling', 'architect', 'architects', 'wardrobe', 'इंटिरियर', 'सुतार']],
        'home_repairs' => ['group' => 'construction', 'label' => ['en' => 'Electrician, plumber & painter', 'hi' => 'इलेक्ट्रीशियन, प्लंबर और पेंटर', 'mr' => 'इलेक्ट्रिशियन, प्लंबर आणि पेंटर'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'HomeAndConstructionBusiness',
            'keywords' => ['electrician', 'plumber', 'plumbing', 'painter', 'painting work', 'waterproofing', 'wiring', 'प्लंबर', 'इलेक्ट्रिशियन', 'पेंटर']],
        'solar_water' => ['group' => 'construction', 'label' => ['en' => 'Solar & water solutions', 'hi' => 'सोलर और पानी के समाधान', 'mr' => 'सोलर आणि पाणी उपाय'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'HomeAndConstructionBusiness',
            'keywords' => ['solar', 'rooftop solar', 'solar panel', 'water tank', 'borewell', 'ro plant', 'water heater', 'सोलर', 'बोअरवेल']],

        // Professional services
        'ca_tax' => ['group' => 'services', 'label' => ['en' => 'CA, tax & accounts', 'hi' => 'CA, टैक्स और अकाउंट्स', 'mr' => 'CA, कर आणि हिशेब'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'AccountingService',
            'keywords' => ['ca', 'chartered accountant', 'gst', 'itr', 'income tax', 'tax consultant', 'accounts', 'bookkeeping', 'audit', 'टॅक्स', 'टैक्स', 'जीएसटी']],
        'lawyer' => ['group' => 'services', 'label' => ['en' => 'Lawyer & legal', 'hi' => 'वकील और कानूनी सेवा', 'mr' => 'वकील आणि कायदेशीर सेवा'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'LegalService',
            'keywords' => ['lawyer', 'advocate', 'legal', 'notary', 'court', 'vakil', 'वकील', 'अ‍ॅडव्होकेट']],
        'finance' => ['group' => 'services', 'label' => ['en' => 'Insurance, loans & investments', 'hi' => 'बीमा, लोन और निवेश', 'mr' => 'विमा, कर्ज आणि गुंतवणूक'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'FinancialService',
            'keywords' => ['insurance', 'lic', 'loan', 'loans', 'mutual fund', 'finance', 'investment', 'home loan', 'विमा', 'बीमा', 'लोन', 'कर्ज']],
        'printing' => ['group' => 'services', 'label' => ['en' => 'Printing & xerox', 'hi' => 'प्रिंटिंग और ज़ेरॉक्स', 'mr' => 'प्रिंटिंग आणि झेरॉक्स'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'ProfessionalService',
            'keywords' => ['printing', 'printers', 'xerox', 'flex', 'banner', 'visiting card', 'offset', 'wedding cards', 'झेरॉक्स', 'प्रिंटिंग']],
        'photo_studio' => ['group' => 'services', 'label' => ['en' => 'Photo & video studio', 'hi' => 'फ़ोटो और वीडियो स्टूडियो', 'mr' => 'फोटो आणि व्हिडिओ स्टुडिओ'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'ProfessionalService',
            'keywords' => ['photographer', 'photography', 'photo studio', 'videography', 'wedding shoot', 'pre wedding', 'studio', 'फोटो', 'स्टुडिओ']],
        'events' => ['group' => 'services', 'label' => ['en' => 'Events, decor & DJ', 'hi' => 'इवेंट, डेकोर और DJ', 'mr' => 'इव्हेंट, डेकोर आणि DJ'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'ProfessionalService',
            'keywords' => ['event', 'events', 'decorator', 'decoration', 'wedding planner', 'tent', 'mandap', 'dj', 'sound system', 'डेकोरेशन', 'मंडप']],
        'home_services' => ['group' => 'services', 'label' => ['en' => 'Laundry, cleaning & pest control', 'hi' => 'लॉन्ड्री, सफ़ाई और पेस्ट कंट्रोल', 'mr' => 'लॉन्ड्री, स्वच्छता आणि पेस्ट कंट्रोल'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'ProfessionalService',
            'keywords' => ['laundry', 'dry clean', 'dry cleaners', 'ironing', 'pest control', 'cleaning', 'housekeeping', 'लॉन्ड्री', 'इस्त्री']],
        'agency' => ['group' => 'services', 'label' => ['en' => 'Consultant & agency', 'hi' => 'कंसल्टेंट और एजेंसी', 'mr' => 'सल्लागार आणि एजन्सी'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'ProfessionalService',
            'keywords' => ['consultant', 'consultancy', 'agency', 'marketing', 'it services', 'software', 'web design', 'placement', 'सल्लागार']],
        'other' => ['group' => 'services', 'label' => ['en' => 'Other business', 'hi' => 'अन्य व्यवसाय', 'mr' => 'इतर व्यवसाय'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'LocalBusiness',
            'keywords' => []],

        // Farming & agriculture
        'agri_inputs' => ['group' => 'agriculture', 'label' => ['en' => 'Seeds, fertiliser & pesticides', 'hi' => 'बीज, खाद और दवाइयाँ', 'mr' => 'बियाणे, खते आणि औषधे'], 'playbook' => 'kirana', 'industry' => 'general', 'schema' => 'Store',
            'keywords' => ['krishi kendra', 'krishi seva kendra', 'seeds', 'fertilizer', 'fertiliser', 'pesticide', 'agro', 'agro agency', 'beej', 'khad', 'खत', 'बियाणे', 'कृषी सेवा केंद्र', 'कीटकनाशक', 'खाद']],
        'farm_equipment' => ['group' => 'agriculture', 'label' => ['en' => 'Tractors, pumps & drip', 'hi' => 'ट्रैक्टर, पंप और ड्रिप', 'mr' => 'ट्रॅक्टर, पंप आणि ठिबक'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'Store',
            'keywords' => ['tractor', 'tractors', 'drip', 'drip irrigation', 'irrigation', 'sprinkler', 'pump', 'motor pump', 'farm equipment', 'ठिबक', 'ट्रॅक्टर', 'पंप']],
        'nursery' => ['group' => 'agriculture', 'label' => ['en' => 'Plant nursery', 'hi' => 'पौधों की नर्सरी', 'mr' => 'रोपवाटिका'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'GardenStore',
            'keywords' => ['nursery', 'plants', 'saplings', 'garden', 'gardening', 'रोपवाटिका', 'नर्सरी', 'रोपे']],
        'farm_produce' => ['group' => 'agriculture', 'label' => ['en' => 'Farm produce & FPO', 'hi' => 'खेत की उपज और FPO', 'mr' => 'शेतमाल आणि FPO'], 'playbook' => 'kirana', 'industry' => 'grocery', 'schema' => 'Store',
            'keywords' => ['fpo', 'farmer producer', 'organic', 'farm fresh', 'grapes', 'onion', 'pomegranate', 'jaggery', 'gul', 'जैविक', 'सेंद्रिय', 'शेतमाल', 'गूळ']],
        'dairy_poultry' => ['group' => 'agriculture', 'label' => ['en' => 'Dairy & poultry farm', 'hi' => 'डेयरी और पोल्ट्री फ़ार्म', 'mr' => 'डेअरी आणि पोल्ट्री फार्म'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'Store',
            'keywords' => ['poultry', 'poultry farm', 'goat farm', 'cattle feed', 'dairy farm', 'gaushala', 'पशुखाद्य', 'पोल्ट्री', 'गोठा']],

        // Manufacturing & wholesale
        'manufacturer' => ['group' => 'industrial', 'label' => ['en' => 'Manufacturer / factory', 'hi' => 'मैन्युफैक्चरर / फ़ैक्ट्री', 'mr' => 'उत्पादक / कारखाना'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'LocalBusiness',
            'keywords' => ['manufacturer', 'manufacturing', 'factory', 'industries', 'industry', 'pvt ltd', 'plant', 'midc', 'production', 'कारखाना', 'उत्पादक']],
        'wholesaler' => ['group' => 'industrial', 'label' => ['en' => 'Wholesaler & distributor', 'hi' => 'होलसेलर और डिस्ट्रीब्यूटर', 'mr' => 'घाऊक विक्रेता आणि वितरक'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'WholesaleStore',
            'keywords' => ['wholesale', 'wholesaler', 'distributor', 'distributors', 'supplier', 'suppliers', 'stockist', 'trading company', 'ठोक', 'घाऊक', 'होलसेल']],
        'fabrication' => ['group' => 'industrial', 'label' => ['en' => 'Fabrication & engineering works', 'hi' => 'फ़ैब्रिकेशन और इंजीनियरिंग वर्क्स', 'mr' => 'फॅब्रिकेशन आणि इंजिनिअरिंग वर्क्स'], 'playbook' => 'general', 'industry' => 'general', 'schema' => 'LocalBusiness',
            'keywords' => ['fabrication', 'fabricator', 'welding', 'cnc', 'lathe', 'engineering works', 'grill', 'shutter', 'steel work', 'फॅब्रिकेशन', 'वेल्डिंग']],
    ],

    /*
     * The six types the platform had before business types existed, for shops created then.
     */
    'legacy' => [
        'mobile' => 'mobile_shop',
        'kirana' => 'kirana_store',
        'sweets' => 'sweet_shop',
        'salon' => 'salon',
        'clinic' => 'clinic',
        'coaching' => 'coaching',
    ],

];
