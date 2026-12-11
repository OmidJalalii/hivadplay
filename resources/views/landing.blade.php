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
<header class="lp-header"><div class="lp-container lp-nav"><a href="/" class="lp-brand"><img src="/hivad-mark.png" alt="" width="42" height="42"><div><b dir="ltr">HIVAD<span> PLAY</span></b><small>جامعه سازندگان بازی</small></div></a><nav aria-label="منوی معرفی"><a href="#worlds">نمونهٔ رأی‌گیری</a><a href="#journey">مسیر همراهی</a><a href="#membership">عضویت</a><a href="#faq">سوالات</a></nav><a href="/login" class="lp-button lp-outline">ورود اعضا <span aria-hidden="true">↖</span></a></div></header>
<main id="main">
<section class="lp-container lp-hero">
<div class="lp-hero-copy"><div class="lp-eyebrow"><span></span> هیواد پلی  ·  از ایده تا انتشار</div><h1>فقط بازی نکن.<br><em>در خلقش سهیم باش.</em></h1><p>در هیواد پلی با ساخت بازی آشنا شو، به ایده‌های منتخب رأی بده و مسیر بازی را از اولین طرح تا انتشار دنبال کن.</p><div class="lp-ctas"><a href="#worlds" class="lp-button lp-gold">رأی‌گیری را امتحان کن <span aria-hidden="true">←</span></a><a href="#journey" class="lp-button lp-outline">چطور کار می‌کند؟</a></div><small class="lp-risk">عضویت یا مشارکت، تضمین بازده مالی یا مالکیت حقوقی نیست.</small></div>
<div class="lp-hero-art">
  <div class="lp-art-main"><img src="/play-art/hivad.webp" alt="شخصیت رسمی هیواد با مکعب نورانی" width="900" height="1125" fetchpriority="high"></div>
  <div class="sparks" aria-hidden="true"></div>
</div>
</section>
<section id="worlds" class="lp-container lp-section">
<div class="lp-section-head">
 <div><div class="lp-eyebrow">رأی‌گیری آزمایشی</div><h2>رأی تو چه چیزی را در بازی تغییر می‌دهد؟</h2></div>
 <p>در هیواد پلی، اعضای هر پروژه بین پیشنهادهای تیم سازنده رأی می‌دهند. اینجا می‌توانی یک نمونه را امتحان کنی. رأی واقعی ثبت نمی‌شود.</p>
</div>
<p class="vote-prompt"><b>۱</b> یک بازی را انتخاب کن</p>
<div class="lp-three lp-worlds">
 <article><img src="/play-art/light.webp" alt="" width="1254" height="412" loading="lazy"><div>
 <small>طراحی معما</small><h3><button type="button" aria-pressed="false" aria-controls="challenge" data-world="light">معمای نور</button></h3>
 </div></article>
 <article><img src="/play-art/ludo.webp" alt="" width="1254" height="412" loading="lazy"><div>
 <small>قوانین بازی</small><h3><button type="button" aria-pressed="false" aria-controls="challenge" data-world="ludo">رقابت رومیزی</button></h3>
 </div></article>
 <article><img src="/play-art/island.webp" alt="" width="1254" height="412" loading="lazy"><div>
 <small>طراحی داستان</small><h3><button type="button" aria-pressed="false" aria-controls="challenge" data-world="island">جزیرهٔ ناشناخته</button></h3>
 </div></article>
</div>
<div id="challenge" hidden>
 <div class="vote-copy"><small id="mission-step"></small><h3 id="decision" tabindex="-1" aria-describedby="mission-step vote-effect"></h3><p id="vote-effect" hidden></p></div>
 <div id="answers"></div>
</div>
</section>
<section id="journey" class="lp-container lp-section">
 <div class="lp-section-head">
  <div><div class="lp-eyebrow" dir="ltr">WORLD MAP</div><h2>از آکادمی تا <em>استودیوی بازی</em></h2></div>
  <p>هر جزیره را انتخاب کن تا ببینی در آن بخش چه کاری انجام می‌دهی.</p>
 </div>
 <div class="islands">
  <img src="/play-art/journey.webp" alt="" width="1983" height="793" loading="lazy">
  <button type="button" class="lp-step" aria-pressed="true" aria-controls="checkpoint"><span><b>۰۱</b> آکادمی</span></button>
  <button type="button" class="lp-step" aria-pressed="false" aria-controls="checkpoint"><span><b>۰۲</b> رصدخانه</span></button>
  <button type="button" class="lp-step" aria-pressed="false" aria-controls="checkpoint"><span><b>۰۳</b> استودیو</span></button>
 </div>
 <div id="checkpoint">
  <div aria-live="polite">
   <div><h3>اول، قواعد بازی را یاد بگیر</h3><p>با یک نمونه بازی، هزینهٔ ساخت، راه‌های درآمد و ریسک‌های انتشار را بررسی می‌کنی. بعد نوبت ارزیابی آموخته‌هاست.</p></div>
   <div hidden><h3>ایده‌ها را کنار هم بگذار</h3><p>بعد از تأیید دسترسی، زمان ساخت و ظرفیت هر ایده را می‌بینی و دربارهٔ گزینه‌های پیشنهادی با اعضا گفتگو می‌کنی.</p></div>
   <div hidden><h3>در تصمیم‌های ساخت سهیم شو</h3><p>طبق شرایط هر پروژه، بین گزینه‌های تیم رأی می‌دهی. بعد می‌توانی نتیجهٔ تصمیم‌ها را در نسخه‌های بازی و گزارش پیشرفت دنبال کنی.</p></div>
  </div>
  <button type="button" class="lp-button lp-outline">جزیرهٔ بعدی ←</button>
 </div>
</section>
<section id="membership" class="lp-container lp-section">
 <div class="lp-section-head"><div><div class="lp-eyebrow" dir="ltr">CHOOSE YOUR PATH</div><h2>از کجا <em>شروع می‌کنی؟</em></h2></div>
 <p>برای آشنایی با شرایط و هزینه‌ها یک مسیر را انتخاب کن. دسترسی به بازار پس از ارزیابی و تأیید عضویت فعال می‌شود.</p></div>
 <div class="path-picker">
  <div>
   <details name="paths" open>
    <summary>تازه وارد دنیای بازی شده‌ام</summary>
    <p>با دورهٔ آکادمی شروع کن و یاد بگیر چطور یک ایدهٔ بازی را از نظر مخاطب، هزینه و ریسک ارزیابی کنی.</p>
    <a href="#interest" data-interest="learning">آشنایی با آموزش ←</a>
   </details>
   <details name="paths">
    <summary>می‌خواهم در ساخت بازی نقش داشته باشم</summary>
    <p>با آموزش و ارزیابی شروع کن. بعد از تأیید می‌توانی ایده‌ها را بررسی کنی و طبق شرایط پروژه در تصمیم‌ها سهیم شوی.</p>
    <a href="#interest" data-interest="community">آشنایی با عضویت ←</a>
   </details>
   <details name="paths">
    <summary>قبلاً در این حوزه تجربه داشته‌ام</summary>
    <p>دربارهٔ سابقه‌ات با تیم صحبت کن تا شرایط ارزیابی و دسترسی مناسب برایت روشن شود.</p>
    <a href="#interest" data-interest="explore">بررسی شرایط ←</a>
   </details>
  </div>
  <div class="path-scene" aria-hidden="true">
   <img src="/play-art/words.webp" loading="lazy" alt="">
   <img src="/play-art/race.webp" loading="lazy" alt="" hidden>
   <img src="/play-art/city.webp" loading="lazy" alt="" hidden>
   <strong>آکادمی</strong>
  </div>
 </div>
</section>
<section id="interest" class="lp-container lp-section"><div class="lp-contact"><div class="contact-story"><img src="/play-art/player.webp" alt="" loading="lazy" width="1152" height="768"><div><div class="lp-eyebrow">LET’S PLAY</div><h2>بیا از بازی حرف بزنیم</h2><p>شماره تماس را برای درخواست آشنایی با هیواد پلی ثبت کن. ثبت درخواست، خرید پکیج یا عضویت نیست.</p><small>نسخه نمایشی: فقط شماره آزمایشی وارد کنید. تماس یا پیامک واقعی ارسال نمی‌شود.</small></div></div><form id="interest-form" class="lp-form"><label for="interest-mobile">شماره موبایل</label><input id="interest-mobile" name="mobile" inputmode="tel" autocomplete="tel" dir="ltr" maxlength="32" placeholder="09xxxxxxxxx" required><label class="lp-consent"><input type="checkbox" name="consent" required> <span>با ثبت شماره برای پیگیری همین درخواست و بررسی آن توسط مدیریت موافقم.</span></label><input type="hidden" name="interest" value="explore"><p id="interest-path" class="lp-selected" aria-live="polite">درخواست آشنایی عمومی</p><button class="lp-button lp-gold" type="submit">ثبت علاقه‌مندی ←</button><p id="interest-status" role="status" aria-live="polite"></p><small>بدون شماره و رضایت، درخواست ثبت نمی‌شود. شماره برای دیگر اعضا قابل مشاهده نیست؛ حذف درخواست از طریق مدیریت امکان‌پذیر است.</small><noscript>برای ثبت درخواست جاوااسکریپت را فعال کنید.</noscript></form></div></section>
<section id="faq" class="lp-container lp-section lp-faq"><div><div class="lp-eyebrow">FAQ</div><h2>قبل از شروع<br><em>سؤالی داری؟</em></h2><a href="#interest">درخواست گفتگو ←</a></div><div><details name="info"><summary>آیا ثبت شماره به معنی عضویت است؟</summary><p>خیر. فقط درخواست آشنایی ثبت می‌شود. خرید و تأیید صلاحیت فرایند جداگانه دارند.</p></details><details name="info"><summary>آیا درآمد بازی تضمین شده است؟</summary><p>خیر. ساخت و انتشار بازی ریسک دارد. این نسخه فقط برای نمایش سامانه است و پرداخت واقعی فعال نیست.</p></details><details name="info"><summary>چطور اطلاعات پروژه‌ها را بررسی کنم؟</summary><p>اطلاعات قابل ارائه پس از ورود و احراز صلاحیت، متناسب با سطح دسترسی نمایش داده می‌شود.</p></details><details name="info"><summary>آیا می‌توانم درخواست آشنایی را لغو کنم؟</summary><p>بله. از مدیریت بخواهید شماره ثبت‌شده را حذف کند.</p></details></div></section>
</main>
<footer class="lp-footer"><div class="lp-container"><div><a class="studio-link" href="https://hivad-studio.ir/"><img src="/hivad-mark.png" width="44" height="44" alt="">هیواد استودیو</a><p>آینده‌پردازان هیواد · نوآوری در مسیر آینده</p></div><a href="#main" class="to-top">بازگشت به بالا ↑</a><div><a href="/login">ورود اعضا</a><span>نسخه نمایشی، پیش از انتشار عمومی</span></div></div></footer>
</body></html>
