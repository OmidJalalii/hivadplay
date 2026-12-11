<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}"><meta name="theme-color" content="#101218">
<meta name="robots" content="noindex,nofollow"><meta name="description" content="هیواد پلی؛ مسیر آشنایی با صنعت بازی، یادگیری و مشارکت آگاهانه در ساخت بازی.">
<title>هیواد پلی | در خلق بازی سهیم باش</title><link rel="icon" href="/hivad-mark.png" type="image/png">
@vite('resources/js/landing.js')
</head>
<body class="landing">
<a class="lp-skip" href="#main">رفتن به محتوا</a>
<header class="lp-header"><div class="lp-container lp-nav"><a href="/" class="lp-brand"><img src="/hivad-mark.png" alt="" width="42" height="42"><div><b dir="ltr">HIVAD<span> PLAY</span></b><small>جامعه سازندگان بازی</small></div></a><nav aria-label="منوی معرفی"><a href="#worlds">دنیای بازی‌ها</a><a href="#journey">مسیر همراهی</a><a href="#membership">عضویت</a><a href="#faq">سوالات</a></nav><a href="/login" class="lp-button lp-outline">ورود اعضا <span aria-hidden="true">↖</span></a></div></header>
<main id="main">
<section class="lp-container lp-hero">
<div class="lp-hero-copy"><div class="lp-eyebrow"><span></span> از ایده تا خلق یک بازی</div><h1>فقط بازی نکن.<br><em>در خلقش سهیم باش.</em></h1><p>در هیواد پلی با ساخت بازی آشنا شو، به ایده‌های منتخب رأی بده و مسیر بازی را از اولین طرح تا انتشار دنبال کن.</p><div class="lp-ctas"><a href="#worlds" class="lp-button lp-gold">شروع مأموریت <span aria-hidden="true">←</span></a><a href="#journey" class="lp-button lp-outline">چطور کار می‌کند؟</a></div><small class="lp-risk">عضویت یا مشارکت، تضمین بازده مالی یا مالکیت حقوقی نیست.</small></div>
<div class="lp-hero-art">
  <div class="lp-art-main"><img src="/play-art/portal.webp" alt="کاوشگر زردپوش روبه‌روی دروازهٔ شهر شناور" width="1536" height="1024" fetchpriority="high"></div>
  <div class="sparks" aria-hidden="true"></div>
</div>
</section>
<section id="worlds" class="lp-container lp-section">
<div class="lp-section-head">
 <div><div class="lp-eyebrow" dir="ltr">MISSION 01</div><h2>کدام دنیا را می‌سازی؟</h2></div>
 <p>یک سبک را انتخاب کن و برای بازی تصمیم بگیر. این تمرین نمایشی است و رأی واقعی ثبت نمی‌شود.</p>
</div>
<div class="lp-three lp-worlds">
 <article><img src="/play-art/light.webp" alt="" width="1254" height="412" loading="lazy"><div>
 <small>PUZZLE</small><h3><button type="button" aria-pressed="false" aria-controls="challenge" data-world="light">معمای نور</button></h3>
 </div></article>
 <article><img src="/play-art/ludo.webp" alt="" width="1254" height="412" loading="lazy"><div>
 <small>BOARD GAME</small><h3><button type="button" aria-pressed="false" aria-controls="challenge" data-world="ludo">رقابت رومیزی</button></h3>
 </div></article>
 <article><img src="/play-art/island.webp" alt="" width="1254" height="412" loading="lazy"><div>
 <small>ADVENTURE</small><h3><button type="button" aria-pressed="false" aria-controls="challenge" data-world="island">جزیرهٔ ناشناخته</button></h3>
 </div></article>
</div>
<div id="challenge" hidden>
 <div><small id="mission-step"></small><h3 id="decision" tabindex="-1"></h3></div>
 <div id="answers"></div>
</div>
</section>
<section id="journey" class="lp-container lp-section"><div class="lp-section-head"><div><div class="lp-eyebrow">THE JOURNEY</div><h2>مسیر تو، قدم به قدم</h2></div><p>پیش از هر تصمیم، فرصت آشنایی با صنعت و قواعد مشارکت را داری.</p></div><div class="lp-three"><article class="lp-step"><i aria-hidden="true" class="hp-step-art" data-art="build"></i><span>۰۱</span><h3>یاد بگیر</h3><p>در آکادمی با صنعت بازی، ریسک‌ها و شرایط ورود آشنا شو.</p></article><article class="lp-step"><i aria-hidden="true" class="hp-step-art" data-art="game"></i><span>۰۲</span><h3>کشف کن</h3><p>پس از احراز شرایط، فرصت‌های مجاز و اطلاعات قابل ارائه هر بازی را بررسی کن.</p></article><article class="lp-step"><i aria-hidden="true" class="hp-step-art" data-art="people"></i><span>۰۳</span><h3>همراه شو</h3><p>در چارچوب توافق و مجوزهای عضویت، روند ساخت و گزارش تیم را دنبال کن.</p></article></div></section>
<section id="membership" class="lp-container lp-section"><div class="lp-section-head"><div><div class="lp-eyebrow">YOUR PATH</div><h2>مسیر مناسب خودت را پیدا کن</h2></div><p>جزئیات و تعرفه معتبر پس از ورود یا مشاوره ارائه می‌شود. دسترسی به بازار منوط به احراز شرایط است.</p></div><div class="lp-three lp-paths"><article><span class="lp-path-icon">◇</span><h3>مسیر آموزش</h3><p>برای کسی که می‌خواهد صنعت بازی و فرصت‌های آن را بهتر بشناسد.</p><a href="#interest" data-interest="learning">آشنایی با آموزش ←</a></article><article class="lp-path-feature"><span class="lp-path-icon">✦</span><h3>آموزش و همراهی</h3><p>برای کسانی که پس از یادگیری و ارزیابی، می‌خواهند جامعه سازندگان را تجربه کنند.</p><a href="#interest" data-interest="community">آشنایی با عضویت ←</a></article><article><span class="lp-path-icon">◈</span><h3>مسیر اعضای آماده</h3><p>برای علاقه‌مندانی که پیش‌زمینه دارند و می‌خواهند شرایط احراز صلاحیت را بررسی کنند.</p><a href="#interest" data-interest="explore">بررسی شرایط ←</a></article></div></section>
<section id="interest" class="lp-container lp-section"><div class="lp-contact"><div><div class="lp-eyebrow">LET'S TALK</div><h2>نقطه شروع، یک گفتگوست.</h2><p>شماره تماس را برای درخواست آشنایی با هیواد پلی ثبت کن. ثبت درخواست، خرید پکیج یا عضویت نیست.</p><small>نسخه نمایشی: فقط شماره آزمایشی وارد کنید. تماس یا پیامک واقعی ارسال نمی‌شود.</small></div><form id="interest-form" class="lp-form"><label for="interest-mobile">شماره موبایل</label><input id="interest-mobile" name="mobile" inputmode="tel" autocomplete="tel" dir="ltr" maxlength="32" placeholder="09xxxxxxxxx" required><label class="lp-consent"><input type="checkbox" name="consent" required> <span>با ثبت شماره برای پیگیری همین درخواست و بررسی آن توسط مدیریت موافقم.</span></label><input type="hidden" name="interest" value="explore"><p id="interest-path" class="lp-selected" aria-live="polite">درخواست آشنایی عمومی</p><button class="lp-button lp-gold" type="submit">ثبت علاقه‌مندی ←</button><p id="interest-status" role="status" aria-live="polite"></p><small>بدون شماره و رضایت، درخواست ثبت نمی‌شود. شماره برای دیگر اعضا قابل مشاهده نیست؛ حذف درخواست از طریق مدیریت امکان‌پذیر است.</small><noscript>برای ثبت درخواست جاوااسکریپت را فعال کنید.</noscript></form></div></section>
<section id="faq" class="lp-container lp-section lp-faq"><div><div class="lp-eyebrow">FAQ</div><h2>پیش از شروع بدان</h2></div><div><details><summary>آیا ثبت شماره به معنی عضویت است؟</summary><p>خیر. فقط درخواست آشنایی ثبت می‌شود. خرید و تأیید صلاحیت فرایند جداگانه دارند.</p></details><details><summary>آیا درآمد بازی تضمین شده است؟</summary><p>خیر. ساخت و انتشار بازی ریسک دارد. این نسخه فقط برای نمایش سامانه است و پرداخت واقعی فعال نیست.</p></details><details><summary>چطور اطلاعات پروژه‌ها را بررسی کنم؟</summary><p>اطلاعات قابل ارائه پس از ورود و احراز صلاحیت، متناسب با سطح دسترسی نمایش داده می‌شود.</p></details><details><summary>آیا می‌توانم درخواست آشنایی را لغو کنم؟</summary><p>بله. از مدیریت بخواهید شماره ثبت‌شده را حذف کند.</p></details></div></section>
</main>
<footer class="lp-footer"><div class="lp-container"><div><b>هیواد پلی</b><p>آینده‌پردازان هیواد · نوآوری در مسیر آینده</p></div><div><a href="/login">ورود اعضا</a><span>نسخه نمایشی، پیش از انتشار عمومی</span></div></div></footer>
</body></html>
