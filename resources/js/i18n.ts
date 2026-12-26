import { usePage } from '@inertiajs/react';
// Multilingual UI: standard English is the default. Hindi, Marathi, Tamil, Telugu, Kannada switchable + persisted per user.
export const LANGUAGES = [
 {code:'en',label:'English'},{code:'hi',label:'हिंदी'},{code:'mr',label:'मराठी'},{code:'ta',label:'தமிழ்'},{code:'te',label:'తెలుగు'},{code:'kn',label:'ಕನ್ನಡ'},
] as const;
type Lang = typeof LANGUAGES[number]['code'];
const dict: Record<string, Record<Lang,string>> = {
 home: {en:"Home",hi:"होम",mr:"होम",ta:"முகப்பு",te:"హోమ్",kn:"ಮುಖಪುಟ"},
 createAd: {en:"Create New Ad",hi:"नया विज्ञापन बनाएं",mr:"नवीन जाहिरात तयार करा",ta:"புதிய விளம்பரம் உருவாக்கு",te:"కొత్త ప్రకటన సృష్టించండి",kn:"ಹೊಸ ಜಾಹೀರಾತು ರಚಿಸಿ"},
 myAds: {en:"My Ads",hi:"मेरे विज्ञापन",mr:"माझ्या जाहिराती",ta:"என் விளம்பரங்கள்",te:"నా ప్రకటనలు",kn:"ನನ್ನ ಜಾಹೀರಾತುಗಳು"},
 enquiries: {en:"Customer Enquiries",hi:"ग्राहक पूछताछ",mr:"ग्राहक चौकशी",ta:"வாடிக்கையாளர் விசாரணைகள்",te:"కస్టమర్ విచారణలు",kn:"ಗ್ರಾಹಕ ವಿಚಾರಣೆಗಳು"},
 suggestions: {en:"Smart Suggestions",hi:"स्मार्ट सुझाव",mr:"स्मार्ट सूचना",ta:"ஸ்மார்ட் பரிந்துரைகள்",te:"స్మార్ట్ సూచనలు",kn:"ಸ್ಮಾರ್ಟ್ ಸಲಹೆಗಳು"},
 connectFb: {en:"Connect Facebook",hi:"Facebook जोड़ें",mr:"Facebook जोडा",ta:"Facebook இணைக்கவும்",te:"Facebook కనెక్ట్ చేయండి",kn:"Facebook ಸಂಪರ್ಕಿಸಿ"},
 whatsappSettings: {en:"WhatsApp Settings",hi:"WhatsApp सेटिंग",mr:"WhatsApp सेटिंग्ज",ta:"WhatsApp அமைப்புகள்",te:"WhatsApp సెట్టింగ్‌లు",kn:"WhatsApp ಸೆಟ್ಟಿಂಗ್‌ಗಳು"},
 planWallet: {en:"Plan & Wallet",hi:"प्लान और वॉलेट",mr:"प्लॅन आणि वॉलेट",ta:"திட்டம் & வாலட்",te:"ప్లాన్ & వాలెట్",kn:"ಪ್ಲಾನ್ & ವ್ಯಾಲೆಟ್"},
 myBusiness: {en:"My Business",hi:"मेरा व्यवसाय",mr:"माझा व्यवसाय",ta:"என் வணிகம்",te:"నా వ్యాపారం",kn:"ನನ್ನ ವ್ಯವಹಾರ"},
 logout: {en:"Logout",hi:"लॉगआउट",mr:"लॉगआउट",ta:"வெளியேறு",te:"లాగ్ అవుట్",kn:"ಲಾಗ್ ಔಟ್"},
 tagline: {en:"Ads → WhatsApp customers",hi:"विज्ञापन → WhatsApp ग्राहक",mr:"जाहिरात → WhatsApp ग्राहक",ta:"விளம்பரம் → WhatsApp வாடிக்கையாளர்கள்",te:"ప్రకటన → WhatsApp కస్టమర్లు",kn:"ಜಾಹೀರಾತು → WhatsApp ಗ್ರಾಹಕರು"},
 dashboardTitle: {en:"Hello! 👋",hi:"नमस्ते! 👋",mr:"नमस्कार! 👋",ta:"வணக்கம்! 👋",te:"నమస్కారం! 👋",kn:"ನಮಸ್ಕಾರ! 👋"},
 dashboardSub: {en:"Here is how your ads are doing, in simple words.",hi:"आपके विज्ञापन कैसे चल रहे हैं — आसान भाषा में।",mr:"तुमच्या जाहिराती कशा चालल्या आहेत — सोप्या भाषेत.",ta:"உங்கள் விளம்பரங்கள் எப்படி செல்கின்றன — எளிய வார்த்தைகளில்.",te:"మీ ప్రకటనలు ఎలా ఉన్నాయి — సులభమైన మాటల్లో.",kn:"ನಿಮ್ಮ ಜಾಹೀರಾತುಗಳು ಹೇಗಿವೆ — ಸರಳ ಮಾತುಗಳಲ್ಲಿ."},
 totalSpend: {en:"💰 Total money spent on ads",hi:"💰 विज्ञापन पर कुल खर्च",mr:"💰 जाहिरातींवर एकूण खर्च",ta:"💰 விளம்பரங்களில் மொத்த செலவு",te:"💰 ప్రకటనలపై మొత్తం ఖర్చు",kn:"💰 ಜಾಹೀರಾತುಗಳ ಮೇಲೆ ಒಟ್ಟು ಖರ್ಚು"},
 totalEnquiries: {en:"💬 Customer enquiries",hi:"💬 ग्राहक पूछताछ",mr:"💬 ग्राहक चौकशी",ta:"💬 வாடிக்கையாளர் விசாரணைகள்",te:"💬 కస్టమర్ విచారణలు",kn:"💬 ಗ್ರಾಹಕ ವಿಚಾರಣೆಗಳು"},
 costPerCustomer: {en:"🎯 Cost per customer",hi:"🎯 प्रति ग्राहक खर्च",mr:"🎯 प्रति ग्राहक खर्च",ta:"🎯 ஒரு வாடிக்கையாளருக்கான செலவு",te:"🎯 కస్టమర్‌కు ఖర్చు",kn:"🎯 ಪ್ರತಿ ಗ್ರಾಹಕರ ವೆಚ್ಚ"},
 walletBalance: {en:"👛 Wallet balance",hi:"👛 वॉलेट बैलेंस",mr:"👛 वॉलेट शिल्लक",ta:"👛 வாலட் இருப்பு",te:"👛 వాలెట్ బ్యాలెన్స్",kn:"👛 ವ್ಯಾಲೆಟ್ ಬ್ಯಾಲೆನ್ಸ್"},
 enquiries7: {en:"Enquiries in the last 7 days",hi:"पिछले 7 दिनों की पूछताछ",mr:"मागील 7 दिवसांची चौकशी",ta:"கடந்த 7 நாட்களில் விசாரணைகள்",te:"గత 7 రోజుల్లో విచారణలు",kn:"ಕಳೆದ 7 ದಿನಗಳಲ್ಲಿ ವಿಚಾರಣೆಗಳು"},
 seeAll: {en:"See all enquiries →",hi:"सभी पूछताछ देखें →",mr:"सर्व चौकशी पहा →",ta:"அனைத்து விசாரணைகளையும் பார்க்கவும் →",te:"అన్ని విచారణలు చూడండి →",kn:"ಎಲ್ಲಾ ವಿಚಾರಣೆಗಳನ್ನು ನೋಡಿ →"},
 bestAd: {en:"🏆 Your best ad",hi:"🏆 आपका सबसे अच्छा विज्ञापन",mr:"🏆 तुमची सर्वोत्तम जाहिरात",ta:"🏆 உங்கள் சிறந்த விளம்பரம்",te:"🏆 మీ ఉత్తమ ప్రకటన",kn:"🏆 ನಿಮ್ಮ ಅತ್ಯುತ್ತಮ ಜಾಹೀರಾತು"},
 smartSuggestions: {en:"🤖 Smart suggestions",hi:"🤖 स्मार्ट सुझाव",mr:"🤖 स्मार्ट सूचना",ta:"🤖 ஸ்மார்ட் பரிந்துரைகள்",te:"🤖 స్మార్ట్ సూచనలు",kn:"🤖 ಸ್ಮಾರ್ಟ್ ಸಲಹೆಗಳು"},
 latestEnquiries: {en:"Latest customer enquiries",hi:"ताज़ा ग्राहक पूछताछ",mr:"नवीनतम ग्राहक चौकशी",ta:"சமீபத்திய வாடிக்கையாளர் விசாரணைகள்",te:"తాజా కస్టమర్ విచారణలు",kn:"ಇತ್ತೀಚಿನ ಗ್ರಾಹಕ ವಿಚಾರಣೆಗಳು"},
 customer: {en:"Customer",hi:"ग्राहक",mr:"ग्राहक",ta:"வாடிக்கையாளர்",te:"కస్టమర్",kn:"ಗ್ರಾಹಕ"},
 fromAd: {en:"From ad",hi:"विज्ञापन से",mr:"जाहिरातीतून",ta:"விளம்பரத்திலிருந்து",te:"ప్రకటన నుండి",kn:"ಜಾಹೀರಾತಿನಿಂದ"},
 when: {en:"When",hi:"कब",mr:"केव्हा",ta:"எப்போது",te:"ఎప్పుడు",kn:"ಯಾವಾಗ"},
 status: {en:"Status",hi:"स्थिति",mr:"स्थिती",ta:"நிலை",te:"స్థితి",kn:"ಸ್ಥಿತಿ"},
 chat: {en:"Chat",hi:"चैट",mr:"चॅट",ta:"அரட்டை",te:"చాట్",kn:"ಚಾಟ್"},
 wizardTitle: {en:"Create New Ad 📣",hi:"नया विज्ञापन बनाएं 📣",mr:"नवीन जाहिरात तयार करा 📣",ta:"புதிய விளம்பரம் உருவாக்கு 📣",te:"కొత్త ప్రకటన సృష్టించండి 📣",kn:"ಹೊಸ ಜಾಹೀರಾತು ರಚಿಸಿ 📣"},
 wizardSub: {en:"Your ad will be ready in 2 minutes. Every step is simple.",hi:"2 मिनट में विज्ञापन तैयार। हर कदम आसान है।",mr:"2 मिनिटांत जाहिरात तयार. प्रत्येक पायरी सोपी आहे.",ta:"2 நிமிடங்களில் விளம்பரம் தயார். ஒவ்வொரு படியும் எளிது.",te:"2 నిమిషాల్లో ప్రకటన సిద్ధం. ప్రతి దశ సులభం.",kn:"2 ನಿಮಿಷಗಳಲ್ಲಿ ಜಾಹೀರಾತು ಸಿದ್ಧ. ಪ್ರತಿ ಹಂತ ಸುಲಭ."},
 stepPhoto: {en:"Photo & Offer",hi:"फोटो और ऑफर",mr:"फोटो आणि ऑफर",ta:"புகைப்படம் & சலுகை",te:"ఫోటో & ఆఫర్",kn:"ಫೋಟೋ & ಕೊಡುಗೆ"},
 stepArea: {en:"Your Area",hi:"आपका क्षेत्र",mr:"तुमचा परिसर",ta:"உங்கள் பகுதி",te:"మీ ప్రాంతం",kn:"ನಿಮ್ಮ ಪ್ರದೇಶ"},
 stepBudget: {en:"Budget",hi:"बजट",mr:"बजेट",ta:"பட்ஜெட்",te:"బడ్జెట్",kn:"ಬಜೆಟ್"},
 stepWhatsapp: {en:"WhatsApp & Questions",hi:"WhatsApp और सवाल",mr:"WhatsApp आणि प्रश्न",ta:"WhatsApp & கேள்விகள்",te:"WhatsApp & ప్రశ్నలు",kn:"WhatsApp & ಪ್ರಶ್ನೆಗಳು"},
 stepCheck: {en:"Check & Start",hi:"जाँचें और शुरू करें",mr:"तपासा आणि सुरू करा",ta:"சரிபார்த்து தொடங்கு",te:"తనిఖీ చేసి ప్రారంభించండి",kn:"ಪರಿಶೀಲಿಸಿ ಪ್ರಾರಂಭಿಸಿ"},
 next: {en:"Next →",hi:"आगे →",mr:"पुढे →",ta:"அடுத்து →",te:"తదుపరి →",kn:"ಮುಂದೆ →"},
 back: {en:"← Back",hi:"← पीछे",mr:"← मागे",ta:"← பின்",te:"← వెనుకకు",kn:"← ಹಿಂದೆ"},
 startAd: {en:"🚀 Start Ad",hi:"🚀 विज्ञापन शुरू करो",mr:"🚀 जाहिरात सुरू करा",ta:"🚀 விளம்பரத்தைத் தொடங்கு",te:"🚀 ప్రకటన ప్రారంభించండి",kn:"🚀 ಜಾಹೀರಾತು ಪ್ರಾರಂಭಿಸಿ"},
 leadsTitle: {en:"Customer Enquiries 💬",hi:"ग्राहक पूछताछ 💬",mr:"ग्राहक चौकशी 💬",ta:"வாடிக்கையாளர் விசாரணைகள் 💬",te:"కస్టమర్ విచారణలు 💬",kn:"ಗ್ರಾಹಕ ವಿಚಾರಣೆಗಳು 💬"},
 leadsSub: {en:"Every enquiry is saved here. Reply quickly on WhatsApp to win more customers.",hi:"हर पूछताछ यहाँ सेव है। WhatsApp पर तुरंत जवाब दो — जल्दी जवाब = ज़्यादा ग्राहक।",mr:"प्रत्येक चौकशी येथे जतन आहे. WhatsApp वर लवकर उत्तर द्या.",ta:"ஒவ்வொரு விசாரணையும் இங்கே சேமிக்கப்படும். WhatsApp இல் விரைவாக பதிலளிக்கவும்.",te:"ప్రతి విచారణ ఇక్కడ సేవ్ అవుతుంది. WhatsApp లో త్వరగా సమాధానం ఇవ్వండి.",kn:"ಪ್ರತಿ ವಿಚಾರಣೆ ಇಲ್ಲಿ ಉಳಿಸಲಾಗಿದೆ. WhatsApp ನಲ್ಲಿ ಬೇಗ ಉತ್ತರಿಸಿ."},
 all: {en:"All",hi:"सभी",mr:"सर्व",ta:"அனைத்தும்",te:"అన్నీ",kn:"ಎಲ್ಲಾ"},
 new: {en:"🆕 New",hi:"🆕 नई",mr:"🆕 नवीन",ta:"🆕 புதியது",te:"🆕 కొత్తది",kn:"🆕 ಹೊಸದು"},
 contacted: {en:"📞 Contacted",hi:"📞 बात हो गई",mr:"📞 संपर्क झाला",ta:"📞 தொடர்பு கொண்டது",te:"📞 సంప్రదించారు",kn:"📞 ಸಂಪರ್ಕಿಸಲಾಗಿದೆ"},
 converted: {en:"🎉 Became a customer",hi:"🎉 ग्राहक बन गया",mr:"🎉 ग्राहक झाला",ta:"🎉 வாடிக்கையாளர் ஆனார்",te:"🎉 కస్టమర్ అయ్యారు",kn:"🎉 ಗ್ರಾಹಕರಾದರು"},
 lost: {en:"Lost",hi:"नहीं चाहिए",mr:"हरवले",ta:"இழந்தது",te:"కోల్పోయారు",kn:"ಕಳೆದುಹೋಯಿತು"},
 search: {en:"Search",hi:"खोजें",mr:"शोधा",ta:"தேடு",te:"వెతకండి",kn:"ಹುಡುಕಿ"},
 assign: {en:"Assign staff",hi:"स्टाफ को दें",mr:"कर्मचाऱ्याला द्या",ta:"பணியாளரை நியமிக்கவும்",te:"సిబ్బందిని కేటాయించండి",kn:"ಸಿಬ್ಬಂದಿ ನಿಯೋಜಿಸಿ"},
 unassigned: {en:"Not assigned",hi:"किसी को नहीं दिया",mr:"नियुक्त नाही",ta:"நியமிக்கப்படவில்லை",te:"కేటాయించలేదు",kn:"ನಿಯೋಜಿಸಲಾಗಿಲ್ಲ"},
 templates: {en:"Ad Templates",hi:"विज्ञापन टेम्पलेट",mr:"जाहिरात टेम्पलेट्स",ta:"விளம்பர வார்ப்புருக்கள்",te:"ప్రకటన టెంప్లేట్‌లు",kn:"ಜಾಹೀರಾತು ಟೆಂಪ್ಲೇಟ್‌ಗಳು"},
 abTests: {en:"A/B Tests",hi:"A/B टेस्ट",mr:"A/B चाचण्या",ta:"A/B சோதனைகள்",te:"A/B పరీక్షలు",kn:"A/B ಪರೀಕ್ಷೆಗಳು"},
 reseller: {en:"Reseller",hi:"रिसेलर",mr:"रिसेलर",ta:"மறுவிற்பனையாளர்",te:"రీసెల్లర్",kn:"ಮರುಮಾರಾಟಗಾರ"},
 appearance: {en:"Appearance",hi:"दिखावट",mr:"देखावा",ta:"தோற்றம்",te:"రూపం",kn:"ಗೋಚರತೆ"},
 reports: {en:"Reports",hi:"रिपोर्ट",mr:"अहवाल",ta:"அறிக்கைகள்",te:"నివేదికలు",kn:"ವರದಿಗಳು"},
 language: {en:"Language",hi:"भाषा",mr:"भाषा",ta:"மொழி",te:"భాష",kn:"ಭಾಷೆ"},
};

export function useT() {
 const { locale } = usePage<any>().props;
 const lang: Lang = LANGUAGES.some(l=>l.code===locale) ? locale : 'en';
 return (key: string) => dict[key]?.[lang] ?? dict[key]?.en ?? key;
}
export const isHindi = (locale:any)=>locale==='hi';
