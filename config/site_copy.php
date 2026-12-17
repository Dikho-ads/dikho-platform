<?php

/**
 * Starter website copy per business group and language (see App\Services\StarterSite).
 * Placeholders: {shop} {place} {city} {years}.
 */
return [
    'fitness' => [
        'en' => [
            'tagline' => 'Get fit with friendly help in {city}',
            'about' => '{shop} in {place} helps people of all ages get active and stay fit. Whether you are just starting or getting back into shape, we guide you at your own pace. Drop in, look around and ask us anything.',
            'about_years' => 'We have been helping people here stay fit for {years} years.',
            'highlights' => [
                ['title' => 'Guidance at your pace', 'text' => 'We start where you are and help you build up step by step, without pushing too hard.'],
                ['title' => 'Honest advice', 'text' => 'We tell you plainly what suits your body and goal, with no pressure to join or buy.'],
                ['title' => 'Right here in {city}', 'text' => 'Close to home, so it is easy to keep coming and stay regular.'],
            ],
            'steps' => [
                ['title' => 'Tell us your goal', 'text' => 'Call or WhatsApp us and tell us your goal or what you are looking for.'],
                ['title' => 'Visit and look around', 'text' => 'Come over, see the place and ask us all your questions.'],
                ['title' => 'Choose what suits you', 'text' => 'Pick a plan, batch or product that fits your goal and budget.'],
                ['title' => 'Start and keep going', 'text' => 'We stay in touch and help whenever you need advice or a change.'],
            ],
            'faqs' => [
                ['q' => 'I am a complete beginner. Can I join?', 'a' => 'Yes. Many people start with us as beginners. We begin slowly and help you learn the right way.'],
                ['q' => 'Can I see the place before joining?', 'a' => 'Of course. Call or WhatsApp us, then come over at a time that suits you and have a look.'],
                ['q' => 'What are your fees and timings?', 'a' => 'Fees and timings depend on the plan or batch you choose. Call or WhatsApp us and we will share the current details.'],
                ['q' => 'I have a health problem. Can I still join?', 'a' => 'Please tell us about it and check with your doctor first. We will keep it in mind while guiding you.'],
            ],
            'services' => [
                ['name' => 'Fitness training', 'detail' => 'Workouts to build strength, stamina and flexibility.'],
                ['name' => 'Weight loss or gain', 'detail' => 'A routine and guidance planned around your goal.'],
                ['name' => 'Personal training', 'detail' => 'One-to-one sessions; ask us if available.'],
                ['name' => 'Group batches', 'detail' => 'Work out with others in a batch; ask about current batches.'],
            ],
            'enquiry_prompt' => 'What is your fitness goal?',
        ],
        'hi' => [
            'tagline' => '{city} में फिट रहिए, सही साथ के साथ',
            'about' => '{place} में {shop} हर उम्र के लोगों को एक्टिव और फिट रहने में मदद करता है। चाहे आप अभी शुरुआत कर रहे हों या फिर से शेप में आना चाहते हों, हम आपकी रफ़्तार से आपको गाइड करते हैं। आइए, जगह देखिए और जो पूछना हो, बेझिझक पूछिए।',
            'about_years' => 'हम {years} साल से यहाँ लोगों को फिट रहने में मदद कर रहे हैं।',
            'highlights' => [
                ['title' => 'आपकी रफ़्तार से', 'text' => 'आप जहाँ हैं, वहीं से शुरू करके धीरे-धीरे आगे बढ़ाते हैं, ज़्यादा ज़ोर नहीं डालते।'],
                ['title' => 'सच्ची सलाह', 'text' => 'आपके शरीर और लक्ष्य के लिए जो सही है, वही साफ़ बताते हैं। जॉइन करने या खरीदने का कोई दबाव नहीं।'],
                ['title' => '{city} में ही', 'text' => 'घर के पास है, तो रोज़ आना और नियमित रहना आसान रहता है।'],
            ],
            'steps' => [
                ['title' => 'अपना लक्ष्य बताइए', 'text' => 'कॉल या WhatsApp करके अपना लक्ष्य या ज़रूरत बताइए।'],
                ['title' => 'आकर देखिए', 'text' => 'आइए, जगह देखिए और अपने सारे सवाल पूछिए।'],
                ['title' => 'सही विकल्प चुनिए', 'text' => 'अपने लक्ष्य और बजट के हिसाब से प्लान, बैच या सामान चुनिए।'],
                ['title' => 'शुरू कीजिए', 'text' => 'जब भी सलाह या बदलाव चाहिए, हम आपके साथ हैं।'],
            ],
            'faqs' => [
                ['q' => 'मैं बिल्कुल नया हूँ, क्या मैं जॉइन कर सकता हूँ?', 'a' => 'हाँ। बहुत से लोग शुरुआत से ही हमारे पास आते हैं। हम धीरे से शुरू करते हैं और सही तरीका सिखाते हैं।'],
                ['q' => 'जॉइन करने से पहले जगह देख सकते हैं?', 'a' => 'ज़रूर। कॉल या WhatsApp कीजिए, फिर अपनी सुविधा के समय आकर देख लीजिए।'],
                ['q' => 'फ़ीस और टाइमिंग क्या है?', 'a' => 'फ़ीस और टाइमिंग आपके चुने हुए प्लान या बैच पर निर्भर है। कॉल या WhatsApp कीजिए, हम अभी की जानकारी बता देंगे।'],
                ['q' => 'मुझे कोई हेल्थ प्रॉब्लम है, क्या मैं जॉइन कर सकता हूँ?', 'a' => 'पहले हमें बताइए और अपने डॉक्टर से भी सलाह लीजिए। गाइड करते समय हम इसका ध्यान रखेंगे।'],
            ],
            'services' => [
                ['name' => 'फिटनेस ट्रेनिंग', 'detail' => 'ताकत, स्टैमिना और लचीलापन बढ़ाने के लिए वर्कआउट।'],
                ['name' => 'वज़न घटाना या बढ़ाना', 'detail' => 'आपके लक्ष्य के हिसाब से रूटीन और मार्गदर्शन।'],
                ['name' => 'पर्सनल ट्रेनिंग', 'detail' => 'वन-टू-वन सेशन; उपलब्ध है या नहीं, पूछ लीजिए।'],
                ['name' => 'ग्रुप बैच', 'detail' => 'दूसरों के साथ बैच में वर्कआउट; अभी के बैच के बारे में पूछिए।'],
            ],
            'enquiry_prompt' => 'आपका फिटनेस लक्ष्य क्या है?',
        ],
        'mr' => [
            'tagline' => 'फिट राहण्यासाठी योग्य साथ, {city} मध्ये',
            'about' => '{place} येथे असलेले {shop} सर्व वयाच्या लोकांना ॲक्टिव्ह आणि फिट राहण्यासाठी मदत करते. तुम्ही नुकतीच सुरुवात करत असाल किंवा पुन्हा फिट व्हायचे असेल, आम्ही तुमच्या वेगाने मार्गदर्शन करतो. या, जागा पाहा आणि हवे ते विचारा.',
            'about_years' => 'आम्ही गेली {years} वर्षे इथे लोकांना फिट राहण्यासाठी मदत करत आहोत.',
            'highlights' => [
                ['title' => 'तुमच्या वेगाने', 'text' => 'तुम्ही जिथे आहात तिथून सुरुवात करून हळूहळू पुढे नेतो, जास्त जोर देत नाही.'],
                ['title' => 'प्रामाणिक सल्ला', 'text' => 'तुमच्या शरीरासाठी आणि ध्येयासाठी काय योग्य आहे ते स्पष्ट सांगतो. जॉइन करण्याचा किंवा खरेदीचा दबाव नाही.'],
                ['title' => '{city} मध्येच', 'text' => 'घराजवळ असल्यामुळे नियमित येणे सोपे जाते.'],
            ],
            'steps' => [
                ['title' => 'तुमचे ध्येय सांगा', 'text' => 'कॉल किंवा WhatsApp करून तुमचे ध्येय किंवा गरज सांगा.'],
                ['title' => 'येऊन पाहा', 'text' => 'या, जागा पाहा आणि तुमचे सगळे प्रश्न विचारा.'],
                ['title' => 'योग्य पर्याय निवडा', 'text' => 'तुमच्या ध्येयानुसार आणि बजेटनुसार प्लॅन, बॅच किंवा वस्तू निवडा.'],
                ['title' => 'सुरुवात करा', 'text' => 'सल्ला किंवा बदल हवा असेल तेव्हा आम्ही सोबत आहोत.'],
            ],
            'faqs' => [
                ['q' => 'मी पूर्णपणे नवीन आहे, मी जॉइन करू शकतो का?', 'a' => 'हो. बरेच लोक अगदी सुरुवातीपासून आमच्याकडे येतात. आम्ही हळू सुरुवात करतो आणि योग्य पद्धत शिकवतो.'],
                ['q' => 'जॉइन करण्याआधी जागा पाहता येईल का?', 'a' => 'नक्की. कॉल किंवा WhatsApp करा आणि तुमच्या सोयीच्या वेळी येऊन पाहा.'],
                ['q' => 'फी आणि वेळा काय आहेत?', 'a' => 'फी आणि वेळा तुम्ही निवडलेल्या प्लॅनवर किंवा बॅचवर अवलंबून आहेत. कॉल किंवा WhatsApp करा, आम्ही सध्याची माहिती देऊ.'],
                ['q' => 'मला आरोग्याची काही तक्रार आहे, तरी जॉइन करू शकतो का?', 'a' => 'आधी आम्हाला सांगा आणि तुमच्या डॉक्टरांचा सल्लाही घ्या. मार्गदर्शन करताना आम्ही याची काळजी घेऊ.'],
            ],
            'services' => [
                ['name' => 'फिटनेस ट्रेनिंग', 'detail' => 'ताकद, स्टॅमिना आणि लवचिकता वाढवण्यासाठी वर्कआउट.'],
                ['name' => 'वजन कमी किंवा वाढवणे', 'detail' => 'तुमच्या ध्येयानुसार रूटीन आणि मार्गदर्शन.'],
                ['name' => 'पर्सनल ट्रेनिंग', 'detail' => 'वन-टू-वन सेशन; उपलब्ध आहे का ते विचारा.'],
                ['name' => 'ग्रुप बॅच', 'detail' => 'इतरांसोबत बॅचमध्ये वर्कआउट; सध्याच्या बॅचबद्दल विचारा.'],
            ],
            'enquiry_prompt' => 'तुमचे फिटनेसचे ध्येय काय आहे?',
        ],
        'types' => [
            'yoga' => [
                'en' => [
                    'tagline' => 'Yoga and Zumba classes in {city}',
                    'about' => '{shop} in {place} runs yoga and Zumba classes for people of all ages. Classes go at an easy pace, so beginners feel comfortable. Visit us, see a class and ask us anything.',
                    'services' => [
                        ['name' => 'Yoga classes', 'detail' => 'Asanas, breathing and relaxation, taught step by step.'],
                        ['name' => 'Zumba and dance fitness', 'detail' => 'Fun workouts to music that build stamina.'],
                        ['name' => 'Batches for women', 'detail' => 'Ask us if separate batches are available.'],
                        ['name' => 'Private sessions', 'detail' => 'One-to-one or small group classes, if available.'],
                    ],
                    'faqs' => [
                        ['q' => 'I am not flexible. Can I do yoga?', 'a' => 'Yes. Flexibility comes with practice. We start with simple poses and build up slowly.'],
                        ['q' => 'Do I need to bring my own mat?', 'a' => 'Please call or WhatsApp us to check. We will tell you what to bring for your first class.'],
                        ['q' => 'Which batch timings are available?', 'a' => 'Batch timings can change. Call or WhatsApp us and we will share the current options.'],
                        ['q' => 'Can I join if I have back or knee pain?', 'a' => 'Tell us first and check with your doctor. Where needed, we will help you with gentler versions of poses.'],
                    ],
                    'enquiry_prompt' => 'Yoga or Zumba? Which timing suits you?',
                ],
                'hi' => [
                    'tagline' => '{city} में योगा और ज़ुम्बा क्लास',
                    'about' => '{place} में {shop} हर उम्र के लोगों के लिए योगा और ज़ुम्बा क्लास चलाता है। क्लास आराम से चलती है, ताकि नए लोग भी सहज महसूस करें। आइए, क्लास देखिए और जो पूछना हो पूछिए।',
                    'services' => [
                        ['name' => 'योगा क्लास', 'detail' => 'आसन, प्राणायाम और रिलैक्सेशन, स्टेप बाय स्टेप सिखाए जाते हैं।'],
                        ['name' => 'ज़ुम्बा और डांस फिटनेस', 'detail' => 'म्यूज़िक के साथ मज़ेदार वर्कआउट, जो स्टैमिना बढ़ाता है।'],
                        ['name' => 'महिलाओं के बैच', 'detail' => 'अलग बैच उपलब्ध है या नहीं, पूछ लीजिए।'],
                        ['name' => 'प्राइवेट सेशन', 'detail' => 'वन-टू-वन या छोटे ग्रुप की क्लास, अगर उपलब्ध हो।'],
                    ],
                    'faqs' => [
                        ['q' => 'मेरा शरीर लचीला नहीं है, क्या मैं योगा कर सकता हूँ?', 'a' => 'हाँ। लचीलापन प्रैक्टिस से आता है। हम आसान आसनों से शुरू करते हैं और धीरे-धीरे आगे बढ़ते हैं।'],
                        ['q' => 'क्या अपना मैट साथ लाना होगा?', 'a' => 'कॉल या WhatsApp करके पूछ लीजिए। पहली क्लास में क्या लाना है, हम बता देंगे।'],
                        ['q' => 'बैच किस-किस टाइम पर हैं?', 'a' => 'बैच का टाइम बदल सकता है। कॉल या WhatsApp कीजिए, हम अभी के विकल्प बता देंगे।'],
                        ['q' => 'कमर या घुटने में दर्द हो तो क्या जॉइन कर सकते हैं?', 'a' => 'पहले हमें बताइए और डॉक्टर से भी पूछ लीजिए। ज़रूरत हो तो हम आसनों के आसान रूप करवाएँगे।'],
                    ],
                    'enquiry_prompt' => 'योगा या ज़ुम्बा? कौन-सा टाइम ठीक रहेगा?',
                ],
                'mr' => [
                    'tagline' => '{city} मध्ये योगा आणि झुंबा क्लास',
                    'about' => '{place} येथे असलेले {shop} सर्व वयाच्या लोकांसाठी योगा आणि झुंबा क्लास घेते. क्लास आरामात चालतात, त्यामुळे नवीन लोकांनाही अवघड वाटत नाही. या, क्लास पाहा आणि हवे ते विचारा.',
                    'services' => [
                        ['name' => 'योगा क्लास', 'detail' => 'आसने, प्राणायाम आणि रिलॅक्सेशन, टप्प्याटप्प्याने शिकवले जाते.'],
                        ['name' => 'झुंबा आणि डान्स फिटनेस', 'detail' => 'म्युझिकसोबत मजेशीर वर्कआउट, स्टॅमिना वाढवण्यासाठी.'],
                        ['name' => 'महिलांसाठी बॅच', 'detail' => 'वेगळी बॅच उपलब्ध आहे का, ते विचारा.'],
                        ['name' => 'प्रायव्हेट सेशन', 'detail' => 'वन-टू-वन किंवा छोट्या ग्रुपचे क्लास, उपलब्ध असल्यास.'],
                    ],
                    'faqs' => [
                        ['q' => 'माझे शरीर लवचिक नाही, मी योगा करू शकतो का?', 'a' => 'हो. लवचिकता सरावाने येते. आम्ही सोप्या आसनांपासून सुरुवात करतो आणि हळूहळू पुढे जातो.'],
                        ['q' => 'स्वतःची मॅट सोबत आणावी लागेल का?', 'a' => 'कॉल किंवा WhatsApp करून विचारा. पहिल्या क्लासला काय आणायचे ते आम्ही सांगू.'],
                        ['q' => 'कोणत्या वेळांच्या बॅच आहेत?', 'a' => 'बॅचच्या वेळा बदलू शकतात. कॉल किंवा WhatsApp करा, आम्ही सध्याचे पर्याय सांगू.'],
                        ['q' => 'पाठ किंवा गुडघे दुखत असतील तर जॉइन करता येईल का?', 'a' => 'आधी आम्हाला सांगा आणि डॉक्टरांनाही विचारा. गरज असेल तर आम्ही आसनांचे सोपे प्रकार करून घेऊ.'],
                    ],
                    'enquiry_prompt' => 'योगा की झुंबा? कोणती वेळ सोयीची आहे?',
                ],
            ],
            'sports_academy' => [
                'en' => [
                    'tagline' => 'Sports coaching for kids and adults in {city}',
                    'about' => '{shop} in {place} offers sports coaching and a place to practise and play. Children and adults learn the basics, build fitness and enjoy the game. Ask us about the sports, batches and bookings we have.',
                    'services' => [
                        ['name' => 'Coaching batches', 'detail' => 'Regular coaching for kids and adults, based on age and level.'],
                        ['name' => 'Turf or ground booking', 'detail' => 'Book a slot to play with friends, if available.'],
                        ['name' => 'Fitness for players', 'detail' => 'Drills to build speed, stamina and strength.'],
                        ['name' => 'Match practice', 'detail' => 'Practice games to build confidence and teamwork.'],
                    ],
                    'faqs' => [
                        ['q' => 'From what age can children join?', 'a' => 'It depends on the sport and batch. Tell us the age of your child on call or WhatsApp and we will guide you.'],
                        ['q' => 'Which sports do you coach?', 'a' => 'Please call or WhatsApp us. We will tell you the sports and batches running right now.'],
                        ['q' => 'Can we book the ground for a match?', 'a' => 'Ask us on call or WhatsApp. We will share the free slots and booking details.'],
                        ['q' => 'Do we need our own kit?', 'a' => 'Some basic kit may be needed. We will tell you what to bring before you start.'],
                    ],
                    'enquiry_prompt' => 'Which sport, and for whom?',
                ],
                'hi' => [
                    'tagline' => '{city} में बच्चों और बड़ों के लिए स्पोर्ट्स कोचिंग',
                    'about' => '{place} में {shop} स्पोर्ट्स कोचिंग और खेलने व प्रैक्टिस करने की जगह देता है। यहाँ बच्चे और बड़े खेल की बुनियादी बातें सीखते हैं, फिटनेस बढ़ाते हैं और खेल का मज़ा लेते हैं। कौन-से खेल, बैच और बुकिंग हैं, हमसे पूछिए।',
                    'services' => [
                        ['name' => 'कोचिंग बैच', 'detail' => 'बच्चों और बड़ों के लिए उम्र और लेवल के हिसाब से नियमित कोचिंग।'],
                        ['name' => 'टर्फ या ग्राउंड बुकिंग', 'detail' => 'दोस्तों के साथ खेलने के लिए स्लॉट बुक कीजिए, अगर उपलब्ध हो।'],
                        ['name' => 'खिलाड़ियों की फिटनेस', 'detail' => 'स्पीड, स्टैमिना और ताकत बढ़ाने वाली ड्रिल।'],
                        ['name' => 'मैच प्रैक्टिस', 'detail' => 'आत्मविश्वास और टीमवर्क बढ़ाने के लिए प्रैक्टिस मैच।'],
                    ],
                    'faqs' => [
                        ['q' => 'बच्चे किस उम्र से जॉइन कर सकते हैं?', 'a' => 'यह खेल और बैच पर निर्भर है। बच्चे की उम्र कॉल या WhatsApp पर बताइए, हम सही जानकारी देंगे।'],
                        ['q' => 'आप कौन-कौन से खेल सिखाते हैं?', 'a' => 'कॉल या WhatsApp कीजिए। अभी कौन-से खेल और बैच चल रहे हैं, हम बता देंगे।'],
                        ['q' => 'क्या मैच के लिए ग्राउंड बुक कर सकते हैं?', 'a' => 'कॉल या WhatsApp पर पूछिए। खाली स्लॉट और बुकिंग की जानकारी हम दे देंगे।'],
                        ['q' => 'क्या अपनी किट लानी होगी?', 'a' => 'कुछ बेसिक सामान लग सकता है। शुरू करने से पहले हम बता देंगे कि क्या लाना है।'],
                    ],
                    'enquiry_prompt' => 'कौन-सा खेल, और किसके लिए?',
                ],
                'mr' => [
                    'tagline' => '{city} मध्ये मुलांसाठी आणि मोठ्यांसाठी स्पोर्ट्स कोचिंग',
                    'about' => '{place} येथे असलेले {shop} स्पोर्ट्स कोचिंग आणि खेळण्यासाठी, सरावासाठी जागा देते. इथे मुले आणि मोठे खेळाच्या मूलभूत गोष्टी शिकतात, फिटनेस वाढवतात आणि खेळाचा आनंद घेतात. कोणते खेळ, बॅच आणि बुकिंग आहेत ते आम्हाला विचारा.',
                    'services' => [
                        ['name' => 'कोचिंग बॅच', 'detail' => 'मुलांसाठी आणि मोठ्यांसाठी वय आणि लेव्हलनुसार नियमित कोचिंग.'],
                        ['name' => 'टर्फ किंवा ग्राउंड बुकिंग', 'detail' => 'मित्रांसोबत खेळण्यासाठी स्लॉट बुक करा, उपलब्ध असल्यास.'],
                        ['name' => 'खेळाडूंसाठी फिटनेस', 'detail' => 'वेग, स्टॅमिना आणि ताकद वाढवणारे ड्रिल.'],
                        ['name' => 'मॅचचा सराव', 'detail' => 'आत्मविश्वास आणि टीमवर्क वाढवण्यासाठी सराव सामने.'],
                    ],
                    'faqs' => [
                        ['q' => 'मुले कोणत्या वयापासून जॉइन करू शकतात?', 'a' => 'हे खेळ आणि बॅचवर अवलंबून आहे. मुलाचे वय कॉल किंवा WhatsApp वर सांगा, आम्ही मार्गदर्शन करू.'],
                        ['q' => 'तुम्ही कोणते खेळ शिकवता?', 'a' => 'कॉल किंवा WhatsApp करा. सध्या कोणते खेळ आणि बॅच सुरू आहेत ते आम्ही सांगू.'],
                        ['q' => 'मॅचसाठी ग्राउंड बुक करता येईल का?', 'a' => 'कॉल किंवा WhatsApp वर विचारा. रिकामे स्लॉट आणि बुकिंगची माहिती आम्ही देऊ.'],
                        ['q' => 'स्वतःचे किट आणावे लागेल का?', 'a' => 'काही बेसिक साहित्य लागू शकते. सुरुवात करण्याआधी काय आणायचे ते आम्ही सांगू.'],
                    ],
                    'enquiry_prompt' => 'कोणता खेळ, आणि कोणासाठी?',
                ],
            ],
            'sports_shop' => [
                'en' => [
                    'tagline' => 'Sports gear and fitness equipment in {city}',
                    'about' => '{shop} in {place} keeps sports gear, fitness equipment and sportswear for players of all levels. We help you pick the right size and item for your game. Call, WhatsApp or drop in to check what is in stock.',
                    'services' => [
                        ['name' => 'Cricket and team sports', 'detail' => 'Bats, balls, kits and gear for many team games.'],
                        ['name' => 'Fitness equipment', 'detail' => 'Dumbbells, mats, skipping ropes and home workout gear.'],
                        ['name' => 'Sports shoes and wear', 'detail' => 'Shoes, jerseys and track wear in different sizes.'],
                        ['name' => 'Bulk orders', 'detail' => 'Ask us about orders for schools, clubs and academies.'],
                    ],
                    'faqs' => [
                        ['q' => 'Can you check if an item is in stock?', 'a' => 'Yes. Send the item name or a photo on WhatsApp and we will tell you.'],
                        ['q' => 'Do you take orders for schools or teams?', 'a' => 'Ask us. Share the list and quantity on WhatsApp and we will get back with details.'],
                        ['q' => 'Can I exchange if the size does not fit?', 'a' => 'Please ask about exchange rules when you buy. Keep the bill and tags safe.'],
                        ['q' => 'Can you help me choose the right gear?', 'a' => 'Of course. Tell us your game, level and budget, and we will show you suitable options.'],
                    ],
                    'enquiry_prompt' => 'Which sports item are you looking for?',
                ],
                'hi' => [
                    'tagline' => '{city} में स्पोर्ट्स का सामान और फिटनेस इक्विपमेंट',
                    'about' => '{place} में {shop} पर हर लेवल के खिलाड़ियों के लिए स्पोर्ट्स का सामान, फिटनेस इक्विपमेंट और स्पोर्ट्सवियर मिलता है। आपके खेल के लिए सही साइज़ और सही चीज़ चुनने में हम मदद करते हैं। स्टॉक जानने के लिए कॉल, WhatsApp कीजिए या दुकान पर आइए।',
                    'services' => [
                        ['name' => 'क्रिकेट और टीम गेम', 'detail' => 'कई टीम गेम के लिए बैट, बॉल, किट और सामान।'],
                        ['name' => 'फिटनेस इक्विपमेंट', 'detail' => 'डम्बल, मैट, रस्सी और घर पर वर्कआउट का सामान।'],
                        ['name' => 'स्पोर्ट्स शूज़ और कपड़े', 'detail' => 'अलग-अलग साइज़ में शूज़, जर्सी और ट्रैक सूट।'],
                        ['name' => 'बल्क ऑर्डर', 'detail' => 'स्कूल, क्लब और अकैडमी के ऑर्डर के बारे में पूछिए।'],
                    ],
                    'faqs' => [
                        ['q' => 'क्या आप बता सकते हैं कि सामान स्टॉक में है?', 'a' => 'हाँ। सामान का नाम या फोटो WhatsApp पर भेजिए, हम बता देंगे।'],
                        ['q' => 'क्या स्कूल या टीम के लिए ऑर्डर लेते हैं?', 'a' => 'पूछ लीजिए। लिस्ट और मात्रा WhatsApp पर भेजिए, हम पूरी जानकारी के साथ जवाब देंगे।'],
                        ['q' => 'साइज़ सही न आए तो क्या बदल सकते हैं?', 'a' => 'खरीदते समय एक्सचेंज के नियम पूछ लीजिए। बिल और टैग संभालकर रखिए।'],
                        ['q' => 'क्या सही सामान चुनने में मदद करेंगे?', 'a' => 'ज़रूर। अपना खेल, लेवल और बजट बताइए, हम आपके लिए सही विकल्प दिखाएँगे।'],
                    ],
                    'enquiry_prompt' => 'आपको कौन-सा स्पोर्ट्स सामान चाहिए?',
                ],
                'mr' => [
                    'tagline' => '{city} मध्ये स्पोर्ट्सचे साहित्य आणि फिटनेस इक्विपमेंट',
                    'about' => '{place} येथे असलेल्या {shop} मध्ये सर्व लेव्हलच्या खेळाडूंसाठी स्पोर्ट्सचे साहित्य, फिटनेस इक्विपमेंट आणि स्पोर्ट्सवेअर मिळते. तुमच्या खेळासाठी योग्य साइज आणि योग्य वस्तू निवडायला आम्ही मदत करतो. स्टॉक विचारण्यासाठी कॉल, WhatsApp करा किंवा दुकानात या.',
                    'services' => [
                        ['name' => 'क्रिकेट आणि टीम गेम्स', 'detail' => 'अनेक टीम गेम्ससाठी बॅट, बॉल, किट आणि साहित्य.'],
                        ['name' => 'फिटनेस इक्विपमेंट', 'detail' => 'डंबेल, मॅट, दोरी आणि घरी वर्कआउटचे साहित्य.'],
                        ['name' => 'स्पोर्ट्स शूज आणि कपडे', 'detail' => 'वेगवेगळ्या साइजमध्ये शूज, जर्सी आणि ट्रॅक सूट.'],
                        ['name' => 'बल्क ऑर्डर', 'detail' => 'शाळा, क्लब आणि अकॅडमीच्या ऑर्डरबद्दल विचारा.'],
                    ],
                    'faqs' => [
                        ['q' => 'एखादी वस्तू स्टॉकमध्ये आहे का ते सांगाल का?', 'a' => 'हो. वस्तूचे नाव किंवा फोटो WhatsApp वर पाठवा, आम्ही सांगू.'],
                        ['q' => 'शाळा किंवा टीमसाठी ऑर्डर घेता का?', 'a' => 'विचारा. यादी आणि संख्या WhatsApp वर पाठवा, आम्ही पूर्ण माहितीसह उत्तर देऊ.'],
                        ['q' => 'साइज बसली नाही तर बदलून मिळेल का?', 'a' => 'खरेदी करताना एक्सचेंजचे नियम विचारून घ्या. बिल आणि टॅग जपून ठेवा.'],
                        ['q' => 'योग्य साहित्य निवडायला मदत कराल का?', 'a' => 'नक्की. तुमचा खेळ, लेव्हल आणि बजेट सांगा, आम्ही योग्य पर्याय दाखवू.'],
                    ],
                    'enquiry_prompt' => 'तुम्हाला कोणते स्पोर्ट्स साहित्य हवे आहे?',
                ],
            ],
        ],
    ],
    'auto' => [
        'en' => [
            'tagline' => 'Care for your car and bike in {city}',
            'about' => '{shop} in {place} looks after cars and two-wheelers for people in {city}. We explain what your vehicle needs in simple words before we start any work. Call or WhatsApp us to book a visit.',
            'about_years' => 'We have been looking after vehicles here for {years} years.',
            'highlights' => [
                ['title' => 'Clear prices upfront', 'text' => 'We share the price clearly before any work or deal, so there are no surprises.'],
                ['title' => 'Explained in simple words', 'text' => 'We show you what your vehicle needs and why, in plain language.'],
                ['title' => 'Right here in {city}', 'text' => 'Easy to reach when your vehicle needs attention, without a long trip.'],
            ],
            'steps' => [
                ['title' => 'Call or WhatsApp us', 'text' => 'Tell us your vehicle model and what you need.'],
                ['title' => 'Visit us', 'text' => 'Come over at a time that suits you and talk to us directly.'],
                ['title' => 'Get a clear quote', 'text' => 'We check what is needed and tell you the price before going ahead.'],
                ['title' => 'Ride away sorted', 'text' => 'Once done, we explain what was done and you are good to go.'],
            ],
            'faqs' => [
                ['q' => 'Do you work on all makes and models?', 'a' => 'We handle most common models. Send your vehicle model on WhatsApp and we will tell you if we can help.'],
                ['q' => 'How long will the work take?', 'a' => 'It depends on the work needed. After checking the vehicle, we will give you an expected time.'],
                ['q' => 'Do you use genuine spare parts?', 'a' => 'Before fitting anything, we tell you which part we will use and what options are available.'],
                ['q' => 'Can I get an estimate before the work?', 'a' => 'Yes. We check the vehicle and share the expected cost before starting any work.'],
            ],
            'services' => [
                ['name' => 'General service', 'detail' => 'Regular check-up, oil change and basic servicing.'],
                ['name' => 'Repairs', 'detail' => 'Engine, brakes, clutch, electrical and other repair work.'],
                ['name' => 'Tyres and batteries', 'detail' => 'Check, repair or replace tyres and batteries.'],
                ['name' => 'Washing and cleaning', 'detail' => 'Wash and interior cleaning; ask us what is available.'],
            ],
            'enquiry_prompt' => 'Which vehicle, and what work does it need?',
        ],
        'hi' => [
            'tagline' => '{city} में आपकी कार और बाइक की देखभाल',
            'about' => '{place} में {shop} {city} के लोगों की कार और टू-व्हीलर की देखभाल करता है। काम शुरू करने से पहले हम आसान शब्दों में बताते हैं कि गाड़ी को क्या चाहिए। विज़िट बुक करने के लिए कॉल या WhatsApp कीजिए।',
            'about_years' => 'हम {years} साल से यहाँ गाड़ियों की देखभाल कर रहे हैं।',
            'highlights' => [
                ['title' => 'पहले से साफ़ दाम', 'text' => 'किसी भी काम या सौदे से पहले दाम साफ़ बता देते हैं, बाद में कोई सरप्राइज़ नहीं।'],
                ['title' => 'आसान शब्दों में', 'text' => 'गाड़ी को क्या चाहिए और क्यों, सीधी भाषा में समझाते हैं।'],
                ['title' => '{city} में ही', 'text' => 'गाड़ी में कुछ हो जाए तो दूर जाने की ज़रूरत नहीं, हम पास ही हैं।'],
            ],
            'steps' => [
                ['title' => 'कॉल या WhatsApp कीजिए', 'text' => 'अपनी गाड़ी का मॉडल और काम बताइए।'],
                ['title' => 'हमारे पास आइए', 'text' => 'अपनी सुविधा के समय आइए और सीधे हमसे बात कीजिए।'],
                ['title' => 'साफ़ कोटेशन लीजिए', 'text' => 'हम देखकर बताते हैं कि क्या करना है, और आगे बढ़ने से पहले दाम बताते हैं।'],
                ['title' => 'बेफ़िक्र होकर जाइए', 'text' => 'काम पूरा होने पर हम बताते हैं कि क्या-क्या किया गया।'],
            ],
            'faqs' => [
                ['q' => 'क्या आप सभी कंपनियों की गाड़ियों पर काम करते हैं?', 'a' => 'ज़्यादातर आम मॉडल पर काम करते हैं। गाड़ी का मॉडल WhatsApp पर भेजिए, हम बता देंगे कि मदद कर सकते हैं या नहीं।'],
                ['q' => 'काम में कितना समय लगेगा?', 'a' => 'यह काम पर निर्भर है। गाड़ी देखने के बाद हम अंदाज़न समय बता देंगे।'],
                ['q' => 'क्या आप असली स्पेयर पार्ट्स लगाते हैं?', 'a' => 'कोई भी पार्ट लगाने से पहले हम बताते हैं कि कौन-सा पार्ट लगेगा और क्या विकल्प हैं।'],
                ['q' => 'क्या काम से पहले खर्च का अंदाज़ा मिलेगा?', 'a' => 'हाँ। गाड़ी देखकर, काम शुरू करने से पहले हम अंदाज़न खर्च बता देते हैं।'],
            ],
            'services' => [
                ['name' => 'जनरल सर्विस', 'detail' => 'नियमित जाँच, ऑयल चेंज और बेसिक सर्विसिंग।'],
                ['name' => 'रिपेयर', 'detail' => 'इंजन, ब्रेक, क्लच, इलेक्ट्रिकल और दूसरे रिपेयर के काम।'],
                ['name' => 'टायर और बैटरी', 'detail' => 'टायर और बैटरी की जाँच, रिपेयर या बदलना।'],
                ['name' => 'धुलाई और सफ़ाई', 'detail' => 'वॉश और अंदर की सफ़ाई; क्या उपलब्ध है, पूछिए।'],
            ],
            'enquiry_prompt' => 'कौन-सी गाड़ी, और क्या काम करवाना है?',
        ],
        'mr' => [
            'tagline' => '{city} मध्ये तुमच्या कार आणि बाईकची काळजी',
            'about' => '{place} येथे असलेले {shop} {city} मधील लोकांच्या कार आणि टू-व्हीलरची काळजी घेते. कोणतेही काम सुरू करण्याआधी गाडीला काय हवे आहे ते आम्ही सोप्या शब्दांत सांगतो. भेट ठरवण्यासाठी कॉल किंवा WhatsApp करा.',
            'about_years' => 'आम्ही गेली {years} वर्षे इथे गाड्यांची काळजी घेत आहोत.',
            'highlights' => [
                ['title' => 'आधीच स्पष्ट किंमत', 'text' => 'कोणत्याही कामाआधी किंवा व्यवहाराआधी किंमत स्पष्ट सांगतो, नंतर कोणतेही सरप्राइज नाही.'],
                ['title' => 'सोप्या शब्दांत', 'text' => 'गाडीला काय हवे आणि का, ते साध्या भाषेत समजावून सांगतो.'],
                ['title' => '{city} मध्येच', 'text' => 'गाडीला काही झाले तर लांब जाण्याची गरज नाही, आम्ही जवळच आहोत.'],
            ],
            'steps' => [
                ['title' => 'कॉल किंवा WhatsApp करा', 'text' => 'तुमच्या गाडीचे मॉडेल आणि काम सांगा.'],
                ['title' => 'आमच्याकडे या', 'text' => 'तुमच्या सोयीच्या वेळी या आणि थेट आमच्याशी बोला.'],
                ['title' => 'स्पष्ट कोटेशन घ्या', 'text' => 'काय करायचे ते पाहून सांगतो आणि पुढे जाण्याआधी किंमत सांगतो.'],
                ['title' => 'निश्चिंत होऊन जा', 'text' => 'काम पूर्ण झाल्यावर काय काय केले ते आम्ही समजावून सांगतो.'],
            ],
            'faqs' => [
                ['q' => 'तुम्ही सर्व कंपन्यांच्या गाड्यांवर काम करता का?', 'a' => 'बहुतेक सामान्य मॉडेलवर काम करतो. गाडीचे मॉडेल WhatsApp वर पाठवा, मदत करू शकतो का ते आम्ही सांगू.'],
                ['q' => 'कामाला किती वेळ लागेल?', 'a' => 'हे कामावर अवलंबून आहे. गाडी पाहिल्यानंतर आम्ही अंदाजे वेळ सांगू.'],
                ['q' => 'तुम्ही ओरिजिनल स्पेअर पार्ट्स वापरता का?', 'a' => 'कोणताही पार्ट बसवण्याआधी कोणता पार्ट वापरणार आणि कोणते पर्याय आहेत ते आम्ही सांगतो.'],
                ['q' => 'काम सुरू होण्याआधी खर्चाचा अंदाज मिळेल का?', 'a' => 'हो. गाडी पाहून, काम सुरू करण्याआधी आम्ही अंदाजे खर्च सांगतो.'],
            ],
            'services' => [
                ['name' => 'जनरल सर्व्हिस', 'detail' => 'नियमित तपासणी, ऑइल चेंज आणि बेसिक सर्व्हिसिंग.'],
                ['name' => 'दुरुस्ती', 'detail' => 'इंजिन, ब्रेक, क्लच, इलेक्ट्रिकल आणि इतर दुरुस्तीची कामे.'],
                ['name' => 'टायर आणि बॅटरी', 'detail' => 'टायर आणि बॅटरीची तपासणी, दुरुस्ती किंवा बदलणे.'],
                ['name' => 'धुलाई आणि सफाई', 'detail' => 'वॉश आणि आतली सफाई; काय उपलब्ध आहे ते विचारा.'],
            ],
            'enquiry_prompt' => 'कोणती गाडी, आणि कोणते काम करायचे आहे?',
        ],
        'types' => [
            'vehicle_dealer' => [
                'en' => [
                    'tagline' => 'Find your next vehicle in {city}',
                    'about' => '{shop} in {place} helps people in {city} find the right car or two-wheeler for their needs and budget. We explain the options, papers and process in simple words. Visit us or WhatsApp to check what is available.',
                    'services' => [
                        ['name' => 'Vehicle sales', 'detail' => 'New or used vehicles; ask us what is in stock.'],
                        ['name' => 'Test drive', 'detail' => 'Try the vehicle before you decide, where possible.'],
                        ['name' => 'Loan and insurance help', 'detail' => 'Ask us about finance and insurance options.'],
                        ['name' => 'Exchange your vehicle', 'detail' => 'Ask if we take your old vehicle in exchange.'],
                        ['name' => 'Paperwork help', 'detail' => 'Help with transfer, registration and other papers.'],
                    ],
                    'faqs' => [
                        ['q' => 'Can I take a test drive?', 'a' => 'Ask us on call or WhatsApp. We will tell you which vehicles are available to try.'],
                        ['q' => 'Do you help with a vehicle loan?', 'a' => 'Ask us. We can tell you what finance options may be available for the vehicle you choose.'],
                        ['q' => 'Can I exchange my old vehicle?', 'a' => 'Send details and photos of your vehicle on WhatsApp. We will tell you if an exchange is possible.'],
                        ['q' => 'Will you help with the transfer papers?', 'a' => 'We explain which papers are needed and guide you through the process step by step.'],
                    ],
                    'enquiry_prompt' => 'Which vehicle and budget are you looking at?',
                ],
                'hi' => [
                    'tagline' => '{city} में अपनी अगली गाड़ी ढूँढिए',
                    'about' => '{place} में {shop} {city} के लोगों को उनकी ज़रूरत और बजट के हिसाब से सही कार या टू-व्हीलर ढूँढने में मदद करता है। विकल्प, कागज़ात और पूरा प्रोसेस हम आसान शब्दों में समझाते हैं। अभी क्या उपलब्ध है, जानने के लिए आइए या WhatsApp कीजिए।',
                    'services' => [
                        ['name' => 'गाड़ियों की बिक्री', 'detail' => 'नई या पुरानी गाड़ियाँ; स्टॉक में क्या है, पूछिए।'],
                        ['name' => 'टेस्ट ड्राइव', 'detail' => 'फ़ैसला करने से पहले गाड़ी चलाकर देखिए, जहाँ संभव हो।'],
                        ['name' => 'लोन और इंश्योरेंस मदद', 'detail' => 'फ़ाइनेंस और इंश्योरेंस के विकल्पों के बारे में पूछिए।'],
                        ['name' => 'पुरानी गाड़ी एक्सचेंज', 'detail' => 'पुरानी गाड़ी एक्सचेंज में लेते हैं या नहीं, पूछ लीजिए।'],
                        ['name' => 'कागज़ात में मदद', 'detail' => 'ट्रांसफ़र, रजिस्ट्रेशन और दूसरे कागज़ात में मदद।'],
                    ],
                    'faqs' => [
                        ['q' => 'क्या टेस्ट ड्राइव मिल सकती है?', 'a' => 'कॉल या WhatsApp पर पूछिए। कौन-सी गाड़ियाँ चलाकर देख सकते हैं, हम बता देंगे।'],
                        ['q' => 'क्या गाड़ी के लोन में मदद करते हैं?', 'a' => 'पूछ लीजिए। आपकी चुनी हुई गाड़ी के लिए कौन-से फ़ाइनेंस विकल्प मिल सकते हैं, हम बताएँगे।'],
                        ['q' => 'क्या पुरानी गाड़ी एक्सचेंज कर सकते हैं?', 'a' => 'गाड़ी की जानकारी और फोटो WhatsApp पर भेजिए। एक्सचेंज हो सकता है या नहीं, हम बता देंगे।'],
                        ['q' => 'क्या ट्रांसफ़र के कागज़ात में मदद करेंगे?', 'a' => 'कौन-से कागज़ चाहिए, यह हम समझाते हैं और पूरे प्रोसेस में स्टेप बाय स्टेप साथ देते हैं।'],
                    ],
                    'enquiry_prompt' => 'कौन-सी गाड़ी चाहिए और बजट कितना है?',
                ],
                'mr' => [
                    'tagline' => '{city} मध्ये तुमची पुढची गाडी शोधा',
                    'about' => '{place} येथे असलेले {shop} {city} मधील लोकांना त्यांच्या गरजेनुसार आणि बजेटनुसार योग्य कार किंवा टू-व्हीलर शोधायला मदत करते. पर्याय, कागदपत्रे आणि पूर्ण प्रक्रिया आम्ही सोप्या शब्दांत समजावतो. सध्या काय उपलब्ध आहे हे पाहण्यासाठी या किंवा WhatsApp करा.',
                    'services' => [
                        ['name' => 'गाड्यांची विक्री', 'detail' => 'नवीन किंवा जुन्या गाड्या; स्टॉकमध्ये काय आहे ते विचारा.'],
                        ['name' => 'टेस्ट ड्राइव्ह', 'detail' => 'निर्णय घेण्याआधी गाडी चालवून पाहा, शक्य असेल तिथे.'],
                        ['name' => 'लोन आणि इन्शुरन्स मदत', 'detail' => 'फायनान्स आणि इन्शुरन्सच्या पर्यायांबद्दल विचारा.'],
                        ['name' => 'जुनी गाडी एक्सचेंज', 'detail' => 'जुनी गाडी एक्सचेंजमध्ये घेतो का, ते विचारा.'],
                        ['name' => 'कागदपत्रांसाठी मदत', 'detail' => 'ट्रान्सफर, रजिस्ट्रेशन आणि इतर कागदपत्रांसाठी मदत.'],
                    ],
                    'faqs' => [
                        ['q' => 'टेस्ट ड्राइव्ह मिळेल का?', 'a' => 'कॉल किंवा WhatsApp वर विचारा. कोणत्या गाड्या चालवून पाहता येतील ते आम्ही सांगू.'],
                        ['q' => 'गाडीच्या लोनसाठी मदत करता का?', 'a' => 'विचारा. तुम्ही निवडलेल्या गाडीसाठी कोणते फायनान्स पर्याय मिळू शकतात ते आम्ही सांगू.'],
                        ['q' => 'जुनी गाडी एक्सचेंज करता येईल का?', 'a' => 'गाडीची माहिती आणि फोटो WhatsApp वर पाठवा. एक्सचेंज शक्य आहे का ते आम्ही सांगू.'],
                        ['q' => 'ट्रान्सफरच्या कागदपत्रांसाठी मदत कराल का?', 'a' => 'कोणती कागदपत्रे लागतात ते आम्ही समजावतो आणि पूर्ण प्रक्रियेत टप्प्याटप्प्याने सोबत राहतो.'],
                    ],
                    'enquiry_prompt' => 'कोणती गाडी हवी आहे आणि बजेट किती आहे?',
                ],
            ],
            'tyres_batteries' => [
                'en' => [
                    'tagline' => 'Tyres, batteries and spare parts in {city}',
                    'about' => '{shop} in {place} supplies tyres, batteries and spare parts for cars and two-wheelers. Tell us your vehicle model and we will help you find the right fit. Call or WhatsApp us to check stock.',
                    'services' => [
                        ['name' => 'Tyres', 'detail' => 'Tyres for cars and two-wheelers in different sizes.'],
                        ['name' => 'Batteries', 'detail' => 'Battery check and replacement for cars and two-wheelers.'],
                        ['name' => 'Spare parts', 'detail' => 'Common spare parts; tell us your model to check.'],
                        ['name' => 'Fitting and puncture', 'detail' => 'Fitting, puncture repair and air check, if available.'],
                    ],
                    'faqs' => [
                        ['q' => 'Do you have tyres for my vehicle?', 'a' => 'Send your vehicle model or tyre size on WhatsApp and we will check stock for you.'],
                        ['q' => 'Is there a warranty on batteries?', 'a' => 'Warranty depends on the brand and model. We will explain it clearly before you buy.'],
                        ['q' => 'Can you fit the tyre or battery?', 'a' => 'Ask us when you call. We will tell you if fitting is available for your vehicle.'],
                        ['q' => 'Will you take my old battery?', 'a' => 'Ask us. We will tell you if we can take your old battery and how it works.'],
                    ],
                    'enquiry_prompt' => 'Which vehicle model and part do you need?',
                ],
                'hi' => [
                    'tagline' => '{city} में टायर, बैटरी और स्पेयर पार्ट्स',
                    'about' => '{place} में {shop} कार और टू-व्हीलर के लिए टायर, बैटरी और स्पेयर पार्ट्स देता है। अपनी गाड़ी का मॉडल बताइए, सही चीज़ ढूँढने में हम मदद करेंगे। स्टॉक जानने के लिए कॉल या WhatsApp कीजिए।',
                    'services' => [
                        ['name' => 'टायर', 'detail' => 'कार और टू-व्हीलर के लिए अलग-अलग साइज़ के टायर।'],
                        ['name' => 'बैटरी', 'detail' => 'कार और टू-व्हीलर की बैटरी की जाँच और बदलना।'],
                        ['name' => 'स्पेयर पार्ट्स', 'detail' => 'आम स्पेयर पार्ट्स; अपना मॉडल बताकर पूछिए।'],
                        ['name' => 'फ़िटिंग और पंक्चर', 'detail' => 'फ़िटिंग, पंक्चर रिपेयर और हवा, अगर उपलब्ध हो।'],
                    ],
                    'faqs' => [
                        ['q' => 'क्या मेरी गाड़ी का टायर मिलेगा?', 'a' => 'गाड़ी का मॉडल या टायर का साइज़ WhatsApp पर भेजिए, हम स्टॉक देखकर बता देंगे।'],
                        ['q' => 'क्या बैटरी पर वारंटी है?', 'a' => 'वारंटी ब्रांड और मॉडल पर निर्भर है। खरीदने से पहले हम साफ़-साफ़ समझा देंगे।'],
                        ['q' => 'क्या आप टायर या बैटरी फ़िट भी करते हैं?', 'a' => 'कॉल पर पूछ लीजिए। आपकी गाड़ी के लिए फ़िटिंग की सुविधा है या नहीं, हम बता देंगे।'],
                        ['q' => 'क्या पुरानी बैटरी ले लेंगे?', 'a' => 'पूछ लीजिए। पुरानी बैटरी ले सकते हैं या नहीं और कैसे, हम बता देंगे।'],
                    ],
                    'enquiry_prompt' => 'गाड़ी का मॉडल क्या है और कौन-सा पार्ट चाहिए?',
                ],
                'mr' => [
                    'tagline' => '{city} मध्ये टायर, बॅटरी आणि स्पेअर पार्ट्स',
                    'about' => '{place} येथे असलेले {shop} कार आणि टू-व्हीलरसाठी टायर, बॅटरी आणि स्पेअर पार्ट्स पुरवते. तुमच्या गाडीचे मॉडेल सांगा, योग्य वस्तू शोधायला आम्ही मदत करू. स्टॉक विचारण्यासाठी कॉल किंवा WhatsApp करा.',
                    'services' => [
                        ['name' => 'टायर', 'detail' => 'कार आणि टू-व्हीलरसाठी वेगवेगळ्या साइजचे टायर.'],
                        ['name' => 'बॅटरी', 'detail' => 'कार आणि टू-व्हीलरच्या बॅटरीची तपासणी आणि बदलणे.'],
                        ['name' => 'स्पेअर पार्ट्स', 'detail' => 'नेहमी लागणारे स्पेअर पार्ट्स; तुमचे मॉडेल सांगून विचारा.'],
                        ['name' => 'फिटिंग आणि पंक्चर', 'detail' => 'फिटिंग, पंक्चर दुरुस्ती आणि हवा, उपलब्ध असल्यास.'],
                    ],
                    'faqs' => [
                        ['q' => 'माझ्या गाडीचा टायर मिळेल का?', 'a' => 'गाडीचे मॉडेल किंवा टायरची साइज WhatsApp वर पाठवा, आम्ही स्टॉक पाहून सांगू.'],
                        ['q' => 'बॅटरीवर वॉरंटी आहे का?', 'a' => 'वॉरंटी ब्रँड आणि मॉडेलवर अवलंबून असते. खरेदीआधी आम्ही स्पष्टपणे समजावून सांगू.'],
                        ['q' => 'तुम्ही टायर किंवा बॅटरी बसवूनही देता का?', 'a' => 'कॉलवर विचारा. तुमच्या गाडीसाठी फिटिंगची सोय आहे का ते आम्ही सांगू.'],
                        ['q' => 'जुनी बॅटरी परत घ्याल का?', 'a' => 'विचारा. जुनी बॅटरी घेऊ शकतो का आणि कशी, ते आम्ही सांगू.'],
                    ],
                    'enquiry_prompt' => 'गाडीचे मॉडेल कोणते आणि कोणता पार्ट हवा आहे?',
                ],
            ],
            'car_wash' => [
                'en' => [
                    'tagline' => 'Car wash and detailing in {city}',
                    'about' => '{shop} in {place} cleans and cares for cars and bikes, inside and out. We explain each wash and detailing option so you can pick what your vehicle needs. Call or WhatsApp us to book a slot.',
                    'services' => [
                        ['name' => 'Exterior wash', 'detail' => 'Foam wash and drying for cars and bikes.'],
                        ['name' => 'Interior cleaning', 'detail' => 'Vacuum and cleaning of seats, mats and dashboard.'],
                        ['name' => 'Polish and detailing', 'detail' => 'Polishing and detailing to bring back the shine.'],
                        ['name' => 'Coating and protection', 'detail' => 'Ask us about coating options to protect the paint.'],
                    ],
                    'faqs' => [
                        ['q' => 'How long does a car wash take?', 'a' => 'It depends on the wash you choose. We will tell you the time when you book.'],
                        ['q' => 'Do I need to book in advance?', 'a' => 'Booking ahead helps you avoid waiting. Call or WhatsApp us to check a slot.'],
                        ['q' => 'Do you clean bikes too?', 'a' => 'Ask us. We will tell you which services are available for two-wheelers.'],
                        ['q' => 'What is the difference between washing and detailing?', 'a' => 'A wash cleans the surface. Detailing is deeper cleaning and polishing inside and out. We will explain the options.'],
                    ],
                    'enquiry_prompt' => 'Which vehicle, and what cleaning do you need?',
                ],
                'hi' => [
                    'tagline' => '{city} में कार वॉश और डिटेलिंग',
                    'about' => '{place} में {shop} कार और बाइक की अंदर-बाहर से सफ़ाई और देखभाल करता है। हर वॉश और डिटेलिंग का विकल्प हम समझाते हैं, ताकि आप अपनी गाड़ी के हिसाब से चुन सकें। स्लॉट बुक करने के लिए कॉल या WhatsApp कीजिए।',
                    'services' => [
                        ['name' => 'बाहरी वॉश', 'detail' => 'कार और बाइक के लिए फ़ोम वॉश और सुखाना।'],
                        ['name' => 'अंदर की सफ़ाई', 'detail' => 'सीट, मैट और डैशबोर्ड की वैक्यूम और सफ़ाई।'],
                        ['name' => 'पॉलिश और डिटेलिंग', 'detail' => 'चमक वापस लाने के लिए पॉलिश और डिटेलिंग।'],
                        ['name' => 'कोटिंग और प्रोटेक्शन', 'detail' => 'पेंट को बचाने वाली कोटिंग के विकल्पों के बारे में पूछिए।'],
                    ],
                    'faqs' => [
                        ['q' => 'कार वॉश में कितना समय लगता है?', 'a' => 'यह आपके चुने हुए वॉश पर निर्भर है। बुकिंग के समय हम बता देंगे।'],
                        ['q' => 'क्या पहले से बुक करना पड़ता है?', 'a' => 'पहले से बुक करने पर इंतज़ार नहीं करना पड़ता। स्लॉट के लिए कॉल या WhatsApp कीजिए।'],
                        ['q' => 'क्या बाइक भी साफ़ करते हैं?', 'a' => 'पूछ लीजिए। टू-व्हीलर के लिए कौन-सी सर्विस उपलब्ध है, हम बता देंगे।'],
                        ['q' => 'वॉश और डिटेलिंग में क्या फ़र्क है?', 'a' => 'वॉश में ऊपर की सफ़ाई होती है। डिटेलिंग में अंदर-बाहर गहरी सफ़ाई और पॉलिश होती है। हम विकल्प समझा देंगे।'],
                    ],
                    'enquiry_prompt' => 'कौन-सी गाड़ी है, और कैसी सफ़ाई चाहिए?',
                ],
                'mr' => [
                    'tagline' => '{city} मध्ये कार वॉश आणि डिटेलिंग',
                    'about' => '{place} येथे असलेले {shop} कार आणि बाईकची आतून-बाहेरून स्वच्छता करते आणि काळजी घेते. प्रत्येक वॉश आणि डिटेलिंगचा पर्याय आम्ही समजावून सांगतो, म्हणजे तुमच्या गाडीला जे हवे ते तुम्ही निवडू शकता. स्लॉट बुक करण्यासाठी कॉल किंवा WhatsApp करा.',
                    'services' => [
                        ['name' => 'बाहेरून वॉश', 'detail' => 'कार आणि बाईकसाठी फोम वॉश आणि सुकवणे.'],
                        ['name' => 'आतील स्वच्छता', 'detail' => 'सीट, मॅट आणि डॅशबोर्डचे व्हॅक्यूम आणि स्वच्छता.'],
                        ['name' => 'पॉलिश आणि डिटेलिंग', 'detail' => 'चमक परत आणण्यासाठी पॉलिश आणि डिटेलिंग.'],
                        ['name' => 'कोटिंग आणि प्रोटेक्शन', 'detail' => 'रंगाच्या संरक्षणासाठी कोटिंगच्या पर्यायांबद्दल विचारा.'],
                    ],
                    'faqs' => [
                        ['q' => 'कार वॉशला किती वेळ लागतो?', 'a' => 'हे तुम्ही निवडलेल्या वॉशवर अवलंबून आहे. बुकिंग करताना आम्ही सांगू.'],
                        ['q' => 'आधी बुकिंग करावे लागते का?', 'a' => 'आधी बुकिंग केल्यास थांबावे लागत नाही. स्लॉटसाठी कॉल किंवा WhatsApp करा.'],
                        ['q' => 'तुम्ही बाईकही धुता का?', 'a' => 'विचारा. टू-व्हीलरसाठी कोणत्या सर्व्हिस उपलब्ध आहेत ते आम्ही सांगू.'],
                        ['q' => 'वॉश आणि डिटेलिंगमध्ये फरक काय?', 'a' => 'वॉशमध्ये वरवरची स्वच्छता होते. डिटेलिंगमध्ये आत-बाहेर खोलवर स्वच्छता आणि पॉलिश होते. आम्ही पर्याय समजावू.'],
                    ],
                    'enquiry_prompt' => 'कोणती गाडी, आणि कशी स्वच्छता हवी आहे?',
                ],
            ],
        ],
    ],
];
