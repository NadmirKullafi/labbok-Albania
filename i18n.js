/* ─────────────────────────────────────────────────────────────
   LABBOK — Albanian / English language layer
   Default: Albanian (sq). Visitors can switch in the header.
   Works by translating text nodes against the dictionary below,
   and auto-translating dynamically-rendered content via a
   MutationObserver, so the app's JS needs almost no changes.
   ───────────────────────────────────────────────────────────── */
(function(){
  // English text  ->  Albanian text
  const SQ = {
    // Nav / header
    "Shop":"Dyqani","New In":"Të Reja","Bestsellers":"Më të Shiturat","About":"Rreth Nesh","Contact":"Kontakt",
    // Promo bar
    "Award-winning organic skincare":"Kozmetikë organike e vlerësuar me çmime",
    "· Vegan & cruelty-free · Free shipping over 4.000 L · Free gift over 10.000 L ·":"· Vegane & pa testime në kafshë · Transport falas mbi 4.000 L · Dhuratë falas mbi 10.000 L ·",
    // Hero overlay / badges
    "Our story":"Historia jonë","Scroll":"Lëviz poshtë","100% organic":"100% organike","Vegan":"Vegane","Cruelty-free":"Pa testime në kafshë",
    "Handmade in Athens":"Punuar me dorë në Athinë","Free shipping over 4.000 L":"Transport falas mbi 4.000 L",
    // Hero slides (full strings, translated before injection)
    "Award-winning · Vegan · Organic":"E vlerësuar me çmime · Vegane · Organike",
    "Where nature meets <em>performance</em>":"Aty ku natyra takon <em>performancën</em>",
    "Premium organic, vegan and cruelty-free skincare — handmade in Athens.":"Kujdes premium organik, vegan dhe pa testime — punuar me dorë në Athinë.",
    "Bestseller":"Më e shitura",
    "Plump, hydrate, <em>glow</em>":"Mbush, hidrato, <em>shkëlqe</em>",
    "Our Hyaluronic Acid Serum delivers deep, lasting hydration.":"Serumi ynë me Acid Hialuronik ofron hidratim të thellë e të qëndrueshëm.",
    "Shop the serum":"Bli serumin",
    "Offer · −25%":"Ofertë · −25%",
    "Brighten &amp; <em>even tone</em>":"Ndriço \u0026 <em>njëtrajtëso tonin</em>",
    "The Skin Lightening Combo — cream + serum, now 25% off.":"Kombinimi Zbardhues — krem + serum, tani 25% zbritje.",
    "See the offer":"Shih ofertën",
    "Anti-aging":"Kundër plakjes",
    "Age beautifully, <em>naturally</em>":"Plaku bukur, <em>natyrshëm</em>",
    "Advanced anti-aging day cream with plant peptides.":"Krem dite i avancuar kundër plakjes me peptide bimore.",
    "Shop anti-aging":"Bli kundër plakjes",
    // Film section
    "The LABBOK film":"Filmi i LABBOK","Crafted by hand":"Punuar me dorë",
    "Every formula is blended in small batches from certified organic botanicals — clean, effective, and kind to your skin and the planet.":"Çdo formulë përzihet në sasi të vogla nga bimë organike të certifikuara — të pastra, efektive dhe të buta për lëkurën tuaj dhe planetin.",
    "Certified organic ingredients":"Përbërës organikë të certifikuar",
    "100% vegan, never tested on animals":"100% vegane, kurrë të testuara në kafshë",
    "Handmade in small batches":"Punuar me dorë në sasi të vogla",
    "Shop the collection":"Bli koleksionin",
    // Categories
    "Browse":"Shfleto","Shop by category":"Bli sipas kategorisë","Find what your routine needs.":"Gjej atë që i duhet rutinës suaj.",
    "Face Care":"Kujdesi i Fytyrës","Body Care":"Kujdesi i Trupit","Hydrosols":"Hidrosole","Essential Oils":"Vajra Esencialë",
    "Oil Blends":"Përzierje Vajrash","Carrier Oils":"Vajra Bazë","Gift Boxes":"Paketa Dhuratash",
    // Offers
    "Meet the offers":"Zbulo ofertat","Bundles & combos":"Paketa & kombinime",
    "Save more when you pair products that work beautifully together.":"Kurseni më shumë kur kombinoni produkte që funksionojnë bukur së bashku.",
    "Spend":"Shpenzo","and pick":"dhe zgjidh","1 free product":"1 produkt falas","· Spend":"· Shpenzo",
    "2 free products":"2 produkte falas","— choose your gift in the bag.":"— zgjidhni dhuratën tuaj në shportë.",
    "Skin Lightening Combo":"Kombinimi Zbardhues","Eye Care Combo":"Kombinimi për Sytë","Hydra Booster Combo":"Kombinimi Hidratues",
    // Loved / New
    "Customer favourites":"Të preferuarat e klientëve","Most loved":"Më të pëlqyerat",
    "The products our community keeps coming back to.":"Produktet te të cilat komuniteti ynë kthehet vazhdimisht.",
    "Just arrived":"Sapo mbërritën","New in":"Të reja","The latest additions to the collection.":"Shtesat më të fundit në koleksion.",
    // Shop
    "The collection":"Koleksioni","Everything we make":"Gjithçka që krijojmë",
    "Organic skincare, oils and gift sets — all made with care.":"Kujdes organik për lëkurën, vajra dhe paketa dhuratash — të gjitha të bëra me kujdes.",
    "Show all products":"Shfaq të gjitha produktet","saved item(s).":"artikuj të ruajtur.",
    "No products match your selection.":"Asnjë produkt nuk përputhet me zgjedhjen tuaj.",
    "Add to bag":"Shto në shportë","Quick view":"Shikim i shpejtë","New":"E re","Sale":"Zbritje","★ Loved":"★ E pëlqyer",
    // Concerns / filters
    "Shop by concern":"Bli sipas shqetësimit","All":"Të gjitha","Hydration":"Hidratim","Soothing":"Qetësues","Oily Skin":"Lëkurë e yndyrshme",
    // Our Story
    "Our Story":"Historia Jonë","This is LABBOK":"Ky është LABBOK",
    "\"LABBOK is here to highlight premium organic cosmetics and place them on the shelf, in the prominent position they deserve.\"":"\"LABBOK është këtu për të vënë në pah kozmetikën premium organike dhe për ta vendosur në raft, në pozicionin e shquar që meriton.\"",
    "A family business — two generations of pharmacists and chemists who combine deep research experience with an appetite for innovation — creating high-quality products for the modern, demanding consumer.":"Një biznes familjar — dy breza farmacistësh dhe kimistësh që ndërthurin përvojë të thellë kërkimore me dëshirën për risi — duke krijuar produkte cilësore për konsumatorin modern dhe kërkues.",
    "Our ecological sensibility, our belief in the power of nature and our inexhaustible drive for innovation ensure the quality, reliability and proven effectiveness of every product we make.":"Ndjeshmëria jonë ekologjike, besimi në fuqinë e natyrës dhe nxitja e pashtershme për risi sigurojnë cilësinë, besueshmërinë dhe efektivitetin e provuar të çdo produkti që krijojmë.",
    "100% Vegan":"100% Vegane","COSMOS-certified organics":"Organikë të certifikuar COSMOS","Cruelty-Free":"Pa testime në kafshë",
    "Leaping Bunny certified":"Të certifikuar nga Leaping Bunny","Zero Waste":"Zero Mbetje","Fully recyclable packaging":"Paketim plotësisht i riciklueshëm",
    "Our Philosophy":"Filozofia Jonë","Beauty means so much more than what meets the eye":"Bukuria do të thotë shumë më tepër sesa ajo që sheh syri",
    "At every step we apply our philosophy — from raw materials, to development, to the final product — down to the smallest detail.":"Në çdo hap zbatojmë filozofinë tonë — nga lëndët e para, te zhvillimi, te produkti përfundimtar — deri te detaji më i vogël.",
    "We use patented™ ingredients such as organic filters against air pollution, prebiotics for intensive skin care, organic brightening agents (Belides and Gigawhite) and natural UV filters — delivering impressive results supported by clinical studies.":"Përdorim përbërës të patentuar™ si filtra organikë kundër ndotjes së ajrit, prebiotikë për kujdes intensiv të lëkurës, agjentë organikë ndriçues (Belides dhe Gigawhite) dhe filtra natyralë UV — duke ofruar rezultate mbresëlënëse të mbështetura nga studime klinike.",
    "Our oils are AAA-grade, cold-pressed and free of chemical processing, so they retain their full properties. Sea buckthorn, wild rose, pomegranate and evening primrose are each carefully selected for their rich, beneficial actions. Vitamins, peptides and amino acids renew skin cells, activate the skin's natural production of collagen and elastin, and help build healthy, resilient skin.":"Vajrat tanë janë cilësie AAA, të shtrydhur në të ftohtë dhe pa përpunim kimik, prandaj ruajnë vetitë e tyre të plota. Frutëza e detit, trëndafili i egër, shega dhe luleja e mbrëmjes janë zgjedhur me kujdes për veprimet e tyre të pasura e të dobishme. Vitaminat, peptidet dhe aminoacidet rinovojnë qelizat e lëkurës, aktivizojnë prodhimin natyral të kolagjenit dhe elastinës, dhe ndihmojnë në ndërtimin e një lëkure të shëndetshme e elastike.",
    "We follow green practices and manufacture to international GMP (Good Manufacturing Practice) standards in our own licensed facilities — giving us full control from the raw materials we select, through R&D, to the final product. Our goal is simple: to redefine beauty and help you feel comfortable in your own skin again.":"Ndjekim praktika të gjelbra dhe prodhojmë sipas standardeve ndërkombëtare GMP (Praktika e Mirë e Prodhimit) në mjediset tona të licencuara — duke na dhënë kontroll të plotë nga lëndët e para që zgjedhim, te kërkimi e zhvillimi, deri te produkti përfundimtar. Qëllimi ynë është i thjeshtë: të rikuptojmë bukurinë dhe t'ju ndihmojmë të ndiheni sërish rehat në lëkurën tuaj.",
    // Newsletter
    "Join the LABBOK family":"Bashkohu me familjen LABBOK",
    "Subscribe for skincare tips and new arrivals — and get 10% off your first order.":"Abonohu për këshilla kujdesi dhe produkte të reja — dhe përfito 10% zbritje në porosinë e parë.",
    "Subscribe":"Abonohu",
    // Contact
    "Get in touch":"Na kontaktoni","Questions about a product or your order? We'd love to hear from you.":"Pyetje për një produkt apo porosinë tuaj? Do të na pëlqente t'ju dëgjonim.",
    "Name":"Emri","Email":"Email","Message":"Mesazhi","Send message":"Dërgo mesazhin","Your email address":"Adresa juaj e email-it",
    "Search products…":"Kërko produkte…",
    "Company":"Kompania","Address":"Adresa","Customer service":"Shërbimi i klientit",
    // Instagram
    "Follow Our Journey":"Ndiqni Udhëtimin Tonë",
    "Organic beauty rituals, behind-the-scenes moments & the people behind LABBOK.":"Ritualet organike të bukurisë, momente prapa skenës & njerëzit pas LABBOK.",
    "Natural Glow":"Shkëlqim Natyral","Pure Botanicals":"Bimë të Pastra","Daily Ritual":"Rituali Ditor","Organic Care":"Kujdes Organik",
    "The LABBOK Story":"Historia e LABBOK","New Pack":"Paketim i Ri","Vitamin C Glow":"Shkëlqim me Vitaminë C","Handcrafted":"Punuar me dorë",
    "Follow @labbok_alb on Instagram":"Ndiqni @labbok_alb në Instagram",
    // Footer
    "Organic, vegan & cruelty-free cosmetics — handmade in small batches.":"Kozmetikë organike, vegane & pa testime në kafshë — punuar me dorë në sasi të vogla.",
    "Categories":"Kategoritë","All products":"Të gjitha produktet","About us":"Rreth nesh","Legal":"Ligjore",
    "Privacy Policy":"Politika e Privatësisë","Terms & Conditions":"Kushtet & Afatet","Returns & Cancellation":"Kthimet & Anulimi",
    "Shipping & Delivery":"Transporti & Dorëzimi","Distance Sales Contract":"Kontrata e Shitjes në Distancë","Company & Contact":"Kompania & Kontakti",
    "Secure payments — 3-D Secure":"Pagesa të sigurta — 3-D Secure","All rights reserved.":"Të gjitha të drejtat e rezervuara.",
    "Lake Aesthetic Clinic · Tiranë, Albania. All rights reserved.":"Lake Aesthetic Clinic · Tiranë, Shqipëri. Të gjitha të drejtat e rezervuara.",
    // Cart
    "Your bag":"Shporta juaj","Total":"Totali","Checkout":"Përfundo blerjen","🔒 Secure checkout · 30-day returns":"🔒 Blerje e sigurt · Kthime brenda 30 ditësh",
    "Remove":"Hiqe",
    // Product modal
    "🌿 Organic":"🌿 Organike","🐰 Cruelty-free":"🐰 Pa testime","🔒 Secure checkout":"🔒 Blerje e sigurt","🚚 Free over 4.000 L":"🚚 Falas mbi 4.000 L",
    "Ingredients":"Përbërësit","Reviews":"Vlerësime",
    // Auth
    "Welcome back":"Mirë se erdhe sërish","Sign in to your LABBOK account":"Hyni në llogarinë tuaj LABBOK","Sign in":"Hyr",
    "Forgot password?":"Harruat fjalëkalimin?","Create account":"Krijo llogari","Create your account":"Krijoni llogarinë tuaj",
    "Join LABBOK — save favourites & track orders":"Bashkohu me LABBOK — ruaj të preferuarat & ndiq porositë",
    "Already have an account? Sign in":"Keni një llogari? Hyni","Reset password":"Rivendos fjalëkalimin",
    "We'll email you a secure reset link":"Do t'ju dërgojmë një lidhje të sigurt për rivendosje","Send reset link":"Dërgo lidhjen",
    "Back to sign in":"Kthehu te hyrja","Set a new password":"Vendos një fjalëkalim të ri","Choose a new password for your account":"Zgjidhni një fjalëkalim të ri për llogarinë tuaj",
    "Update password":"Përditëso fjalëkalimin","My account":"Llogaria ime","♡ Wishlist":"♡ Lista e dëshirave",
    "📦 Recent orders":"📦 Porositë e fundit","No orders yet.":"Ende pa porosi.","Sign out":"Dil",
    // Checkout
    "Delivery details":"Detajet e dorëzimit","First name *":"Emri *","Last name *":"Mbiemri *","Phone *":"Telefoni *","Address *":"Adresa *",
    "City / Town *":"Qyteti *","Region":"Rajoni","Select region (optional)":"Zgjidhni rajonin (opsionale)","Postcode":"Kodi postar",
    "Order notes (optional)":"Shënime për porosinë (opsionale)","Street and number":"Rruga dhe numri",
    "Delivery instructions, landmark, etc.":"Udhëzime dorëzimi, pikë referimi, etj.",
    "Your order":"Porosia juaj","Payment":"Pagesa","Cash on Delivery":"Pagesë në dorëzim","Pay the courier in cash on arrival.":"Paguani korrierin në para në mbërritje.",
    "Bank transfer":"Transfertë bankare","Transfer to our account; we ship once received.":"Transferoni në llogarinë tonë; dërgojmë pasi ta marrim.",
    "Card — Visa / Mastercard":"Kartë — Visa / Mastercard","Secure 3-D Secure payment via BKT.":"Pagesë e sigurt 3-D Secure përmes BKT.",
    "Place order":"Bëj porosinë","🔒 Your details stay private. By ordering you agree to our terms.":"🔒 Të dhënat tuaja mbeten private. Duke porositur pranoni kushtet tona.",
    "Thank you!":"Faleminderit!","Your order has been received.":"Porosia juaj u pranua.","Continue shopping":"Vazhdo blerjen",
    "Subtotal":"Nëntotali","Shipping":"Transporti","Free":"Falas",
    // Pop-ups
    "Get 10% off your first order":"Përfito 10% zbritje në porosinë e parë",
    "Join the family for skincare rituals, new arrivals and members-only offers.":"Bashkohu me familjen për ritualet e kujdesit, produkte të reja dhe oferta vetëm për anëtarët.",
    "Send my code":"Dërgo kodin tim","No thanks, maybe later":"Jo faleminderit, ndoshta më vonë",
    "We use cookies to run the shop, remember your bag and improve your experience. See our":"Ne përdorim cookies për të mbajtur dyqanin, për të kujtuar shportën tuaj dhe për të përmirësuar përvojën. Shihni",
    "Decline":"Refuzo","Accept":"Prano",
    // Toast / dynamic (no-number)
    "Your bag is empty.":"Shporta juaj është bosh.","Welcome! Check your inbox for your 10% code.":"Mirë se erdhe! Kontrollo email-in për kodin 10%.",
    "Thanks! We'll be in touch soon.":"Faleminderit! Do të kontaktojmë së shpejti.",
    "Please fill in name, phone, address and city.":"Ju lutemi plotësoni emrin, telefonin, adresën dhe qytetin.",
    "Placing order…":"Po bëhet porosia…",
    // ── Video banner ──
    "Pure organic formulas":"Formula të pastra organike",
    "100% visible results":"100% rezultate të dukshme",
    "Clean, high-performance skincare — botanical actives you can see and feel.":"Kujdes i pastër me performancë të lartë — përbërës bimorë që i sheh dhe i ndien.",
    "Shop now":"Bli tani",
    // ── Legal pages ──
    "Terms & Conditions":"Kushtet & Afatet",
    "Privacy Policy":"Politika e Privatësisë",
    "Returns & Cancellation":"Kthimet & Anulimi",
    "Shipping & Delivery":"Transporti & Dorëzimi",
    "Distance Sales Contract":"Kontrata e Shitjes në Distancë",
    "Last updated: [date]":"Përditësuar së fundi: [data]",
    "← Back to shop":"← Kthehu te dyqani",
    "Lake Aesthetic Clinic · Tiranë, Albania":"Lake Aesthetic Clinic · Tiranë, Shqipëri",
    "⚠️ Template for review. Replace [bracketed] details with your real information and have a lawyer confirm compliance with Albanian law before publishing.":"⚠️ Model për shqyrtim. Zëvendësoni detajet [në kllapa] me të dhënat tuaja reale dhe kërkoni një jurist të konfirmojë pajtueshmërinë me ligjin shqiptar para publikimit.",
    "⚠️ Template for review. Replace every [bracketed] item with your real details and have a lawyer confirm it meets Albanian Law no. 9887 “On the protection of personal data” (and GDPR if you serve EU customers) before publishing.":"⚠️ Model për shqyrtim. Zëvendësoni çdo element [në kllapa] me të dhënat tuaja reale dhe kërkoni një jurist të konfirmojë përputhjen me Ligjin nr. 9887 “Për mbrojtjen e të dhënave personale” (dhe GDPR nëse shërbeni klientë në BE) para publikimit.",
    "⚠️ Template for review. Confirm the withdrawal period, hygiene exceptions and refund timelines with a lawyer against Albanian Law no. 9902 “On consumer protection” before publishing.":"⚠️ Model për shqyrtim. Konfirmoni afatin e tërheqjes, përjashtimet higjienike dhe afatet e rimbursimit me një jurist sipas Ligjit nr. 9902 “Për mbrojtjen e konsumatorëve” para publikimit.",
    "⚠️ Template for review. Set your real delivery areas, times, costs and courier, then confirm with a lawyer/your courier before publishing.":"⚠️ Model për shqyrtim. Vendosni zonat, kohët, kostot dhe korrierin tuaj real, pastaj konfirmoni me një jurist/korrierin tuaj para publikimit.",
    "⚠️ Template for review. A distance sales contract is a legally binding document — have a lawyer adapt it to Albanian consumer-protection law before publishing.":"⚠️ Model për shqyrtim. Kontrata e shitjes në distancë është dokument ligjërisht i detyrueshëm — kërkoni një jurist ta përshtatë me ligjin shqiptar për mbrojtjen e konsumatorit para publikimit.",
    "1. Products":"1. Produktet",
    "2. Prices":"2. Çmimet",
    "3. Orders":"3. Porositë",
    "4. Payment":"4. Pagesa",
    "5. Delivery":"5. Dorëzimi",
    "6. Returns & withdrawal":"6. Kthimet & tërheqja",
    "7. Intellectual property":"7. Pronësia intelektuale",
    "8. Liability":"8. Përgjegjësia",
    "9. Governing law & jurisdiction":"9. Ligji i zbatueshëm & juridiksioni",
    "10. Contact":"10. Kontakti",
    "These General Terms govern the use of this website and purchases from":"Këto Kushte të Përgjithshme rregullojnë përdorimin e këtij website dhe blerjet nga",
    ", NIPT [XXXXXXXXXX], Liqeni Thatë, Tiranë, Albania (“we”, “the Seller”). By using the site or placing an order you accept these Terms.":", NIPT [XXXXXXXXXX], Liqeni Thatë, Tiranë, Shqipëri (“ne”, “Shitësi”). Duke përdorur faqen ose duke bërë një porosi, ju pranoni këto Kushte.",
    "We sell organic cosmetics and related products. Product names, descriptions, sizes and ingredients are shown on each product. We make every effort to display them accurately; minor variations in packaging may occur.":"Ne shesim kozmetikë organike dhe produkte të lidhura me to. Emrat, përshkrimet, madhësitë dhe përbërësit shfaqen për çdo produkt. Bëjmë çdo përpjekje t'i paraqesim me saktësi; mund të ndodhin variacione të vogla në paketim.",
    "All prices are shown in Albanian Lek (ALL/“L”) and include applicable VAT. We sell in local currency, so no foreign-exchange conversion applies. Prices may change, but the price shown at the time of your order applies to that order.":"Të gjitha çmimet shfaqen në Lek shqiptar (ALL/“L”) dhe përfshijnë TVSH-në e zbatueshme. Ne shesim në monedhën vendase, ndaj nuk zbatohet asnjë konvertim valutor. Çmimet mund të ndryshojnë, por çmimi i shfaqur në momentin e porosisë vlen për atë porosi.",
    "An order is an offer to buy. The contract is formed when we confirm your order. We may decline or cancel an order (e.g. stock or pricing errors, suspected fraud), in which case any amount paid is refunded.":"Një porosi është një ofertë për të blerë. Kontrata formohet kur ne konfirmojmë porosinë tuaj. Ne mund të refuzojmë ose anulojmë një porosi (p.sh. gabime stoku ose çmimi, dyshim për mashtrim), rast në të cilin çdo shumë e paguar rimbursohet.",
    "We accept Cash on Delivery, bank transfer, and — where enabled — card payment (Visa/Mastercard) processed securely via BKT with 3-D Secure. We do not store card data.":"Ne pranojmë Pagesë në Dorëzim, transfertë bankare dhe — aty ku është aktivizuar — pagesë me kartë (Visa/Mastercard) e procesuar në mënyrë të sigurt përmes BKT me 3-D Secure. Ne nuk ruajmë të dhënat e kartës.",
    "Delivery terms, areas and costs are set out in our":"Kushtet, zonat dhe kostot e dorëzimit janë përcaktuar në",
    "policy.":"politikën tonë.",
    "Your right to cancel and return is set out in our":"E drejta juaj për të anuluar dhe kthyer përcaktohet në",
    "policy, in line with Albanian consumer-protection law.":"politikën tonë, në përputhje me ligjin shqiptar për mbrojtjen e konsumatorit.",
    "All content on this site (logo, text, images) belongs to Lake Aesthetic Clinic and may not be used without permission.":"I gjithë përmbajtja e kësaj faqeje (logoja, teksti, imazhet) i përket Lake Aesthetic Clinic dhe nuk mund të përdoret pa leje.",
    "To the extent permitted by law, we are not liable for indirect damages. Nothing limits your statutory consumer rights.":"Në masën e lejuar nga ligji, ne nuk jemi përgjegjës për dëme indirekte. Asgjë nuk kufizon të drejtat tuaja ligjore si konsumator.",
    "These Terms are governed by the laws of the Republic of Albania. Disputes fall under the jurisdiction of the competent courts of Tiranë, Albania.":"Këto Kushte rregullohen nga ligjet e Republikës së Shqipërisë. Mosmarrëveshjet i nënshtrohen juridiksionit të gjykatave kompetente të Tiranës, Shqipëri.",
    "1. Data we collect":"1. Të dhënat që mbledhim",
    "2. Why we use it":"2. Pse i përdorim",
    "3. Who we share it with":"3. Me kë i ndajmë",
    "4. Storage & retention":"4. Ruajtja & mbajtja",
    "5. Your rights":"5. Të drejtat tuaja",
    "6. Cookies & local storage":"6. Cookies & ruajtja lokale",
    "7. Contact":"7. Kontakti",
    "This policy explains how":"Kjo politikë shpjegon se si",
    "(“we”, “us”), NIPT [XXXXXXXXXX], based at Liqeni Thatë, Tiranë, Albania, collects and uses your personal data when you visit and order from this website.":"(“ne”), NIPT [XXXXXXXXXX], me seli në Liqeni Thatë, Tiranë, Shqipëri, mbledh dhe përdor të dhënat tuaja personale kur vizitoni dhe porosisni nga ky website.",
    "Order & delivery:":"Porosia & dorëzimi:",
    "name, phone, email, delivery address, order contents.":"emri, telefoni, email-i, adresa e dorëzimit, përmbajtja e porosisë.",
    "Account (optional):":"Llogaria (opsionale):",
    "email and an encrypted password, managed by our authentication provider.":"email-i dhe një fjalëkalim i enkriptuar, i menaxhuar nga ofruesi ynë i vërtetimit.",
    "Wishlist & preferences:":"Lista e dëshirave & preferencat:",
    "products you save (stored on your device, and in your account if you sign in).":"produktet që ruani (të ruajtura në pajisjen tuaj dhe në llogarinë tuaj nëse hyni).",
    "Technical:":"Teknike:",
    "basic logs needed to run the site securely.":"regjistrime bazë të nevojshme për të mbajtur faqen të sigurt.",
    "To process and deliver your orders, provide customer service, manage your account, and — only with your consent — send you offers and news. We do not sell your data.":"Për të përpunuar dhe dorëzuar porositë tuaja, për të ofruar shërbim ndaj klientit, për të menaxhuar llogarinë tuaj dhe — vetëm me pëlqimin tuaj — për t'ju dërguar oferta e lajme. Ne nuk i shesim të dhënat tuaja.",
    "Payments:":"Pagesat:",
    "Banka Kombëtare Tregtare (BKT) processes card payments; card details are entered on the bank’s secure page, not stored by us.":"Banka Kombëtare Tregtare (BKT) përpunon pagesat me kartë; detajet e kartës futen në faqen e sigurt të bankës dhe nuk ruhen nga ne.",
    "Delivery:":"Dorëzimi:",
    "the courier company we use to ship your order.":"kompania e korrierit që përdorim për të dërguar porosinë tuaj.",
    "Technology:":"Teknologjia:",
    "our hosting and database provider (Supabase) and email provider, acting on our behalf.":"ofruesi ynë i hostimit dhe bazës së të dhënave (Supabase) dhe ofruesi i email-it, që veprojnë në emër tonin.",
    "Data is stored on secure servers and kept only as long as needed for orders, accounting, and legal obligations, then deleted or anonymised.":"Të dhënat ruhen në servera të sigurt dhe mbahen vetëm aq sa nevojiten për porositë, kontabilitetin dhe detyrimet ligjore, pastaj fshihen ose anonimizohen.",
    "You may request access to, correction of, or deletion of your personal data, and withdraw marketing consent at any time. Contact us at":"Ju mund të kërkoni qasje, korrigjim ose fshirje të të dhënave tuaja personale, dhe të tërhiqni pëlqimin për marketing në çdo kohë. Na kontaktoni në",
    "We use minimal local storage (e.g. to remember your wishlist and login). No third-party advertising trackers are used unless listed here: [list any analytics/pixels].":"Ne përdorim ruajtje lokale minimale (p.sh. për të kujtuar listën tuaj të dëshirave dhe hyrjen). Nuk përdoren gjurmues reklamimi të palëve të treta, përveçse nëse renditen këtu: [listoni çdo analitikë/pixel].",
    "1. Right to cancel (withdrawal)":"1. E drejta për anulim (tërheqje)",
    "2. Condition of returned goods":"2. Gjendja e mallrave të kthyera",
    "3. Faulty or wrong items":"3. Artikuj me defekt ose të gabuar",
    "4. Refunds":"4. Rimbursimet",
    "5. Return shipping cost":"5. Kostoja e transportit të kthimit",
    "6. How to return":"6. Si të ktheni",
    "As a consumer you may cancel your order within":"Si konsumator, mund ta anuloni porosinë tuaj brenda",
    "14 days":"14 ditësh",
    "of receiving the goods, without giving a reason, in line with Albanian consumer-protection law. To cancel, contact us at":"nga marrja e mallit, pa dhënë arsye, në përputhje me ligjin shqiptar për mbrojtjen e konsumatorit. Për të anuluar, na kontaktoni në",
    "or +355 069 275 0364 with your order reference.":"ose +355 069 275 0364 me referencën e porosisë tuaj.",
    "Items must be returned unused, in their original, undamaged and unopened packaging. For hygiene and safety reasons,":"Artikujt duhet të kthehen të papërdorur, në paketimin origjinal, të padëmtuar dhe të pahapur. Për arsye higjiene dhe sigurie,",
    "cosmetics that have been opened or unsealed cannot be returned":"kozmetika që është hapur ose shkëputur nga vula nuk mund të kthehet",
    "unless they are faulty.":"përveçse kur kanë defekt.",
    "If an item arrives damaged, faulty, or is not what you ordered, contact us within [X] days and we will replace it or refund it in full, including return shipping.":"Nëse një artikull mbërrin i dëmtuar, me defekt, ose nuk është ai që porositët, na kontaktoni brenda [X] ditësh dhe do ta zëvendësojmë ose rimbursojmë plotësisht, përfshirë transportin e kthimit.",
    "Once we receive and check the returned item, we refund within":"Pasi marrim dhe kontrollojmë artikullin e kthyer, rimbursojmë brenda",
    "[14] days":"[14] ditësh",
    "using your original payment method (for Cash on Delivery, by bank transfer to an account you provide).":"duke përdorur metodën tuaj origjinale të pagesës (për Pagesë në Dorëzim, me transfertë bankare në një llogari që ju jepni).",
    "For a change-of-mind return, the customer covers return shipping. For faulty or incorrect items, we cover it.":"Për një kthim për shkak ndryshimi mendimi, klienti mbulon transportin e kthimit. Për artikuj me defekt ose të gabuar, e mbulojmë ne.",
    "Contact us to start the return and get the return address.":"Na kontaktoni për të nisur kthimin dhe për të marrë adresën e kthimit.",
    "Pack the item securely with a copy of your order reference.":"Paketoni artikullin me kujdes, bashkë me një kopje të referencës së porosisë.",
    "Send it to the address provided; we confirm and process your refund.":"Dërgojeni në adresën e dhënë; ne konfirmojmë dhe përpunojmë rimbursimin tuaj.",
    "1. Where we deliver":"1. Ku dorëzojmë",
    "2. Delivery times":"2. Kohët e dorëzimit",
    "3. Shipping cost":"3. Kostoja e transportit",
    "4. Place of delivery":"4. Vendi i dorëzimit",
    "5. Payment on delivery":"5. Pagesa në dorëzim",
    "6. Courier":"6. Korrieri",
    "We deliver across Albania. [State if you also ship abroad, or any import restrictions that apply.]":"Ne dorëzojmë në të gjithë Shqipërinë. [Përcaktoni nëse dërgoni edhe jashtë vendit, ose çdo kufizim importi që zbatohet.]",
    "Tiranë:":"Tiranë:",
    "same or next business day.":"po atë ditë ose ditën tjetër të punës.",
    "Rest of Albania:":"Pjesa tjetër e Shqipërisë:",
    "2–3 business days.":"2–3 ditë pune.",
    "Orders are dispatched after confirmation (for bank transfer, after payment is received).":"Porositë nisen pas konfirmimit (për transfertë bankare, pasi pagesa të jetë marrë).",
    "Order value":"Vlera e porosisë",
    "Under 4.000 L":"Nën 4.000 L",
    "Over 4.000 L":"Mbi 4.000 L",
    "300 L":"300 L",
    "Goods are delivered to the address you provide at checkout. Please ensure it is complete and that someone can receive the parcel.":"Mallrat dorëzohen në adresën që jepni te arka. Ju lutemi sigurohuni që të jetë e plotë dhe që dikush të mund të pranojë paketën.",
    "For Cash on Delivery, please have the exact amount ready for the courier.":"Për Pagesë në Dorëzim, ju lutemi keni gati shumën e saktë për korrierin.",
    "Deliveries are handled by [courier name]. Tracking is provided where available.":"Dorëzimet kryhen nga [emri i korrierit]. Gjurmimi ofrohet aty ku është i disponueshëm.",
    "1. Parties":"1. Palët",
    "2. Subject":"2. Objekti",
    "3. Price & payment":"3. Çmimi & pagesa",
    "4. Delivery":"4. Dorëzimi",
    "5. Right of withdrawal":"5. E drejta e tërheqjes",
    "6. Complaints":"6. Ankesat",
    "7. Personal data":"7. Të dhënat personale",
    "8. Governing law & jurisdiction":"8. Ligji i zbatueshëm & juridiksioni",
    "Seller:":"Shitësi:",
    "Buyer:":"Blerësi:",
    "the consumer who places an order through this website, with the contact and delivery details they provide at checkout.":"konsumatori që bën një porosi përmes këtij website, me detajet e kontaktit dhe dorëzimit që jep te arka.",
    "This contract covers the online sale and delivery of the products the Buyer selects, at the prices and quantities shown in the order confirmation.":"Kjo kontratë mbulon shitjen dhe dorëzimin online të produkteve që zgjedh Blerësi, me çmimet dhe sasitë e shfaqura në konfirmimin e porosisë.",
    "Prices are in Albanian Lek (ALL) and include applicable VAT. Payment is by Cash on Delivery, bank transfer, or card (Visa/Mastercard via BKT, 3-D Secure) as chosen at checkout.":"Çmimet janë në Lek shqiptar (ALL) dhe përfshijnë TVSH-në e zbatueshme. Pagesa bëhet me Pagesë në Dorëzim, transfertë bankare, ose kartë (Visa/Mastercard përmes BKT, 3-D Secure) sipas zgjedhjes te arka.",
    "Delivery is made to the Buyer’s stated address per the":"Dorëzimi bëhet në adresën e deklaruar të Blerësit sipas",
    "policy. Risk passes to the Buyer on delivery.":"politikës. Rreziku i kalon Blerësit në momentin e dorëzimit.",
    "The Buyer may withdraw within 14 days of delivery per the":"Blerësi mund të tërhiqet brenda 14 ditësh nga dorëzimi sipas",
    "policy, subject to the hygiene exception for opened cosmetics.":"politikës, duke iu nënshtruar përjashtimit higjienik për kozmetikën e hapur.",
    "Complaints may be sent to":"Ankesat mund të dërgohen në",
    ". We respond within [X] business days.":". Ne përgjigjemi brenda [X] ditësh pune.",
    "Personal data is processed per our":"Të dhënat personale përpunohen sipas",
    "This contract is governed by the laws of the Republic of Albania; the competent courts of Tiranë have jurisdiction. Place of delivery: the Buyer’s address; place of jurisdiction: Tiranë, Albania.":"Kjo kontratë rregullohet nga ligjet e Republikës së Shqipërisë; gjykatat kompetente të Tiranës kanë juridiksion. Vendi i dorëzimit: adresa e Blerësit; vendi i juridiksionit: Tiranë, Shqipëri."
  };

  // Parameterised strings (with numbers) — keyed lookups used from the app JS
  const TN = {
    showing:(a,b,en)=> en? `Showing ${a} of ${b} product${b!==1?'s':''}` : `Po shfaqen ${a} nga ${b} produkt${b!==1?'e':''}`,
    catCount:(n,en)=> en? `${n} products` : `${n} produkte`,
    freeShipOver:(x,en)=> en? `Free shipping over ${x}` : `Transport falas mbi ${x}`,
    freeShipUnlocked:(en)=> en? `🎉 You have unlocked <strong>free shipping</strong>!` : `🎉 Sapo zhbllokuat <strong>transport falas</strong>!`,
    addMoreShip:(x,en)=> en? `Add <strong>${x}</strong> more for free shipping` : `Shto edhe <strong>${x}</strong> për transport falas`,
    giftEarned:(en)=> en? `🎁 You have earned a <strong>free gift</strong> — choose it at checkout!` : `🎁 Fituat një <strong>dhuratë falas</strong> — zgjidheni te arka!`,
    giftSpend:(x,en)=> en? `🎁 Spend <strong>${x}</strong> more to pick a free gift` : `🎁 Shpenzoni edhe <strong>${x}</strong> për një dhuratë falas`,
    addedToBag:(name,en)=> en? `${name} added to your bag` : `${name} u shtua në shportë`,
    orderRef:(ref,en)=> en? `Order reference: ${ref}` : `Referenca e porosisë: ${ref}`,
    cartEmpty:(en)=> en? `Your bag is empty.<br>Add a little something lovely. 🌿` : `Shporta juaj është bosh.<br>Shtoni diçka të bukur. 🌿`
  };

  let LANG = 'sq';
  try { LANG = localStorage.getItem('labbok_lang') || 'sq'; } catch(e){}

  const ORIG = new WeakMap();
  let observer=null, applying=false;

  function translateTextNode(n){
    let orig = ORIG.get(n);
    if(orig===undefined){ orig=n.nodeValue; ORIG.set(n,orig); }
    const key=orig.trim();
    if(!key) return;
    let out=orig;
    if(LANG==='sq' && SQ[key]!==undefined){ out=orig.replace(key, SQ[key]); }
    if(n.nodeValue!==out) n.nodeValue=out;
  }
  function walk(root){
    if(!root) return;
    if(root.nodeType===3){ translateTextNode(root); return; }
    const tw=document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {acceptNode(n){
      const p=n.parentNode; if(!p) return 2;
      const t=p.nodeName;
      if(t==='SCRIPT'||t==='STYLE'||t==='NOSCRIPT'||t==='TEXTAREA') return 2;
      if(p.closest && p.closest('[data-no-i18n]')) return 2;
      return n.nodeValue.trim()?1:2;
    }});
    const arr=[]; while(tw.nextNode()) arr.push(tw.currentNode);
    arr.forEach(translateTextNode);
    // placeholders
    (root.querySelectorAll?root.querySelectorAll('[placeholder]'):[]).forEach(el=>{
      let o=el.getAttribute('data-ph-orig'); if(o===null){o=el.getAttribute('placeholder')||'';el.setAttribute('data-ph-orig',o);}
      el.setAttribute('placeholder', (LANG==='sq'&&SQ[o.trim()]!==undefined)?SQ[o.trim()]:o);
    });
  }
  function applyAll(){
    applying=true;
    document.documentElement.lang = LANG;
    walk(document.body);
    const btn=document.getElementById('langToggle'); if(btn) btn.textContent = LANG==='sq'?'EN':'AL';
    applying=false;
  }

  // Public API
  window.LANG = LANG;
  window.t = function(s){ return (LANG==='sq' && SQ[s]!==undefined) ? SQ[s] : s; };
  window.tn = function(key){ const args=[].slice.call(arguments,1); const f=TN[key]; if(!f) return ''; return f.apply(null, args.concat(LANG==='en')); };
  window.setLang = function(l){
    LANG = (l==='en')?'en':'sq'; window.LANG=LANG;
    try{ localStorage.setItem('labbok_lang', LANG); }catch(e){}
    if(typeof window.onLangChange==='function'){ try{ window.onLangChange(); }catch(e){} }
    applyAll();
  };
  window.toggleLang = function(){ window.setLang(LANG==='sq'?'en':'sq'); };

  function start(){
    applyAll();
    observer = new MutationObserver(muts=>{
      if(applying) return;
      applying=true;
      for(const m of muts){ m.addedNodes && m.addedNodes.forEach(node=>{ if(node.nodeType===1||node.nodeType===3) walk(node); }); }
      applying=false;
    });
    observer.observe(document.body,{childList:true,subtree:true});
  }
  if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',start); else start();
})();
