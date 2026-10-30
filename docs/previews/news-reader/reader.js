'use strict';

const copy = {
  en: {
    skip: 'Skip to content', utility: 'Medical & surgical instruments', news: 'News',
    allNews: 'All announcements', announcement: 'Announcement', pageTitle: 'News & announcements',
    pageIntro: 'The latest from Rosa Medical. Stay informed, one announcement at a time.',
    preview: 'Design preview', sampleNote: 'Sample announcements for layout review. These are not published company updates.',
    browse: 'Browse announcements', sidebarHint: 'Choose another story without leaving this page.',
    footer: 'Rosa Medical · News & announcements', reading: 'Reading now', read: 'Read announcement',
    back: 'All announcements', share: 'Copy link', copied: 'Link copied', copyFailed: 'Copy the link from your address bar',
    next: 'Next announcement', downloads: 'Downloads', pdf: 'Sample document · PDF',
    downloadTitle: 'Sample announcement attachment', earlier: 'Earlier announcements',
    imageCaption: 'Illustrative image from the existing Rosa Medical media library.',
    announcements: 'Announcements', navigation: 'News navigation', opened: 'Announcement opened:',
    latest: 'Latest announcement', more: 'Continue reading',
  },
  ar: {
    skip: 'انتقل إلى المحتوى', utility: 'الأدوات الطبية والجراحية', news: 'الأخبار',
    allNews: 'جميع الإعلانات', announcement: 'إعلان', pageTitle: 'الأخبار والإعلانات',
    pageIntro: 'آخر أخبار روسا الطبية. تابع المستجدات واقرأ الإعلانات بسهولة.',
    preview: 'معاينة التصميم', sampleNote: 'إعلانات تجريبية لمراجعة التصميم، وليست أخبارًا منشورة للشركة.',
    browse: 'تصفح الإعلانات', sidebarHint: 'اختر إعلانًا آخر دون العودة إلى صفحة الأخبار.',
    footer: 'روسا الطبية · الأخبار والإعلانات', reading: 'تقرأ الآن', read: 'اقرأ الإعلان',
    back: 'جميع الإعلانات', share: 'نسخ الرابط', copied: 'تم نسخ الرابط', copyFailed: 'انسخ الرابط من شريط العنوان',
    next: 'الإعلان التالي', downloads: 'التنزيلات', pdf: 'مستند تجريبي · PDF',
    downloadTitle: 'مرفق إعلان تجريبي', earlier: 'إعلانات سابقة',
    imageCaption: 'صورة توضيحية من مكتبة صور روسا الطبية الحالية.',
    announcements: 'الإعلانات', navigation: 'التنقل في الأخبار', opened: 'تم فتح الإعلان:',
    latest: 'أحدث إعلان', more: 'متابعة القراءة',
  },
};

const stories = [
  {
    id: 'instrument-catalogues', date: '2026-10-20', image: 'instruments.jpg', download: true,
    en: {
      category: 'Catalogue updates', title: 'A closer look at our surgical instrument catalogues',
      intro: 'Explore instrument families, compare available references, and keep the details you need together before requesting a quotation.',
      imageAlt: 'A selection of surgical instruments arranged on a blue surgical drape',
      sections: [
        { p: 'A clear product reference is a useful starting point for an instrument enquiry. Our catalogue pages bring related instruments together, helping procurement teams review the available options before preparing their request.' },
        { h: 'Find the reference that fits your request', p: 'Start with the instrument family, then check the name and reference shown alongside each item. Where several configurations are available, include the option you need so that your enquiry is as specific as possible.' },
        { p: 'You can keep a catalogue beside your product selection while reviewing the details. If you are unsure which reference matches your requirement, share the information you have with the Rosa team rather than choosing an option at random.' },
        { h: 'Keep your enquiry in one place', p: 'When you are ready, bring your selected references, quantities, and any additional notes together in a quotation request. The team can use those details to continue the conversation with you.' },
      ],
    },
    ar: {
      category: 'مستجدات الكتالوجات', title: 'نظرة أقرب على كتالوجات الأدوات الجراحية',
      intro: 'تصفح عائلات الأدوات، وقارن الأرقام المرجعية المتاحة، واجمع التفاصيل التي تحتاج إليها قبل طلب عرض سعر.',
      imageAlt: 'مجموعة من الأدوات الجراحية مرتبة على غطاء جراحي أزرق',
      sections: [
        { p: 'يُعد الرقم المرجعي الواضح بداية مفيدة للاستفسار عن الأدوات. تجمع صفحات الكتالوج الأدوات المتشابهة معًا لمساعدة فرق المشتريات على مراجعة الخيارات المتاحة قبل إعداد الطلب.' },
        { h: 'ابحث عن المرجع المناسب لطلبك', p: 'ابدأ بعائلة الأداة، ثم راجع الاسم والرقم المرجعي المعروضين بجانب كل منتج. وعند توفر عدة خيارات، حدد الخيار المطلوب ليكون استفسارك واضحًا قدر الإمكان.' },
        { p: 'يمكنك الاحتفاظ بالكتالوج بجانب قائمة المنتجات أثناء مراجعة التفاصيل. وإذا لم تكن متأكدًا من المرجع المناسب، شارك المعلومات المتوفرة لديك مع فريق روسا بدلًا من اختيار أحد الخيارات عشوائيًا.' },
        { h: 'اجمع تفاصيل استفسارك في مكان واحد', p: 'عندما تكون جاهزًا، أضف المراجع والكميات والملاحظات الإضافية إلى طلب عرض السعر. تساعد هذه التفاصيل الفريق على متابعة التواصل معك.' },
      ],
    },
  },
  {
    id: 'preparing-an-instrument-enquiry', date: '2026-10-15', image: 'procurement.jpg', download: false,
    en: {
      category: 'Procurement support', title: 'Preparing an instrument enquiry: the details that help',
      intro: 'A practical guide to bringing product references, configurations, and quantities into one clear request.',
      imageAlt: 'A healthcare procurement discussion with a tablet and documents',
      sections: [
        { p: 'An instrument request often starts with a short list, a catalogue page, or a reference shared by a colleague. Taking a moment to organize that information can make the next conversation more useful for everyone involved.' },
        { h: 'Start with the product family', p: 'Group related instruments together before checking individual references. This makes it easier to compare the available options and identify where a requirement still needs clarification.' },
        { p: 'An instrument name on its own may not describe every detail. A family can contain several lengths, profiles, or working-end options. Keep the catalogue reference with the product name so those details remain connected.' },
        { h: 'Check the available configuration', p: 'Where a product offers configurations, review the available choices before adding it to your request. Record the precise option you need and avoid assuming that a representative image describes every configuration.' },
        { list: ['Include the catalogue or product reference.', 'Select the required configuration where applicable.', 'Add the quantity for each selected item.', 'Use the notes field for points that need clarification.'] },
        { h: 'Review quantities before sending', p: 'Check the quantity beside each line and remove any item you no longer need. If several colleagues have contributed to the request, a final review can help catch duplicates before submission.' },
        { p: 'The quotation request is a starting point for discussion. It should describe the requirement clearly, without relying on an image alone or treating an unconfirmed option as an agreed specification.' },
        { h: 'Keep useful notes concise', p: 'If you have a catalogue page, a reference from an earlier enquiry, or a question about an available option, mention it alongside the relevant item. Specific notes help the team understand which part of the request needs attention.' },
        { h: 'Send a request you can refer back to', p: 'Before sending, check your contact details and read through the complete selection. Keep a copy of your references so you can use the same details when the Rosa team follows up.' },
      ],
    },
    ar: {
      category: 'دعم المشتريات', title: 'إعداد استفسار عن الأدوات: التفاصيل التي تساعد',
      intro: 'دليل عملي لجمع مراجع المنتجات وخياراتها وكمياتها في طلب واحد واضح.',
      imageAlt: 'مناقشة حول المشتريات الطبية باستخدام جهاز لوحي ومستندات',
      sections: [
        { p: 'قد يبدأ طلب الأدوات بقائمة قصيرة أو صفحة من كتالوج أو مرجع شاركه أحد الزملاء. يساعد تنظيم هذه المعلومات على جعل التواصل التالي أكثر فائدة لجميع الأطراف.' },
        { h: 'ابدأ بعائلة المنتج', p: 'اجمع الأدوات المتشابهة قبل مراجعة المراجع الفردية. يسهل ذلك مقارنة الخيارات المتاحة وتحديد التفاصيل التي لا تزال بحاجة إلى توضيح.' },
        { p: 'قد لا يصف اسم الأداة وحده جميع تفاصيلها. فقد تتضمن العائلة أطوالًا أو أشكالًا أو نهايات عمل مختلفة. احتفظ بمرجع الكتالوج إلى جانب اسم المنتج لتبقى هذه المعلومات مترابطة.' },
        { h: 'راجع الخيارات المتاحة', p: 'إذا كان المنتج يوفر عدة خيارات، فراجعها قبل إضافته إلى الطلب. سجل الخيار المحدد الذي تحتاج إليه، ولا تفترض أن الصورة التوضيحية تصف جميع الخيارات.' },
        { list: ['أضف مرجع الكتالوج أو المنتج.', 'حدد الخيار المطلوب عند توفره.', 'أدخل الكمية المطلوبة لكل عنصر.', 'استخدم حقل الملاحظات للنقاط التي تحتاج إلى توضيح.'] },
        { h: 'راجع الكميات قبل الإرسال', p: 'تحقق من الكمية في كل سطر، واحذف العناصر التي لم تعد بحاجة إليها. وإذا شارك عدة زملاء في إعداد الطلب، فقد تساعد المراجعة النهائية على اكتشاف التكرار قبل الإرسال.' },
        { p: 'يُعد طلب عرض السعر بداية للتواصل. وينبغي أن يوضح الاحتياج دون الاعتماد على الصورة وحدها أو اعتبار أحد الخيارات غير المؤكدة مواصفة متفقًا عليها.' },
        { h: 'اجعل الملاحظات المفيدة مختصرة', p: 'إذا كانت لديك صفحة كتالوج أو مرجع من استفسار سابق أو سؤال عن أحد الخيارات، فاذكره إلى جانب العنصر المعني. تساعد الملاحظات المحددة الفريق على فهم النقطة التي تحتاج إلى اهتمام.' },
        { h: 'أرسل طلبًا يمكنك الرجوع إليه', p: 'قبل الإرسال، راجع بيانات الاتصال والاختيارات كاملة. احتفظ بنسخة من المراجع لاستخدام التفاصيل نفسها عند متابعة التواصل مع فريق روسا.' },
      ],
    },
  },
  {
    id: 'catalogue-resources', date: '2026-10-08', image: null, download: true,
    en: {
      category: 'Resources', title: 'Keep catalogue references close at hand',
      intro: 'Downloadable documents give your team another way to review references alongside an instrument enquiry.',
      sections: [
        { p: 'A useful announcement does not always need a photograph. This sample shows a short update with an attachment, keeping the text and download easy to find without leaving an empty image frame.' },
        { h: 'Review a document alongside your selection', p: 'When an announcement includes a supporting document, it appears beneath the article. The sample attachment below demonstrates that interaction; it is a preview document rather than a product catalogue.' },
      ],
    },
    ar: {
      category: 'الموارد', title: 'احتفظ بمراجع الكتالوج في متناول يدك',
      intro: 'تتيح المستندات القابلة للتنزيل لفريقك طريقة إضافية لمراجعة المراجع إلى جانب استفسار الأدوات.',
      sections: [
        { p: 'لا يحتاج كل إعلان مفيد إلى صورة. يوضح هذا المثال تحديثًا قصيرًا مع مرفق، بحيث يسهل العثور على النص ورابط التنزيل دون ترك مساحة فارغة للصورة.' },
        { h: 'راجع المستند إلى جانب اختياراتك', p: 'عندما يتضمن الإعلان مستندًا داعمًا، يظهر أسفل المقال. يوضح المرفق التجريبي أدناه طريقة التنزيل؛ وهو مستند للمعاينة وليس كتالوج منتجات.' },
      ],
    },
  },
  {
    id: 'contacting-the-team', date: '2026-10-01', image: null, download: false,
    en: {
      category: 'Service notes', title: 'A clearer conversation with the Rosa team',
      intro: 'Bring your product questions and available references together before you get in touch.',
      sections: [
        { p: 'Whether you are checking a catalogue reference or asking about a particular instrument configuration, include the details you already have. A clear question gives the team a better starting point for the conversation.' },
        { p: 'For a product enquiry, share the relevant family, reference, and quantity where available. For a general question, explain what you would like to clarify and how the team can contact you.' },
      ],
    },
    ar: {
      category: 'ملاحظات الخدمة', title: 'تواصل أوضح مع فريق روسا',
      intro: 'اجمع أسئلتك عن المنتجات والمراجع المتاحة قبل التواصل معنا.',
      sections: [
        { p: 'سواء كنت تراجع مرجعًا في الكتالوج أو تستفسر عن أحد خيارات الأدوات، أضف التفاصيل المتوفرة لديك. يمنح السؤال الواضح الفريق نقطة بداية أفضل للتواصل.' },
        { p: 'في استفسارات المنتجات، شارك العائلة والمرجع والكمية عند توفرها. وللأسئلة العامة، وضح ما ترغب في معرفته وكيف يمكن للفريق التواصل معك.' },
      ],
    },
  },
  {
    id: 'reviewing-product-references', date: '2026-09-24', image: 'instruments.jpg', download: false,
    en: {
      category: 'Product information', title: 'Small details, clearer product references',
      intro: 'Why the reference beside an instrument matters as much as its name or photograph.',
      imageAlt: 'Surgical instruments with different handle and working-end shapes',
      sections: [
        { p: 'Related instruments can look similar while offering different configurations. A catalogue reference helps distinguish the exact option being discussed and keeps the request connected to the available product information.' },
        { h: 'Use images and references together', p: 'An image is a helpful visual guide, but it does not replace the listed details. Review the product name, reference, and configuration together before making your selection.' },
        { p: 'If a picture is marked as a reference image, treat it as illustrative. Include any question about the exact option in your request so it can be clarified during the quotation conversation.' },
      ],
    },
    ar: {
      category: 'معلومات المنتجات', title: 'تفاصيل صغيرة ومراجع منتجات أوضح',
      intro: 'لماذا يُعد المرجع بجانب الأداة مهمًا بقدر أهمية اسمها أو صورتها؟',
      imageAlt: 'أدوات جراحية ذات مقابض ونهايات عمل مختلفة',
      sections: [
        { p: 'قد تبدو الأدوات المتشابهة متقاربة في الشكل رغم اختلاف خياراتها. يساعد مرجع الكتالوج على تحديد الخيار المقصود وربط الطلب بمعلومات المنتج المتاحة.' },
        { h: 'استخدم الصورة والمرجع معًا', p: 'تُعد الصورة دليلًا بصريًا مفيدًا، لكنها لا تحل محل التفاصيل المدرجة. راجع اسم المنتج ومرجعه وخياراته معًا قبل الاختيار.' },
        { p: 'إذا كانت الصورة موسومة بأنها صورة توضيحية، فتعامل معها على هذا الأساس. أضف أي سؤال عن الخيار المحدد إلى طلبك ليتم توضيحه أثناء التواصل بشأن عرض السعر.' },
      ],
    },
  },
];

const $ = (selector) => document.querySelector(selector);
const arrow = '<svg class="directional" aria-hidden="true" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>';
const backArrow = '<svg class="directional" aria-hidden="true" viewBox="0 0 24 24"><path d="M19 12H5m6-6-6 6 6 6"/></svg>';
const linkIcon = '<svg aria-hidden="true" viewBox="0 0 24 24"><path d="m10 13 4-4m-6 6-1 1a4 4 0 0 1-6-6l4-4a4 4 0 0 1 6 0m2 2 1-1a4 4 0 0 1 6 6l-4 4a4 4 0 0 1-6 0"/></svg>';
const escapeHtml = (value) => String(value).replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char]);
let state = { lang: 'en', story: stories[0].id, view: 'reader' };
let shareReset;

function getState() {
  const params = new URLSearchParams(location.search);
  const requested = params.get('story');
  return {
    lang: params.get('lang') === 'ar' ? 'ar' : 'en',
    story: stories.some((story) => story.id === requested) ? requested : stories[0].id,
    view: params.get('view') === 'overview' ? 'overview' : 'reader',
  };
}

function href(story, view = 'reader') {
  return `?${new URLSearchParams({ lang: state.lang, ...(view === 'reader' ? { story } : { view }) })}`;
}

function dateLabel(value) {
  return new Intl.DateTimeFormat(state.lang === 'ar' ? 'ar-SA-u-ca-gregory' : 'en-GB', {
    day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC',
  }).format(new Date(`${value}T12:00:00Z`));
}

function meta(story) {
  return `<div class="article-meta"><span class="category">${escapeHtml(story[state.lang].category)}</span><span class="meta-separator" aria-hidden="true"></span><time datetime="${story.date}">${dateLabel(story.date)}</time></div>`;
}

function renderArticle(story) {
  const t = copy[state.lang];
  const localized = story[state.lang];
  const index = stories.indexOf(story);
  const next = stories[(index + 1) % stories.length];
  const sections = localized.sections.map((section) => `${section.h ? `<h3>${escapeHtml(section.h)}</h3>` : ''}${section.p ? `<p>${escapeHtml(section.p)}</p>` : ''}${section.list ? `<ul>${section.list.map((item) => `<li>${escapeHtml(item)}</li>`).join('')}</ul>` : ''}`).join('');
  $('#article').innerHTML = `
    ${meta(story)}
    <h2 id="article-title" tabindex="-1">${escapeHtml(localized.title)}</h2>
    <p class="article-intro">${escapeHtml(localized.intro)}</p>
    ${story.image ? `<figure class="article-figure"><img src="assets/${story.image}" width="1200" height="630" alt="${escapeHtml(localized.imageAlt)}"><figcaption>${t.imageCaption}</figcaption></figure>` : ''}
    <div class="article-body">${sections}</div>
    ${story.download ? `<section class="downloads" aria-labelledby="downloads-title"><h3 id="downloads-title">${t.downloads}</h3><a class="download-link" href="assets/sample-announcement.pdf" download="rosa-preview-announcement.pdf"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M14 3H5v18h14V8zm0 0v6h5M8 13h8m-8 4h5"/></svg><span><strong>${t.downloadTitle}</strong><small>${t.pdf}</small></span><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5"/></svg></a></section>` : ''}
    <div class="article-bottom"><a class="text-link" href="${href('', 'overview')}" data-overview>${backArrow}<span>${t.back}</span></a><button class="share-button" type="button" id="share-link">${linkIcon}<span>${t.share}</span></button></div>
    <a class="next-story" href="${href(next.id)}" data-story="${next.id}"><span><small>${index === stories.length - 1 ? t.latest : t.next}</small><strong>${escapeHtml(next[state.lang].title)}</strong></span>${arrow}</a>`;
}

function renderList() {
  const t = copy[state.lang];
  $('#announcement-list').innerHTML = stories.map((story) => {
    const selected = story.id === state.story;
    return `<a class="story-link" href="${href(story.id)}" data-story="${story.id}" ${selected ? 'aria-current="page"' : ''}><span class="story-date"><time datetime="${story.date}">${dateLabel(story.date)}</time>${selected ? `<span class="reading-label">${t.reading}</span>` : ''}</span><span class="story-title">${escapeHtml(story[state.lang].title)}</span></a>`;
  }).join('');
}

function renderOverview() {
  const t = copy[state.lang];
  const first = stories[0];
  const featured = first[state.lang];
  $('#overview').innerHTML = `<div class="overview-feature"><a href="${href(first.id)}" data-story="${first.id}" tabindex="-1" aria-hidden="true"><img src="assets/${first.image}" alt="" width="650" height="450"></a><div>${meta(first)}<h2><a href="${href(first.id)}" data-story="${first.id}">${escapeHtml(featured.title)}</a></h2><p>${escapeHtml(featured.intro)}</p><a class="text-link" href="${href(first.id)}" data-story="${first.id}">${t.read}${arrow}</a></div></div><h2>${t.earlier}</h2><div class="overview-grid">${stories.slice(1).map((story) => `<article class="overview-item">${meta(story)}<h3><a href="${href(story.id)}" data-story="${story.id}">${escapeHtml(story[state.lang].title)}</a></h3><p>${escapeHtml(story[state.lang].intro)}</p><a class="text-link" href="${href(story.id)}" data-story="${story.id}">${t.read}${arrow}</a></article>`).join('')}</div>`;
}

function closeBrowse() {
  $('.news-sidebar').classList.remove('is-open');
  $('#browse-toggle').setAttribute('aria-expanded', 'false');
}

function render({ focus = false } = {}) {
  clearTimeout(shareReset);
  const t = copy[state.lang];
  const story = stories.find((item) => item.id === state.story);
  const overview = state.view === 'overview';
  document.documentElement.lang = state.lang;
  document.documentElement.dir = state.lang === 'ar' ? 'rtl' : 'ltr';
  document.title = `${overview ? t.pageTitle : story[state.lang].title} | ${state.lang === 'ar' ? 'روسا الطبية — معاينة' : 'Rosa Medical — Preview'}`;
  document.querySelectorAll('[data-copy]').forEach((element) => { element.textContent = t[element.dataset.copy]; });
  document.querySelectorAll('[data-overview]').forEach((element) => { element.href = href('', 'overview'); });
  $('.brand').setAttribute('aria-label', state.lang === 'ar' ? 'روسا الطبية — جميع الإعلانات' : 'Rosa Medical — All announcements');
  $('.brand img').alt = state.lang === 'ar' ? 'روسا الطبية' : 'Rosa Medical';
  $('[data-nav]').setAttribute('aria-label', t.navigation);
  $('[data-list-nav]').setAttribute('aria-label', t.announcements);
  $('#overview').setAttribute('aria-label', t.allNews);
  $('#breadcrumb-current').textContent = overview ? t.allNews : t.announcement;
  $('#mobile-selected').textContent = story[state.lang].title;
  $('#story-count').textContent = new Intl.NumberFormat(state.lang).format(stories.length);
  $('#language').innerHTML = `${state.lang === 'en' ? 'العربية' : 'English'} <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 5h12M10 3v2M6 5c0 6 5 10 9 11M14 5c0 6-5 10-10 12m11-5 4-1 3 9m-7-3h6"/></svg>`;
  $('#language').lang = state.lang === 'en' ? 'ar' : 'en';
  $('#language').setAttribute('aria-label', state.lang === 'en' ? 'Switch to Arabic' : 'Switch to English');
  $('#reader').hidden = overview;
  $('#overview').hidden = !overview;
  renderList();
  renderArticle(story);
  renderOverview();
  closeBrowse();
  if (focus) {
    const target = overview ? $('#main') : $('#article-title');
    target.focus({ preventScroll: true });
    if (!overview) {
      $('#article').classList.remove('is-switching');
      void $('#article').offsetWidth;
      $('#article').classList.add('is-switching');
    }
    if (overview || matchMedia('(max-width: 800px)').matches || $('#article').getBoundingClientRect().top < 0) {
      (overview ? $('#main') : $('#article')).scrollIntoView({ block: 'start', behavior: 'instant' });
    }
    $('#status').textContent = overview ? t.allNews : `${t.opened} ${story[state.lang].title}`;
  }
}

function navigate(next) {
  state = { ...state, ...next };
  const params = new URLSearchParams({ lang: state.lang, story: state.story, view: state.view });
  history.pushState(null, '', `${location.pathname}?${params}`);
  render({ focus: true });
}

document.addEventListener('click', async (event) => {
  const anchor = event.target.closest('a[data-story], a[data-overview]');
  if (anchor && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey && event.button === 0) {
    event.preventDefault();
    navigate(anchor.hasAttribute('data-overview') ? { view: 'overview' } : { story: anchor.dataset.story, view: 'reader' });
    return;
  }
  if (event.target.closest('#language')) {
    navigate({ lang: state.lang === 'en' ? 'ar' : 'en' });
    $('#language').focus({ preventScroll: true });
  }
  if (event.target.closest('#browse-toggle')) {
    const open = $('.news-sidebar').classList.toggle('is-open');
    $('#browse-toggle').setAttribute('aria-expanded', String(open));
  }
  if (event.target.closest('#share-link')) {
    const button = $('#share-link');
    const label = button.querySelector('span');
    const lang = state.lang;
    try {
      if (!navigator.clipboard?.writeText) throw new Error('Clipboard unavailable');
      await navigator.clipboard.writeText(location.href);
      if (button.isConnected) label.textContent = copy[lang].copied;
      $('#status').textContent = copy[lang].copied;
    } catch {
      if (button.isConnected) label.textContent = copy[lang].copyFailed;
      $('#status').textContent = copy[lang].copyFailed;
    }
    shareReset = setTimeout(() => { if (button.isConnected) label.textContent = copy[lang].share; }, 5000);
  }
});

document.addEventListener('keydown', (event) => {
  if (event.key === 'Escape' && $('.news-sidebar').classList.contains('is-open')) {
    closeBrowse();
    $('#browse-toggle').focus();
  }
});

window.addEventListener('popstate', () => {
  state = getState();
  render({ focus: true });
});

state = getState();
render();
