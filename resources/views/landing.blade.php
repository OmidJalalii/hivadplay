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
<header class="lp-header"><div class="lp-container lp-nav"><a href="/" class="lp-brand"><img src="/hivad-mark.png" alt="" width="42" height="42"><div><b dir="ltr">HIVAD<span> PLAY</span></b><small>جامعه سازندگان بازی</small></div></a><nav aria-label="منوی معرفی"><a href="#journey">مزیت‌های مشارکت</a><a href="{{ route('games.index') }}">بازی‌های منتشرشده</a><a href="#worlds">دنیای بازی‌ها</a><a href="#interest">مشاوره رایگان</a></nav><a href="/login" class="lp-button lp-outline">ورود اعضا <span aria-hidden="true">↖</span></a></div></header>
<main id="main">
<section class="lp-container lp-hero">
<div class="lp-hero-copy">
 <div class="lp-eyebrow"><span></span> سرمایه‌گذاری در بازی‌سازی</div>
 <h1>فقط بازی نکن.<br><em>در خلقش سهیم باش.</em></h1>
 <p>فرصت‌های بازی‌سازی ایران را از نزدیک بشناس و هیجان همراهی با یک بازی را از شکل‌گیری ایده تا رسیدن به دست بازیکن‌ها تجربه کن.</p>
 <div class="lp-ctas">
  <a href="#interest" class="lp-button lp-gold" data-interest="explore">مشاوره رایگان <span aria-hidden="true">←</span></a>
  <a href="#journey" class="lp-button lp-outline">مزیت‌های مشارکت</a>
 </div>
</div>
<div class="lp-hero-art">
  <div class="lp-art-main"><img data-image-zoom tabindex="0" role="button" src="/play-art/hivad.webp" alt="شخصیت رسمی هیواد با مکعب نورانی" width="900" height="1125" fetchpriority="high"></div>
  <div class="sparks" aria-hidden="true"></div>
</div>
</section>
<section id="journey" class="lp-container lp-section">
 <div class="lp-section-head">
  <div><div class="lp-eyebrow">مسیر شما</div><h2>بازی‌سازی را از <em>زاویهٔ سرمایه‌گذار</em> ببین</h2></div>
  <p>از شناخت مخاطب و مدل درآمدی تا هیجان دیدن یک بازی روی گوشی بازیکن‌ها. هر بخش را انتخاب کن و بیشتر بخوان.</p>
 </div>
 <div class="islands">
  <img data-image-zoom tabindex="0" role="button" aria-label="بزرگ‌نمایی مسیر بازی‌سازی" src="/play-art/journey.webp" alt="" width="1983" height="793" loading="lazy">
  <button type="button" class="lp-step" aria-pressed="true" aria-controls="checkpoint"><span><b>۰۱</b> یادگیری</span></button>
  <button type="button" class="lp-step" aria-pressed="false" aria-controls="checkpoint"><span><b>۰۲</b> کشف فرصت‌ها</span></button>
  <button type="button" class="lp-step" aria-pressed="false" aria-controls="checkpoint"><span><b>۰۳</b> همراهی</span></button>
 </div>
 <div id="checkpoint">
  <div aria-live="polite">
   <div><h3>فرصت‌های بازی‌سازی را بهتر بشناس</h3><p>با مخاطبان بازی‌های موبایل، مدل‌های درآمدی و نقش انتشار در فروشگاه‌هایی مثل کافه‌بازار آشنا شو.</p></div>
   <div hidden><h3>فرصت‌های مختلف را کشف کن</h3><p>بازی‌های سبک‌های متفاوت را بشناس و یاد بگیر برای بررسی یک فرصت سرمایه‌گذاری چه پرسش‌هایی بپرسی.</p></div>
   <div hidden><h3>رشد یک بازی را از نزدیک دنبال کن</h3><p>از جان گرفتن یک ایده تا اولین تجربهٔ بازیکن‌ها، مسیر ساخت بازی را در کنار تیم سازنده دنبال کن.</p></div>
  </div>
  <button type="button" class="lp-button lp-outline">گام بعدی ←</button>
 </div>
</section>
<section id="worlds" class="lp-container lp-section">
<div class="lp-section-head">
 <div><div class="lp-eyebrow">کشف سبک‌ها</div><h2>کدام دنیای بازی کنجکاوت می‌کند؟</h2></div>
 <p>یکی از این سبک‌ها را انتخاب کن و ببین چه چیزی بازیکن‌ها را به آن جذب می‌کند.</p>
</div>

<div class="lp-three lp-worlds">
 <article><img data-image-zoom tabindex="0" role="button" aria-label="بزرگ‌نمایی تصویر بازی نور" src="/play-art/light.webp" alt="" width="1254" height="412" loading="lazy"><div>
 <small>معمایی</small><h3><button type="button" aria-pressed="false" aria-controls="challenge" data-world="light">معمای نور</button></h3>
 </div></article>
 <article><img data-image-zoom tabindex="0" role="button" aria-label="بزرگ‌نمایی تصویر بازی منچ" src="/play-art/ludo.webp" alt="" width="1254" height="412" loading="lazy"><div>
 <small>رومیزی</small><h3><button type="button" aria-pressed="false" aria-controls="challenge" data-world="ludo">رقابت رومیزی</button></h3>
 </div></article>
 <article><img data-image-zoom tabindex="0" role="button" aria-label="بزرگ‌نمایی تصویر بازی جزیره" src="/play-art/island.webp" alt="" width="1254" height="412" loading="lazy"><div>
 <small>ماجراجویی</small><h3><button type="button" aria-pressed="false" aria-controls="challenge" data-world="island">جزیرهٔ ناشناخته</button></h3>
 </div></article>
</div>
<div id="challenge" hidden>
 <div class="vote-copy"><h3 id="decision" tabindex="-1" aria-describedby="vote-effect"></h3><p id="vote-effect"></p></div>
 <a class="lp-button lp-outline" href="#membership">مسیرهای شروع ←</a>
</div>
</section>
@include('studio-portfolio')
<section id="membership" class="lp-container lp-section">
 <div class="lp-section-head"><div><div class="lp-eyebrow">شروع همکاری</div><h2>کدام مسیر <em>برای تو مناسب است؟</em></h2></div>
 <p>از آموزش شروع کن یا در مشاورهٔ رایگان دربارهٔ فرصت‌های مشارکت با تیم هیواد گفت‌وگو کن.</p></div>
 <div class="path-picker">
  <div>
   <details name="paths" open>
    <summary>تازه وارد دنیای بازی شده‌ام</summary>
    <p>با دورهٔ آکادمی شروع کن و یاد بگیر چطور یک ایدهٔ بازی را از نظر مخاطب و مدل درآمدی بررسی کنی.</p>
    <a href="#interest" data-interest="learning">مشاوره رایگان آموزش ←</a>
   </details>
   <details name="paths">
    <summary>می‌خواهم در ساخت بازی نقش داشته باشم</summary>
    <p>با تیم هیواد دربارهٔ سبک‌های موردعلاقه‌ات و فرصت همراهی با پروژه‌های بازی صحبت کن.</p>
    <a href="#interest" data-interest="community">مشاوره رایگان عضویت ←</a>
   </details>
   <details name="paths">
    <summary>قبلاً در این حوزه تجربه داشته‌ام</summary>
    <p>دربارهٔ سابقه‌ات با تیم صحبت کن تا فرصت‌های مناسب تجربه‌ات را بشناسی.</p>
    <a href="#interest" data-interest="explore">مشاوره رایگان شرایط ورود ←</a>
   </details>
  </div>
  <div class="path-scene" aria-hidden="true">
   <img data-image-zoom tabindex="0" role="button" aria-label="بزرگ‌نمایی تصویر بازی کلمات" src="/play-art/words.webp" loading="lazy" alt="">
   <img data-image-zoom tabindex="0" role="button" aria-label="بزرگ‌نمایی تصویر بازی مسابقه‌ای" src="/play-art/race.webp" loading="lazy" alt="" hidden>
   <img data-image-zoom tabindex="0" role="button" aria-label="بزرگ‌نمایی تصویر بازی شهری" src="/play-art/city.webp" loading="lazy" alt="" hidden>
   <strong>آکادمی</strong>
  </div>
 </div>
</section>
<section id="examples" class="lp-container lp-section">
 <div class="lp-offer">
  <div>
   <div class="lp-eyebrow">ویژهٔ اعضای اولیه</div>
   <h2>آموزش و عضویت با <em>۵ میلیون تومان</em></h2>
   <p>پس از تأیید عضویت، ۵ میلیون تومان اعتبار هدیه برای مشارکت در یک یا چند بازی دریافت می‌کنی.</p>
  </div>
  <a href="#interest" class="lp-button lp-gold" data-interest="community">مشاوره رایگان دربارهٔ طرح ←</a>
 </div>
</section>
<section id="interest" class="lp-container lp-section"><div class="lp-contact"><div class="contact-story"><img data-image-zoom tabindex="0" role="button" aria-label="بزرگ‌نمایی تصویر بازیکن" src="/play-art/player.webp" alt="" loading="lazy" width="1152" height="768"><div><div class="lp-eyebrow">مشاوره رایگان</div><h2>برای شروع، راهنمایی بگیر</h2><p>شماره‌ات را ثبت کن تا دربارهٔ بازی‌سازی، آموزش و فرصت‌های مشارکت با تیم هیواد گفت‌وگو کنی. مشاوره رایگان است.</p>@if(app()->environment(['local','testing']) && config('hivad.demo_mode'))<small>محیط آزمایشی: فقط شماره تست وارد کنید؛ هیچ تماسی انجام نمی‌شود.</small>@elseif(!app(\App\Services\ConsultationCrm::class)->enabled())<small>ثبت درخواست واقعی هنوز فعال نشده است.</small>@endif</div></div><form id="interest-form" class="lp-form"><label for="interest-mobile">شماره موبایل</label><input id="interest-mobile" name="mobile" inputmode="tel" autocomplete="tel" dir="ltr" maxlength="32" placeholder="09xxxxxxxxx" required><label class="lp-consent"><input type="checkbox" name="consent" required> <span>با ثبت شماره و ارسال آن به CRM هیواد برای پیگیری همین مشاوره موافقم.</span></label><input type="hidden" name="interest" value="explore"><p id="interest-path" class="lp-selected" aria-live="polite">درخواست آشنایی عمومی</p><button class="lp-button lp-gold" type="submit">درخواست مشاوره رایگان ←</button><p id="interest-status" role="status" aria-live="polite"></p><small>شماره‌ات فقط برای هماهنگی و پیگیری همین مشاوره استفاده می‌شود.</small><noscript>برای ثبت درخواست جاوااسکریپت را فعال کنید.</noscript></form></div></section>
<section id="faq" class="lp-container lp-section lp-faq"><div><h2>قبل از شروع<br><em>سؤالی داری؟</em></h2><a href="#interest">مشاوره رایگان ←</a></div><div><details name="info"><summary>آیا ثبت شماره به معنی عضویت است؟</summary><p>ثبت علاقه‌مندی برای هماهنگی مشاورهٔ رایگان است. تصمیم برای عضویت با خودت است.</p></details><details name="info"><summary>چه چیزهایی بر درآمد یک بازی اثر دارند؟</summary><p>شناخت مخاطب، تجربهٔ بازیکن، هزینهٔ ساخت و شیوهٔ انتشار بر درآمد هر بازی اثر دارند. در مشاوره می‌توانی دربارهٔ این عوامل و شرایط هر فرصت سؤال کنی.</p></details><details name="info"><summary>چطور با فرصت‌های مشارکت آشنا شوم؟</summary><p>در مشاورهٔ رایگان می‌توانی دربارهٔ فرصت‌های موجود و مسیر شروع سؤال کنی.</p></details><details name="info"><summary>آیا می‌توانم درخواست آشنایی را لغو کنم؟</summary><p>بله. از مدیریت بخواهید شماره ثبت‌شده را حذف کند.</p></details></div></section>
</main>
<footer class="lp-footer"><div class="lp-container"><div><a class="studio-link" href="https://hivad-studio.ir/"><img src="/hivad-mark.png" width="44" height="44" alt="">هیواد استودیو</a><p>آینده‌پردازان هیواد · نوآوری در مسیر آینده</p></div><a href="#main" class="to-top">بازگشت به بالا ↑</a><div><a href="/login">ورود اعضا</a></div></div></footer>
</body></html>
