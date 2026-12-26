// Taha Solutions — Two-Door Studio mode switch + Studio Rooms services
(function () {
  "use strict";

  /* ---------- Studio Rooms data ----------
     Service titles are taken exactly from Taha's Guru profile snapshot
     (2026-12-22). QA Testing is added on top as a dedicated service;
     it simply was not listed as a Guru service yet.
     Fields: [category, icon, title, lounge benefit, workshop tools,
              [3 tags], deliverables, proof link or null] */
  var CATEGORIES = [
    ["web", "Web Development"],
    ["design", "Graphic Design"],
    ["uiux", "UI/UX"],
    ["video", "Video & Animation"],
    ["writing", "Writing & Documents"],
    ["marketing", "Marketing & Data"],
    ["qa", "QA Testing"],
    ["ai", "AI & Automation"],
    ["mobile", "Mobile App Development"],
    ["cloud", "Cloud & DevOps"],
    ["iot", "IoT & Embedded"]
  ];

  var ICONS = {
    code: '<path d="m8 6-6 6 6 6M16 6l6 6-6 6"/>',
    cart: '<circle cx="9" cy="20" r="1.6"/><circle cx="17" cy="20" r="1.6"/><path d="M3 3h2l2.4 12.2a1 1 0 0 0 1 .8h8.9a1 1 0 0 0 1-.8L20 7H6"/>',
    layout: '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 9v11"/>',
    gauge: '<path d="M4 14a8 8 0 1 1 16 0"/><path d="M12 14l4-4"/><path d="M2 20h20"/>',
    pen: '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
    image: '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m4 18 5-5 3 3 3-3 5 5"/>',
    layers: '<path d="m12 3 9 5-9 5-9-5Z"/><path d="m3 13 9 5 9-5"/>',
    box: '<path d="M12 3 3 8v8l9 5 9-5V8Z"/><path d="M3 8l9 5 9-5M12 13v8"/>',
    play: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m10 9 5 3-5 3Z"/>',
    film: '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 4v16M17 4v16M3 9h4M3 15h4M17 9h4M17 15h4"/>',
    spark: '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M5.6 5.6l2.8 2.8M15.6 15.6l2.8 2.8M18.4 5.6l-2.8 2.8M8.4 15.6l-2.8 2.8"/>',
    doc: '<path d="M6 2h8l5 5v15H6Z"/><path d="M14 2v5h5M9 13h7M9 17h7"/>',
    chart: '<path d="M4 20V10M10 20V4M16 20v-8M22 20H2"/>',
    search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.8-3.8"/>',
    check: '<circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/>',
    globe: '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.6 3.8 5.7 3.8 9S14.5 18.4 12 21c-2.5-2.6-3.8-5.7-3.8-9S9.5 5.6 12 3Z"/>',
    slides: '<rect x="3" y="4" width="18" height="12" rx="1"/><path d="M12 16v3M8 21l4-2 4 2M7 12l3-3 3 2 4-4"/>',
    card: '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/>',
    target: '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.4"/>',
    phone: '<rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/>'
  };

  var SERVICES = [
    /* ---- Web Development ---- */
    ["web", "code", "PHP Website Design & Development",
      "A fast, affordable custom website or booking system that just works for your business.",
      "PHP 8 · MySQL · PDO prepared statements · MVC structure · CSRF · REST endpoints",
      ["Custom websites", "Booking systems", "Admin panels"],
      "Responsive custom website · Database-backed features · Secure forms & logins · Handover walkthrough",
      ["demos/mediqueue-php/", "See it live: MediQueue demo"]],
    ["web", "layers", "Laravel Web Development",
      "Dashboards and business systems your team will actually enjoy using every day.",
      "Laravel · Eloquent · Blade · Queues · Policies · Form requests · API resources",
      ["Dashboards", "SaaS platforms", "Business systems"],
      "Custom web application · Roles & permissions · Reports & exports · API endpoints",
      ["demos/fleetpulse-laravel/", "See it live: FleetPulse demo"]],
    ["web", "code", "Django Web Development",
      "Secure platforms for courses, members and content-heavy ideas, built to grow.",
      "Django · ORM · Class-based views · Auth · Admin · Forms & validation",
      ["Learning platforms", "Member sites", "Content systems"],
      "Custom web platform · User accounts & permissions · Admin panel · Progress / content management",
      ["demos/scholarpath-django/", "See it live: ScholarPath demo"]],
    ["web", "layers", "Full Stack Web Development",
      "One builder for the whole product — the screens your customers see and the engine behind them.",
      "Node / Express · PostgreSQL · JWT auth · REST APIs · Responsive front end",
      ["Complete products", "APIs", "Databases"],
      "Front end + backend + database · Authentication · Payments-ready checkout flows · Deployment support",
      ["demos/tabletide-fullstack/", "See it live: TableTide demo"]],
    ["web", "code", "Python Development",
      "Reliable backends and automations that quietly save your team hours every week.",
      "Python · Backend development · Automation scripts · APIs · Data handling",
      ["Automation", "Backend", "Scripts & tools"],
      "Backend services · Automation workflows · API integrations · Clean, documented code", null],
    ["web", "layout", "Web Developer | Modern & Responsive",
      "A modern website that looks sharp on every phone, tablet and computer your customers use.",
      "HTML · CSS · JavaScript · Responsive design · Front-end development · PHP",
      ["Responsive sites", "Landing pages", "Business websites"],
      "Responsive website · Mobile-first layouts · Fast-loading pages · Cross-browser checks", null],
    ["web", "doc", "WordPress Website Development",
      "A website you can update yourself — new pages, photos and offers, without calling a developer.",
      "WordPress · Custom themes · WooCommerce · Elementor · Speed & security hardening",
      ["Business sites", "WooCommerce", "Easy to update"],
      "WordPress website · Theme setup & customisation · Essential plugins · Training handover",
      ["demos/shopsphere-woocommerce/", "See it live: ShopSphere store demo"]],
    ["web", "cart", "Shopify Store Design & Development",
      "A store that looks premium and makes checkout effortless, so browsers become buyers.",
      "Shopify · Theme customisation · Product setup · Conversion-focused layout",
      ["Online stores", "Product pages", "Checkout"],
      "Shopify store design · Product & collection setup · Payment / shipping setup guidance · Launch checklist", null],
    ["web", "spark", "Webflow Website Design & Development",
      "Pixel-perfect marketing sites with smooth animations, delivered fast.",
      "Webflow CMS · Interactions · Responsive design system · Custom embeds",
      ["Marketing sites", "CMS", "Animations"],
      "Webflow website · CMS collections · Responsive pages · Editor handover", null],
    ["web", "gauge", "Website Speed Optimization",
      "A slow site loses customers. I make yours load fast so visitors stay and buy.",
      "Caching · Image optimisation (WebP) · CSS/JS minification · Lazy loading · PageSpeed audits",
      ["Faster loading", "Core Web Vitals", "Audits"],
      "Speed audit report · Optimisation fixes · Before/after measurements · Recommendations list", null],

    /* ---- Graphic Design ---- */
    ["design", "pen", "Creative Graphic Designer | Logos, Brand",
      "One designer for your whole visual identity, so everything you publish looks like one brand.",
      "Adobe Photoshop · Adobe Illustrator · Branding · Motion graphics",
      ["Brand identity", "Logos", "Social creatives"],
      "Logo & brand visuals · Social media creatives · Print-ready files · Source files", null],
    ["design", "pen", "Modern Minimalist Logo Design",
      "A clean, memorable logo that makes your business look established from day one.",
      "Adobe Illustrator · Adobe Photoshop · Branding · Vector delivery",
      ["Logo design", "Brand mark", "Vector files"],
      "Logo concepts · Revisions · Vector + PNG/JPG files · Brand colour guidance", null],
    ["design", "image", "Background Removal & Image Editing",
      "Clean product photos with tidy backgrounds that make your store look professional.",
      "Adobe Photoshop · Background removal · Beauty retouching · Colour correction",
      ["Product photos", "Retouching", "E-commerce"],
      "Background-removed images · Retouching & cleanup · Transparent PNGs · Bulk batches", null],
    ["design", "layout", "Business Banner Design and Magazine Ad",
      "Eye-catching banners and magazine ads that stop the scroll and the page-turn.",
      "Adobe Photoshop · Adobe Illustrator · Layout design · Print & digital sizes",
      ["Banners", "Magazine ads", "Promotions"],
      "Banner / ad design · Print & digital sizes · Source files · Revisions", null],
    ["design", "phone", "Social Media Post Design",
      "Scroll-stopping posts that keep your brand looking active and professional.",
      "Adobe Photoshop · Adobe Illustrator · Layout design · Ad design",
      ["Post creatives", "Campaigns", "Brand consistency"],
      "Post designs in platform sizes · Campaign sets · Editable source files", null],
    ["design", "phone", "Instagram Post Design",
      "A feed that looks intentional — posts designed to match your brand, not random templates.",
      "Adobe Photoshop · Adobe Illustrator · Layout design · Ad design",
      ["Instagram posts", "Stories", "Campaigns"],
      "Instagram post designs · Story formats · Consistent brand styling", null],
    ["design", "phone", "Facebook Post Design",
      "Facebook posts and ad creatives that present your offer clearly and professionally.",
      "Adobe Photoshop · Adobe Illustrator · Branding · Layout design",
      ["Facebook posts", "Ad creatives", "Promotions"],
      "Facebook post designs · Ad creative sizes · Source files", null],
    ["design", "play", "YouTube Thumbnail Design",
      "Thumbnails that earn the click, so your videos get the views they deserve.",
      "Adobe Photoshop · Adobe Illustrator · Branding · Layout design",
      ["Thumbnails", "Channel branding", "High CTR"],
      "Thumbnail designs · Channel-consistent style · Source files", null],
    ["design", "card", "Business Card Design",
      "A card people keep — clean, modern and unmistakably your brand.",
      "Adobe Photoshop · Adobe Illustrator · Print-ready CMYK · Layout design",
      ["Print design", "Branding", "Stationery"],
      "Front & back card design · Print-ready files · Source files", null],
    ["design", "doc", "Flyer Design",
      "Flyers that communicate your offer in three seconds, for events and promotions.",
      "Adobe Illustrator · Adobe Photoshop · Branding · Layout design",
      ["Events", "Promotions", "Print & digital"],
      "Flyer design · Print-ready + digital versions · Source files", null],
    ["design", "doc", "Professional Brochure Design",
      "Brochures that explain your products and services clearly, page by page.",
      "Adobe Illustrator · Adobe Photoshop · Branding · Layout design",
      ["Brochures", "Company literature", "Print"],
      "Multi-page brochure · Print-ready PDF · Source files", null],
    ["design", "doc", "Company Profile Design",
      "A company profile that presents your business with confidence to clients and partners.",
      "Adobe Illustrator · Adobe Photoshop · Branding · Layout design",
      ["Company profiles", "Corporate", "Print & PDF"],
      "Company profile design · Print-ready PDF · Source files", null],
    ["design", "box", "Professional Packaging Design",
      "Shelf-ready packaging that combines strong branding with clear product information.",
      "Adobe Photoshop · Adobe Illustrator · Print design · Branding",
      ["Packaging", "Labels", "Print-ready"],
      "Packaging design · Print-ready files with dielines · Mockup previews", null],
    ["design", "box", "Product Label Design",
      "Labels that look premium on the shelf and communicate clearly at a glance.",
      "Adobe Photoshop · Adobe Illustrator · Print design · Branding",
      ["Labels", "Products", "Print-ready"],
      "Label design · Print-ready files · Mockup previews", null],
    ["design", "doc", "Book Cover Design",
      "A cover that captures your book's genre and makes readers pick it up.",
      "Adobe Photoshop · Adobe Illustrator · Layout design · Typography",
      ["Book covers", "Authors", "Print & eBook"],
      "Front cover (+ spine/back for print) · eBook version · Source files", null],
    ["design", "box", "Professional 3D Modeling, Product Design",
      "See your product before it exists — realistic 3D models and renders for presentations and stores.",
      "Blender 3D · SolidWorks · Product mockups · Rendering",
      ["3D models", "Product renders", "Prototypes"],
      "3D model · Realistic renders · Mockup views · Source files", null],

    /* ---- UI/UX ---- */
    ["uiux", "layout", "Modern UI/UX Design",
      "Screens designed around your customer, so using your product feels effortless.",
      "UX flows · Design systems · Conversion optimisation · Responsive UI",
      ["Websites", "Mobile apps", "SaaS"],
      "Wireframes · UI screens · Design system · Developer-ready handoff", null],
    ["uiux", "layout", "Figma UI/UX Design & Prototyping",
      "Clickable prototypes you can test with real users before spending on development.",
      "Figma · Interactive prototypes · Design systems · Typography",
      ["Figma", "Prototypes", "App design"],
      "Figma design files · Clickable prototype · Component library · Handoff notes", null],

    /* ---- Video & Animation ---- */
    ["video", "spark", "AI Video Creation | Professional AI Ads",
      "Professional AI-powered ads and short videos that help your brand attract customers.",
      "AI video tools · Script-to-video · Voiceover · Subtitles & effects",
      ["AI ads", "Short videos", "Social media"],
      "AI ad / short video · Subtitles · Platform-ready formats", null],
    ["video", "film", "Professional Video Editing",
      "Polished videos for YouTube, reels and ads — smooth, engaging and ready to publish.",
      "Adobe Premiere Pro · Adobe After Effects · Motion graphics · Colour grading",
      ["YouTube", "Reels & ads", "Subtitles"],
      "Edited video · Transitions & effects · Subtitles · Export in your formats", null],
    ["video", "cart", "E-commerce Product Video Creation",
      "Product videos that show features clearly and build the trust that leads to sales.",
      "Motion graphics · Video editing · 3D animation · Social media formats",
      ["Product videos", "E-commerce", "Ads"],
      "Product showcase video · Feature highlights · Social-ready cuts", null],
    ["video", "film", "Professional Wedding Video Editing",
      "Beautiful, emotional wedding films your couples will rewatch for years.",
      "Adobe Premiere Pro · Adobe After Effects · Colour grading · Video production",
      ["Wedding films", "Highlights", "Cinematic"],
      "Wedding film edit · Highlight reel · Colour grading · Music sync", null],
    ["video", "play", "2D & 3D Animation for Explainer Videos",
      "Explainer animations that make complex ideas simple and memorable.",
      "2D animation · 3D animation · Motion graphics · Adobe After Effects",
      ["Explainers", "2D & 3D", "Brand videos"],
      "Animated explainer video · Storyboard · Voiceover-ready timing · Final exports", null],

    /* ---- Writing & Documents ---- */
    ["writing", "doc", "SEO Article, Blog Posts & Blog Customize",
      "Articles and blog posts written to rank on Google and actually get read.",
      "SEO writing · Article editing · Blog customisation · Content structure",
      ["SEO articles", "Blog posts", "Content"],
      "SEO article / blog post · Headings & meta suggestions · Blog setup help", null],
    ["writing", "globe", "Language Translation",
      "Accurate, natural translation that respects tone and culture, not just words.",
      "Document translation · Website translation · Marketing translation · Subtitling",
      ["Documents", "Websites", "Subtitles"],
      "Translated documents · Website / marketing copy · Subtitle files", null],
    ["writing", "doc", "PDF Editing & Document Management",
      "Documents edited, converted and organised to a clean professional standard.",
      "PDF editing · OCR · Image-to-PDF · Microsoft Word · Typing",
      ["PDF editing", "Conversion", "Formatting"],
      "Edited PDFs · Converted documents · Organised file sets", null],
    ["writing", "doc", "Professional Resume Writing",
      "A resume that presents your experience clearly and helps you stand out to employers.",
      "Resume writing · Cover letters · Career development · Technical writing",
      ["Resumes", "Cover letters", "LinkedIn"],
      "Professional resume · Cover letter · Editable Word + PDF files", null],
    ["writing", "slides", "Professional PowerPoint Presentation",
      "Presentations that communicate your ideas with confidence — pitches, reports and decks.",
      "PowerPoint · Presentation design · Infographics · Animation",
      ["Pitch decks", "Business decks", "Infographics"],
      "Designed presentation · Charts & infographics · Editable PowerPoint file", null],

    /* ---- Marketing & Data ---- */
    ["marketing", "target", "Digital Marketing Expert Facebook|TikTok",
      "Facebook and TikTok campaigns aimed at real leads and sales, not just likes.",
      "Facebook Ads · TikTok Ads · Social media marketing · Lead generation",
      ["Facebook ads", "TikTok ads", "Lead generation"],
      "Campaign setup · Ad creatives guidance · Audience targeting · Performance reporting", null],
    ["marketing", "search", "Lead Generation & Data Scraping Expert",
      "Accurate, targeted lead lists so your outreach reaches the right people.",
      "Web scraping · Lead generation · Data entry · Data management",
      ["B2B leads", "Email lists", "Data scraping"],
      "Targeted lead list · Verified contact data · Clean spreadsheet delivery", null],
    ["marketing", "chart", "R&D of Small Animal Veterinarians",
      "Research and data support tailored to small-animal veterinary services.",
      "Web scraping · Data extraction · Data mining · Automation",
      ["Market research", "Data extraction", "Veterinary"],
      "Research findings · Extracted datasets · Organised reports", null],

    /* ---- QA Testing (dedicated service) ---- */
    ["qa", "check", "QA / Software Testing",
      "We find the bugs before your users do — tested on real devices, reported with clear steps to reproduce.",
      "Functional & regression testing · Cross-device (Windows, Android, iPhone, Mac) · Bug reports with repro steps",
      ["Real devices", "Web & mobile", "Bug reports"],
      "Test execution · Detailed bug reports · Regression checks · Release-readiness summary", null],

    /* ---- AI, Mobile, Cloud & IoT (added 2026-12-24, approved plan) ---- */
    ["ai", "bot", "AI Chatbot Development",
      "A chatbot on your website or WhatsApp that answers common questions instantly and captures leads while you sleep.",
      "Chatbot flows · FAQ training · Lead capture · Website & WhatsApp integration",
      ["Website chatbots", "WhatsApp bots", "Lead capture"],
      "Trained chatbot · FAQ & flow setup · Lead notifications · Handover & training", null],
    ["ai", "cpu", "AI & Machine Learning Solutions",
      "Practical AI features for your product — recommendations, smart search, document processing and predictions.",
      "Machine learning · AI APIs · Data pipelines · Model integration",
      ["Recommendations", "Smart search", "Predictions"],
      "AI feature design · Model/API integration · Testing with your data · Documentation", null],
    ["ai", "spark", "AI Integration",
      "Add AI to the website or app you already have — smart replies, content help, search and summaries.",
      "AI APIs · Chat assistants · Content generation · Search & summaries",
      ["AI features", "Existing products", "APIs"],
      "AI feature integration · Prompt & flow setup · UI wiring · Testing", null],
    ["ai", "layers", "Business Workflow Automation",
      "Automate the repeat work — follow-ups, data entry, reports and notifications — so your team focuses on customers.",
      "Workflow automation · API integrations · Notifications · Reports",
      ["Follow-ups", "Data entry", "Reports"],
      "Automation setup · Tool integrations · Testing · Team walkthrough", null],
    ["ai", "image", "AI Content & Image Tools",
      "AI tools set up for your business — product images, ad creatives, captions and content workflows.",
      "AI image tools · Content workflows · Brand templates · Training",
      ["Product images", "Ad creatives", "Content"],
      "AI tool setup · Brand templates · Example outputs · Team training", null],
    ["mobile", "phone", "Android App Development",
      "An Android app your customers can install — bookings, orders, accounts and notifications.",
      "Android · Play Store release · Push notifications · API integration",
      ["Android apps", "Play Store", "Notifications"],
      "Android app · Backend/API integration · Store listing help · QA on real devices", null],
    ["mobile", "phone", "iOS App Development",
      "A polished iPhone app that meets Apple's standards and your customers' expectations.",
      "iOS · App Store release · Push notifications · API integration",
      ["iPhone apps", "App Store", "Notifications"],
      "iOS app · Backend/API integration · Store listing help · QA on a real iPhone", null],
    ["mobile", "layers", "Cross-Platform App Development",
      "One app for Android and iPhone — built once, maintained once, reaching every customer.",
      "Cross-platform · Android + iOS · One codebase · Push notifications",
      ["Android + iOS", "One codebase", "Lower cost"],
      "Android + iOS app · Shared backend · Store listing help · QA on real devices", null],
    ["cloud", "cloud", "Cloud Setup & Deployment",
      "Your website or app live on the cloud — set up properly, secured, and ready to scale.",
      "Cloud hosting · Deployment · SSL & domains · Backups",
      ["Cloud hosting", "Deployment", "SSL"],
      "Cloud setup · Domain & SSL · Deployment pipeline · Backup setup", null],
    ["cloud", "gauge", "DevOps & Automation",
      "Deployments, backups and monitoring automated — releases stop being stressful events.",
      "CI/CD · Automated deploys · Monitoring · Backups",
      ["CI/CD", "Monitoring", "Backups"],
      "Deployment automation · Monitoring setup · Backup routines · Documentation", null],
    ["iot", "wifi", "IoT Solutions",
      "Connected devices that report, alert and automate — sensors, dashboards and remote monitoring.",
      "IoT devices · Sensors · Dashboards · Alerts",
      ["Sensors", "Dashboards", "Monitoring"],
      "IoT solution design · Device connectivity · Dashboard · Alerts & reports", null],
    ["iot", "cpu", "Embedded Systems",
      "Firmware and embedded software for devices that must work reliably, every single time.",
      "Embedded software · Firmware · Device interfaces · Testing",
      ["Firmware", "Devices", "Reliability"],
      "Embedded software · Device integration · Testing · Documentation", null]
  ];

  var SERVICE_PAGES = {
    "PHP Website Design & Development": "php-website-development",
    "Laravel Web Development": "laravel-development",
    "Django Web Development": "django-development",
    "Full Stack Web Development": "full-stack-development",
    "WordPress Website Development": "wordpress-development",
    "Shopify Store Design & Development": "shopify-store-development",
    "Webflow Website Design & Development": "webflow-development",
    "QA / Software Testing": "qa-software-testing",
    "Modern UI/UX Design": "ui-ux-design",
    "Figma UI/UX Design & Prototyping": "ui-ux-design",
    "Modern Minimalist Logo Design": "logo-graphic-design",
    "Creative Graphic Designer | Logos, Brand": "logo-graphic-design",
    "Python Development": "python-development",
    "Web Developer | Modern & Responsive": "web-developer-responsive",
    "Website Speed Optimization": "website-speed-optimization",
    "Background Removal & Image Editing": "background-removal-image-editing",
    "Business Banner Design and Magazine Ad": "business-banner-magazine-ad",
    "Social Media Post Design": "social-media-design",
    "Instagram Post Design": "social-media-design",
    "Facebook Post Design": "social-media-design",
    "YouTube Thumbnail Design": "youtube-thumbnail-design",
    "Business Card Design": "business-card-design",
    "Flyer Design": "flyer-design",
    "Professional Brochure Design": "brochure-company-profile",
    "Company Profile Design": "brochure-company-profile",
    "Professional Packaging Design": "packaging-label-design",
    "Product Label Design": "packaging-label-design",
    "Book Cover Design": "book-cover-design",
    "Professional 3D Modeling, Product Design": "3d-modeling-product-design",
    "AI Video Creation | Professional AI Ads": "ai-video-creation",
    "Professional Video Editing": "video-editing",
    "E-commerce Product Video Creation": "ecommerce-product-video",
    "Professional Wedding Video Editing": "wedding-video-editing",
    "2D & 3D Animation for Explainer Videos": "animation-explainer-videos",
    "SEO Article, Blog Posts & Blog Customize": "seo-article-writing",
    "Language Translation": "language-translation",
    "PDF Editing & Document Management": "pdf-editing",
    "Professional Resume Writing": "resume-writing",
    "Professional PowerPoint Presentation": "powerpoint-presentation",
    "Digital Marketing Expert Facebook|TikTok": "digital-marketing",
    "Lead Generation & Data Scraping Expert": "lead-generation-data-scraping",
    "R&D of Small Animal Veterinarians": "veterinary-research-support",
    "AI Chatbot Development": "ai-chatbot-development",
    "AI & Machine Learning Solutions": "ai-machine-learning-solutions",
    "AI Integration": "ai-integration",
    "Business Workflow Automation": "business-workflow-automation",
    "AI Content & Image Tools": "ai-content-image-tools",
    "Android App Development": "android-app-development",
    "iOS App Development": "ios-app-development",
    "Cross-Platform App Development": "cross-platform-app-development",
    "Cloud Setup & Deployment": "cloud-setup-deployment",
    "DevOps & Automation": "devops-automation",
    "IoT Solutions": "iot-solutions",
    "Embedded Systems": "embedded-systems"
  };

  /* Creative Work gallery categories, keyed by exact service title.
     These 14 services link to their gallery category as proof of work. */
  var CREATIVE_LINKS = {
    "Background Removal & Image Editing": "background-removal-image-editing",
    "Business Banner Design and Magazine Ad": "business-banner-magazine-ad",
    "YouTube Thumbnail Design": "youtube-thumbnail-design",
    "Business Card Design": "business-card-design",
    "Flyer Design": "flyer-design",
    "SEO Article, Blog Posts & Blog Customize": "seo-article-blog-posts",
    "Language Translation": "language-translation",
    "PDF Editing & Document Management": "pdf-editing-document-management",
    "Professional Resume Writing": "professional-resume-writing",
    "Professional PowerPoint Presentation": "professional-powerpoint-presentation",
    "Digital Marketing Expert Facebook|TikTok": "digital-marketing-facebook-tiktok",
    "E-commerce Product Video Creation": "ecommerce-product-video-creation",
    "R&D of Small Animal Veterinarians": "rd-small-animal-veterinarians",
    "QA / Software Testing": "qa-software-testing"
  };

  function esc(s) {
    return String(s).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
  }
  function icon(name) {
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" ' +
      'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' +
      (ICONS[name] || ICONS.spark) + "</svg>";
  }
  function catLabel(key) {
    for (var i = 0; i < CATEGORIES.length; i++) if (CATEGORIES[i][0] === key) return CATEGORIES[i][1];
    return key;
  }

  var tabsEl = document.getElementById("room-tabs");
  var gridEl = document.getElementById("service-grid");
  var searchEl = document.getElementById("service-search");
  var countEl = document.getElementById("service-count");
  var emptyEl = document.getElementById("service-empty");
  var clearEl = document.getElementById("service-clear");

  var state = { room: "all", query: "" };
  try {
    var roomParam = new URLSearchParams(window.location.search).get("room");
    if (roomParam && CATEGORIES.some(function (c) { return c[0] === roomParam; })) state.room = roomParam;
  } catch (e) { /* older browser: default to all rooms */ }

  function counts() {
    var c = { all: SERVICES.length };
    SERVICES.forEach(function (s) { c[s[0]] = (c[s[0]] || 0) + 1; });
    return c;
  }

  function buildTabs() {
    var c = counts();
    var defs = [["all", "All Rooms"]].concat(CATEGORIES);
    tabsEl.innerHTML = defs.map(function (d) {
      var active = state.room === d[0];
      return '<button type="button" role="tab" id="tab-' + d[0] + '" data-room="' + d[0] + '"' +
        ' aria-selected="' + active + '" tabindex="' + (active ? "0" : "-1") + '"' +
        ' class="room-tab' + (active ? " active" : "") + '">' + esc(d[1]) +
        ' <span class="room-count">' + (c[d[0]] || 0) + "</span></button>";
    }).join("");
  }

  function matches(s) {
    if (state.room !== "all" && s[0] !== state.room) return false;
    if (!state.query) return true;
    var hay = (s[2] + " " + catLabel(s[0]) + " " + s[3] + " " + s[4] + " " + s[5].join(" ")).toLowerCase();
    return state.query.toLowerCase().split(/\s+/).every(function (w) { return hay.indexOf(w) !== -1; });
  }

  function cardHTML(s, i) {
    var detailId = "svc-detail-" + i;
    var tags = s[5].map(function (t) { return "<li>" + esc(t) + "</li>"; }).join("");
    var deliver = s[6].split(" · ").map(function (d) { return "<li>" + esc(d) + "</li>"; }).join("");
    var proof = s[7] ? '<a class="svc-proof" href="' + esc(s[7][0]) + '">' + esc(s[7][1]) + " →</a>"
      : (CREATIVE_LINKS[s[2]] ? '<a class="svc-proof" href="creative-work.html#' + CREATIVE_LINKS[s[2]] + '">See creative work →</a>' : "");
    var page = SERVICE_PAGES[s[2]] ? '<a class="svc-proof" href="services/' + SERVICE_PAGES[s[2]] + '.html">Service page →</a>' : "";
    return '<article class="service" data-room="' + s[0] + '">' +
      '<div class="svc-top"><span class="svc-icon">' + icon(s[1]) + "</span>" +
      '<span class="svc-room">' + esc(catLabel(s[0])) + "</span></div>" +
      "<h3>" + esc(s[2]) + "</h3>" +
      '<p class="only-lounge">' + esc(s[3]) + "</p>" +
      '<p class="only-workshop">' + esc(s[4]) + "</p>" +
      '<ul class="svc-tags">' + tags + "</ul>" +
      '<div class="svc-actions">' +
        '<button type="button" class="svc-toggle" aria-expanded="false" aria-controls="' + detailId + '">' +
          '<span class="only-lounge">What you get</span><span class="only-workshop">Deliverables</span>' +
          '<span class="svc-chevron" aria-hidden="true">▾</span></button>' + page + proof +
      "</div>" +
      '<div class="svc-detail" id="' + detailId + '" hidden>' +
        '<p class="svc-detail-head only-lounge">What you receive:</p>' +
        '<p class="svc-detail-head only-workshop">// deliverables</p>' +
        "<ul>" + deliver + "</ul></div>" +
      "</article>";
  }

  function render() {
    var list = SERVICES.filter(matches);
    gridEl.innerHTML = list.map(function (s) { return cardHTML(s, SERVICES.indexOf(s)); }).join("");
    emptyEl.hidden = list.length !== 0;
    gridEl.hidden = list.length === 0;
    var roomName = state.room === "all" ? "all rooms" : catLabel(state.room);
    countEl.textContent = "Showing " + list.length + " of " + SERVICES.length + " services" +
      (state.query ? ' matching “' + state.query + '”' : "") + " · " + roomName;
    gridEl.classList.remove("svc-in");
    void gridEl.offsetWidth; /* restart entry animation */
    gridEl.classList.add("svc-in");
  }

  function selectRoom(room, focus) {
    state.room = room;
    Array.prototype.forEach.call(tabsEl.querySelectorAll("[data-room]"), function (t) {
      var active = t.getAttribute("data-room") === room;
      t.classList.toggle("active", active);
      t.setAttribute("aria-selected", String(active));
      t.tabIndex = active ? 0 : -1;
    });
    render();
    if (focus) {
      var t = document.getElementById("tab-" + room);
      if (t) t.focus();
    }
  }

  if (tabsEl && gridEl) {
    buildTabs();
    render();

    tabsEl.addEventListener("click", function (e) {
      var btn = e.target.closest ? e.target.closest("[data-room]") : null;
      if (btn) selectRoom(btn.getAttribute("data-room"), false);
    });
    tabsEl.addEventListener("keydown", function (e) {
      var keys = ["ArrowRight", "ArrowLeft", "Home", "End"];
      if (keys.indexOf(e.key) === -1) return;
      var tabs = Array.prototype.slice.call(tabsEl.querySelectorAll("[data-room]"));
      var idx = tabs.indexOf(document.activeElement);
      if (idx === -1) return;
      e.preventDefault();
      var next = e.key === "Home" ? 0 : e.key === "End" ? tabs.length - 1 :
        (idx + (e.key === "ArrowRight" ? 1 : -1) + tabs.length) % tabs.length;
      selectRoom(tabs[next].getAttribute("data-room"), true);
    });

    if (searchEl) {
      searchEl.addEventListener("input", function () {
        state.query = searchEl.value.trim();
        render();
      });
    }
    if (clearEl) {
      clearEl.addEventListener("click", function () {
        state.query = "";
        if (searchEl) searchEl.value = "";
        selectRoom("all", false);
        if (searchEl) searchEl.focus();
      });
    }
    gridEl.addEventListener("click", function (e) {
      var btn = e.target.closest ? e.target.closest(".svc-toggle") : null;
      if (!btn) return;
      var panel = document.getElementById(btn.getAttribute("aria-controls"));
      var open = btn.getAttribute("aria-expanded") === "true";
      btn.setAttribute("aria-expanded", String(!open));
      if (panel) panel.hidden = open;
    });
  }

  /* ---------- Two-door mode switch ---------- */
  var btnL = document.getElementById("btn-lounge");
  var btnW = document.getElementById("btn-workshop");
  function setMode(mode) {
    document.body.dataset.mode = mode;
    if (btnL) { btnL.classList.toggle("active", mode === "lounge"); btnL.setAttribute("aria-pressed", mode === "lounge"); }
    if (btnW) { btnW.classList.toggle("active", mode === "workshop"); btnW.setAttribute("aria-pressed", mode === "workshop"); }
    if (searchEl) {
      searchEl.placeholder = mode === "workshop"
        ? "Search stack or service — e.g. Laravel, Figma, scraping…"
        : "Search a service — e.g. logo, Shopify, video…";
    }
    try { localStorage.setItem("ts-mode", mode); } catch (e) {}
  }
  if (btnL) btnL.addEventListener("click", function () { setMode("lounge"); });
  if (btnW) btnW.addEventListener("click", function () { setMode("workshop"); });
  var params = new URLSearchParams(location.search);
  var initial = params.get("mode") || (function () { try { return localStorage.getItem("ts-mode"); } catch (e) { return null; } })();
  if (initial === "workshop" || initial === "lounge") setMode(initial);

  /* ---------- Generic expanders (case studies, FAQs) ---------- */
  document.addEventListener("click", function (e) {
    var btn = e.target.closest ? e.target.closest(".expander") : null;
    if (!btn) return;
    var panel = document.getElementById(btn.getAttribute("aria-controls"));
    var open = btn.getAttribute("aria-expanded") === "true";
    btn.setAttribute("aria-expanded", String(!open));
    if (panel) panel.hidden = open;
  });

  /* ---------- Footer year ---------- */
  var yearEl = document.getElementById("year");
  if (yearEl) yearEl.textContent = String(new Date().getFullYear());

  /* ---------- Quote form: validate + generate copy-ready enquiry ---------- */
  var form = document.getElementById("quote-form");
  if (form) {
    var svcSelect = document.getElementById("q-service");
    if (svcSelect) {
      CATEGORIES.forEach(function (c) {
        var group = document.createElement("optgroup");
        group.label = c[1];
        SERVICES.filter(function (s) { return s[0] === c[0]; }).forEach(function (s) {
          var opt = document.createElement("option");
          opt.value = s[2]; opt.textContent = s[2];
          group.appendChild(opt);
        });
        svcSelect.appendChild(group);
      });
      var other = document.createElement("option");
      other.value = "Something else / not sure yet";
      other.textContent = "Something else / not sure yet";
      svcSelect.appendChild(other);
    }
    function fieldError(id, bad) {
      var el = document.getElementById(id);
      if (el) el.hidden = !bad;
      return !bad;
    }
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      var name = document.getElementById("q-name").value.trim();
      var email = document.getElementById("q-email").value.trim();
      var service = svcSelect ? svcSelect.value : "";
      var budget = document.getElementById("q-budget").value;
      var timeline = document.getElementById("q-timeline").value;
      var desc = document.getElementById("q-desc").value.trim();
      var ok = true;
      ok = fieldError("err-name", name.length < 2) && ok;
      ok = fieldError("err-email", !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) && ok;
      ok = fieldError("err-service", !service) && ok;
      ok = fieldError("err-desc", desc.length < 10) && ok;
      var result = document.getElementById("quote-result");
      if (!ok) { if (result) result.hidden = true; return; }
      var lines = [
        "Hello Taha Solutions, I'd like a free quote.",
        "",
        "Name: " + name,
        "Email: " + email,
        "Service needed: " + service
      ];
      if (budget) lines.push("Budget range: " + budget);
      if (timeline) lines.push("Timeline: " + timeline);
      lines.push("", "Project description:", desc, "", "Sent via the Taha Solutions website enquiry form.");
      document.getElementById("quote-summary").value = lines.join("\n");
      if (result) { result.hidden = false; result.scrollIntoView({ behavior: "smooth", block: "nearest" }); }
    });
    var copyBtn = document.getElementById("quote-copy");
    if (copyBtn) {
      copyBtn.addEventListener("click", function () {
        var ta = document.getElementById("quote-summary");
        var status = document.getElementById("quote-copy-status");
        function done(msg) { if (status) status.textContent = msg; }
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(ta.value).then(function () { done("Copied — paste it into your Guru message."); },
            function () { ta.select(); done("Selected — press Ctrl/Cmd+C to copy."); });
        } else {
          ta.focus(); ta.select();
          var copied = false;
          try { copied = document.execCommand("copy"); } catch (err) {}
          done(copied ? "Copied — paste it into your Guru message." : "Selected — press Ctrl/Cmd+C to copy.");
        }
      });
    }

    function sendEnquiry(channel) {
      form.dispatchEvent(new Event("submit", { bubbles: true, cancelable: true }));
      var result = document.getElementById("quote-result");
      if (!result || result.hidden) return;
      var text = document.getElementById("quote-summary").value;
      if (channel === "whatsapp" || channel === "whatsapp-au") {
        var waNumber = channel === "whatsapp-au" ? "61452483785" : "923241016136";
        window.open("https://wa.me/" + waNumber + "?text=" + encodeURIComponent(text), "_blank", "noopener");
      } else {
        var service = svcSelect ? svcSelect.value : "";
        window.location.href = "mailto:tahasolutions9@gmail.com?subject=" +
          encodeURIComponent("Quote request — " + service) + "&body=" + encodeURIComponent(text);
      }
    }
    var cancelBtn = document.getElementById("quote-cancel");
    if (cancelBtn) {
      cancelBtn.addEventListener("click", function () {
        form.reset();
        var summary = document.getElementById("quote-summary");
        if (summary) summary.value = "";
        var status = document.getElementById("quote-copy-status");
        if (status) status.textContent = "";
        ["err-name", "err-email", "err-service", "err-desc"].forEach(function (id) { fieldError(id, false); });
        var result = document.getElementById("quote-result");
        if (result) result.hidden = true;
        var first = document.getElementById("q-name");
        if (first) first.focus();
      });
    }
    var waBtn = document.getElementById("quote-whatsapp");
    if (waBtn) waBtn.addEventListener("click", function () { sendEnquiry("whatsapp"); });
    var waAuBtn = document.getElementById("quote-whatsapp-au");
    if (waAuBtn) waAuBtn.addEventListener("click", function () { sendEnquiry("whatsapp-au"); });
    var emBtn = document.getElementById("quote-email");
    if (emBtn) emBtn.addEventListener("click", function () { sendEnquiry("email"); });
  }
  /* Service Array nodes filter the catalogue below */
  document.addEventListener("click", function (e) {
    var node = e.target.closest ? e.target.closest("[data-room-link]") : null;
    if (!node) return;
    var tab = document.getElementById("tab-" + node.getAttribute("data-room-link"));
    if (tab) tab.click();
  });
})();

/* Nav More dropdown: same behaviour as Services mega menu —
   opens on hover and stays while hovering, click pins it open,
   outside click or Escape closes it */
(function(){
  document.querySelectorAll(".nav-more").forEach(function(wrap){
    var btn = wrap.querySelector(".nav-more-btn");
    if(!btn) return;
    var pinned = false, timer = null;
    function setOpen(open){ wrap.classList.toggle("open", open); btn.setAttribute("aria-expanded", open ? "true" : "false"); if(open) document.dispatchEvent(new CustomEvent("ts-nav-open",{detail:wrap})); }
    function desktopHover(){ return window.innerWidth > 860 && window.matchMedia && window.matchMedia("(hover:hover)").matches; }
    document.addEventListener("ts-nav-open", function(e){ if(e.detail !== wrap && wrap.classList.contains("open")){ pinned = false; setOpen(false); } });
    wrap.addEventListener("mouseenter", function(){
      if(!desktopHover()) return;
      if(timer){ clearTimeout(timer); timer = null; }
      setOpen(true);
    });
    wrap.addEventListener("mouseleave", function(){
      if(!desktopHover() || pinned) return;
      timer = setTimeout(function(){ setOpen(false); }, 200);
    });
    btn.addEventListener("click", function(e){
      e.stopPropagation();
      if(window.innerWidth <= 860){ pinned = !wrap.classList.contains("open"); setOpen(pinned); if(!pinned) btn.blur(); return; }
      pinned = !pinned;
      setOpen(pinned || desktopHover());
    });
    document.addEventListener("click", function(e){
      if(!wrap.contains(e.target)){ pinned = false; setOpen(false); }
    });
    document.addEventListener("keydown", function(e){
      if(e.key === "Escape"){ pinned = false; setOpen(false); }
    });
  });
})();

/* Mobile hamburger: inject button, slide-down nav panel on all pages */
(function(){
  var bar=document.querySelector('.topbar'), nav=document.querySelector('.topnav');
  if(!bar||!nav) return;
  /* Static button in .topbar (2026-12-26). Never insert before .header-cta:
     it lives inside .door-switch, whose pill clipped the toggle on mobile. */
  var btn=bar.querySelector('.nav-toggle');
  if(!btn){
    btn=document.createElement('button');
    btn.type='button'; btn.className='nav-toggle';
    bar.appendChild(btn);
  }
  if(!nav.id) nav.id='main-nav';
  btn.setAttribute('aria-controls',nav.id);
  function paint(open){btn.setAttribute('aria-expanded',String(open));btn.setAttribute('aria-label',open?'Close menu':'Open menu');btn.innerHTML='<span aria-hidden="true">'+(open?'\u00d7':'\u2630')+'</span> '+(open?'Close':'Menu');}
  paint(false);
  function close(){bar.classList.remove('nav-open');paint(false);nav.querySelectorAll('.nav-services.open,.nav-more.open').forEach(function(w){w.classList.remove('open');var t=w.querySelector(':scope > a, :scope > button');if(t)t.setAttribute('aria-expanded','false');});}
  btn.addEventListener('click',function(e){e.stopPropagation();paint(bar.classList.toggle('nav-open'));});
  nav.addEventListener('click',function(e){if(e.target.closest&&e.target.closest('a')) close();});
  document.addEventListener('click',function(e){if(!bar.contains(e.target)) close();});
  document.addEventListener('keydown',function(e){if(e.key==='Escape') close();});
  window.addEventListener('resize',function(){if(window.innerWidth>860) close();});
})();

/* Premium polish 2026-12-23: reveal-on-scroll, back-to-top, mobile CTA bar.
   Self-contained; respects prefers-reduced-motion; no markup changes needed. */
(function () {
  "use strict";
  var reduced = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  /* Reveal on scroll */
  if (!reduced && "IntersectionObserver" in window) {
    var targets = document.querySelectorAll(
      ".section-head,.project-card,.info-card,.service,.array-node,.stack-group," +
      ".process li,.faq-item,.cw-card,.cw-teaser-card,.stat-strip,.premium-cta,.quote-form"
    );
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) {
          en.target.classList.add("is-visible"); io.unobserve(en.target);
          /* clear stagger delay so hover transitions stay instant */
          setTimeout(function () { en.target.style.transitionDelay = ""; }, 900);
        }
      });
    }, { threshold: 0.12, rootMargin: "0px 0px -6% 0px" });
    Array.prototype.forEach.call(targets, function (el, i) {
      el.classList.add("reveal");
      el.style.transitionDelay = Math.min((i % 4) * 70, 210) + "ms";
      io.observe(el);
    });
    /* Safety: never leave content hidden if observer stalls */
    setTimeout(function () {
      document.querySelectorAll(".reveal:not(.is-visible)").forEach(function (el) {
        var r = el.getBoundingClientRect();
        if (r.top < window.innerHeight) el.classList.add("is-visible");
      });
    }, 2500);
  }

  /* Back to top */
  var topBtn = document.createElement("button");
  topBtn.type = "button";
  topBtn.className = "back-to-top";
  topBtn.textContent = "↑";
  topBtn.setAttribute("aria-label", "Back to top");
  document.body.appendChild(topBtn);
  var ticking = false;
  function onScroll() {
    if (ticking) return;
    ticking = true;
    window.requestAnimationFrame(function () {
      topBtn.classList.toggle("show", window.scrollY > 600);
      ticking = false;
    });
  }
  window.addEventListener("scroll", onScroll, { passive: true });
  onScroll();
  topBtn.addEventListener("click", function () {
    window.scrollTo({ top: 0, behavior: reduced ? "auto" : "smooth" });
  });

  /* Sticky mobile CTA bar (WhatsApp + Get a Quote, dismissible per session) */
  var dismissed = false;
  try { dismissed = sessionStorage.getItem("ts-mobile-cta-dismissed") === "1"; } catch (e) {}
  if (!dismissed && !document.querySelector(".mobile-cta")) {
    var inSub = /\/services\//.test(window.location.pathname);
    var quoteHref = inSub ? "../contact.html" : "contact.html";
    var bar = document.createElement("div");
    bar.className = "mobile-cta";
    bar.setAttribute("role", "region");
    bar.setAttribute("aria-label", "Quick contact");
    bar.innerHTML =
      '<span class="mcta-wa-wrap">' +
        '<button type="button" class="mcta-wa" aria-haspopup="true" aria-expanded="false">WhatsApp ▾</button>' +
        '<span class="mcta-wa-menu" hidden>' +
          '<a href="https://wa.me/923241016136" target="_blank" rel="noopener">Pakistan<br>+92 324 1016136</a>' +
          '<a href="https://wa.me/61452483785" target="_blank" rel="noopener">Australia<br>+61 452 483 785</a>' +
        '</span>' +
      '</span>' +
      '<a class="mcta-quote" href="' + quoteHref + '">Get a Quote</a>' +
      '<button type="button" class="mcta-dismiss" aria-label="Dismiss quick contact bar">×</button>';
    document.body.appendChild(bar);
    document.body.classList.add("has-mobile-cta");
    var waToggle = bar.querySelector(".mcta-wa");
    var waMenu = bar.querySelector(".mcta-wa-menu");
    waToggle.addEventListener("click", function (e) {
      e.stopPropagation();
      var open = waMenu.hidden;
      waMenu.hidden = !open;
      waToggle.setAttribute("aria-expanded", String(open));
    });
    document.addEventListener("click", function (e) {
      if (!bar.contains(e.target)) { waMenu.hidden = true; waToggle.setAttribute("aria-expanded", "false"); }
    });
    bar.querySelector(".mcta-dismiss").addEventListener("click", function () {
      bar.remove();
      document.body.classList.remove("has-mobile-cta");
      try { sessionStorage.setItem("ts-mobile-cta-dismissed", "1"); } catch (e) {}
    });
  }
})();

/* Service orbit active node (spoke highlight is CSS :has) */
(function(){var nodes=document.querySelectorAll(".orbit-node");if(!nodes.length)return;function show(n){nodes.forEach(function(x){x.classList.toggle("active",x===n)});}
var orb=document.getElementById("service-orbit");if(orb)orb.addEventListener("mouseleave",function(){nodes.forEach(function(x){x.classList.remove("active")})});nodes.forEach(function(n){n.addEventListener("mouseenter",function(){show(n)});n.addEventListener("focus",function(){show(n)});n.addEventListener("click",function(){show(n)});});})();

/* Services mega dropdown: hover-stay like More dropdown — opens on hover,
   stays while mouse moves down into menu (bridge + close delay),
   click pins, second click goes to Services page, outside/Escape closes */
(function(){
 var wrap=document.querySelector(".nav-services");
 if(!wrap)return;
 var link=wrap.querySelector(":scope > a");
 if(!link)return;
 var pinned=false,timer=null;
 function setOpen(o){wrap.classList.toggle("open",o);link.setAttribute("aria-expanded",o?"true":"false");if(o)document.dispatchEvent(new CustomEvent("ts-nav-open",{detail:wrap}));}
 function desktop(){return window.innerWidth>860&&window.matchMedia&&window.matchMedia("(hover:hover)").matches;}
 document.addEventListener("ts-nav-open",function(e){if(e.detail!==wrap&&wrap.classList.contains("open")){pinned=false;setOpen(false);}});
 wrap.addEventListener("mouseenter",function(){if(!desktop())return;if(timer){clearTimeout(timer);timer=null;}setOpen(true);});
 wrap.addEventListener("mouseleave",function(){if(!desktop()||pinned)return;timer=setTimeout(function(){setOpen(false);},300);});
 link.addEventListener("click",function(e){
   if(window.innerWidth<=860){e.preventDefault();e.stopPropagation();pinned=!wrap.classList.contains("open");setOpen(pinned);if(!pinned)link.blur();}
   else if(!pinned){e.preventDefault();pinned=true;setOpen(true);}
 });
 document.addEventListener("click",function(e){if(!wrap.contains(e.target)){pinned=false;setOpen(false);}});
 document.addEventListener("keydown",function(e){if(e.key==="Escape"){pinned=false;setOpen(false);}});
})();

/* Past Work technology filter */
(function(){
 var btns=document.querySelectorAll(".pw-filter");
 if(!btns.length)return;
 var cards=document.querySelectorAll(".project-card[data-tech]");
 var count=document.querySelector(".pw-count");
 function apply(f){
   var shown=0;
   cards.forEach(function(c){var show=(f==="all"||c.getAttribute("data-tech")===f);c.classList.toggle("pw-hidden",!show);if(show)shown++;});
   btns.forEach(function(b){b.classList.toggle("active",b.getAttribute("data-filter")===f);});
   if(count)count.textContent=(f==="all"?"Showing all "+shown+" builds":"Showing "+shown+" build"+(shown===1?"":"s"));
 }
 btns.forEach(function(b){b.addEventListener("click",function(){apply(b.getAttribute("data-filter"));});});
 var q=new URLSearchParams(location.search).get("tech");
 if(q)apply(q);
})();
