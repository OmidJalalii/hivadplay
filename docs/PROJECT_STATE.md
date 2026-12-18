# وضعیت توسعه | HIVAD PLAY V2

برای پیدا کردن فایل و تست مرتبط، از [نقشهٔ فایل‌های پروژه](PROJECT_MAP.md) شروع کنید. مسیرهای نقشه با فایل‌های واقعی مخزن و نام تست‌های منتخب با `playwright test --list` تطبیق داده شدند.

نسخه شاخه مستقل: codex/hivadplay-v2-phase-01
مبنای مدل کسب‌وکار: مستند مرجع جامع HIVAD PLAY، نسخه 1.0 (فایل مستقل مالک پروژه).

| فاز | وضعیت پیاده‌سازی |
|---|---|
| 01 زیرساخت و هویت بصری | سورس ایجاد شده؛ اجرای کامل MySQL/Composer و بازبینی مرورگری نیازمند تأیید |
| 02 آکادمی و ارزیابی | سورس ایجاد شده؛ در انتظار اجرای خودکار و بازبینی مرورگری |
| 03 بازار فصلی | سورس ایجاد شده؛ در انتظار تست اجرایی و بازبینی مرورگر |
| 04 سطح‌ساز و گردش‌کار | سورس افزایشی؛ تست اجرایی و بازبینی در انتظار |
| 05 رأی‌گیری | سورس افزایشی آماده؛ تست اجرایی و بازبینی در انتظار |
| 06 چت سوکت و جامعه | CI موفق؛ بازبینی زنده مرورگر در انتظار |
| 07 موتور مالی | CI موفق پس از اصلاح نام متد آزمون؛ تسویه واقعی غیرفعال |
| 08 تولید و شفافیت | اصلاح migration در CI فاز ۹ موفق؛ بازبینی مرورگر باقی است |
| 09 باشگاه صاحبان بازی | CI موفق؛ بازبینی مرورگر باقی است |
| 10 امنیت و انتشار | CI شامل Windows موفق؛ پذیرش واقعی و ممیزی باقی است |
| 11 پذیرش | اصلاح مسیر بازی و خانه کارکنان؛ آزمون Chromium با داده مصنوعی و صفحه ورود واقعی؛ CI جدید در انتظار |

## تصمیمات فنی
- پروژه Laravel 12 با Vue 3 / Tailwind / MySQL مستقل؛ نسخه قبلی مبنای کد نیست.
- سطح عضویت 1 و 2 از مرحله پروژه جداست.
- حساب‌های عضو به صورت آزمایشی seed شده‌اند؛ مدیر تولید و مالی در فاز ۱ فقط فضای شخصی دارند.
- OTP session-based با انقضا، محدودیت ارسال و تلاش؛ مدیر کل تنها نقش دارای مدیریت کاربران.
- آمار داشبورد از داده‌های همین دیتابیس است، نه اعداد مالی فرضی.
- نشان فعلی H/Play موقت است و لوگوی رسمی بعد از دریافت فایل جایگزین خواهد شد.
- نصب اولیه وابستگی‌ها و تولید lockfile نیازمند اجرای Composer/npm است.
- Reverb و اتاق هم‌فکری هر مرحله پیاده شده؛ بررسی زنده در دو مرورگر هنوز لازم است.
- پرداخت پکیج و اعتبار هدیه فقط آزمایشی هستند؛ هیچ پرداخت واقعی یا وعده بازده در این نسخه پیاده نشده است.
- خرید پکیج، آموزش، آزمون و تأیید مدیر در فاز ۲ فعال شده‌اند؛ ارتقای سطح دو تنها با پکیج دارای بازار و تأیید صلاحیت امکان‌پذیر است.
- اعتبار هدیه در زمان تأیید مدیر یک‌بار به دفتر ثبت کیف پول اضافه می‌شود. سیاست ارتقای پکیج و برداشت فعال نیست؛ مصرف آزمایشی اعتبار در فاز ۳ فعال است.
- آزمون آزمایشی ۳۰ دقیقه، حد نصاب ۷۰ از ۱۰۰، حداقل سه سؤال و تأیید دستی. متن دوره و سؤال‌ها داده نمونه‌اند. ویدئو با لینک HTTPS قابل تعریف است، فایل ویدئوی واقعی هنوز ارائه نشده.
- نصب و Build، تست‌های MySQL و بازبینی Windows/Browser برای فازهای ۱ تا ۳ همچنان نیازمند اجرا و تأییدند.

- فاز ۳: فصل، بازی، ظرفیت، تایمر، شناسنامه ریسک، نقشه راه اولیه، مشارکت صوری و کیف پول با هدیه و شارژ جداگانه.
- هدیه اول مصرف می‌شود؛ مشارکت اولیه یک‌بار در هر بازی؛ سقف پیش‌فرض ۱۵٪ ظرفیت. مبلغ و نقشه راه پس از اولین مشارکت قفل است. نسبت تأمین‌شده و ظرفیت صرفاً شاخص‌اند، نه حق قطعی درآمد یا رأی. حد نصاب و تمرکز واقعی در مرحله شورا هنوز فعال نیست.
- سطح‌ساز و دروازه ورود و گزینه‌ساز در فاز ۴ اضافه شده‌اند؛ رأی‌گیری و افزایش سرمایه شورا در فاز ۵ پیاده‌سازی شده؛ نتیجه‌گیری با کنترل حد نصاب، بازخرید و تسویه در فازهای بعد.

## اصلاح Build نشان موقت
- آدرس‌های مطلق تصاویر Vue بدون تبدیل به import باقی می‌مانند؛ نشان `/brand.svg` در صفحه ورود، صفحه بارگذاری و نوار کناری استفاده می‌شود.
- `npm run build`: موفق؛ وجود `/brand.svg` در خروجی JavaScript و فایل `public/brand.svg` بررسی شد.
- `find app bootstrap config database routes scripts tests public -name '*.php' -print0 | xargs -0 -n1 php -l`: موفق (۵۵ فایل).
- `composer install --prefer-dist --no-interaction --no-progress`: در محیط محلی به دلیل عدم احراز هویت GitHub برای دانلود وابستگی‌ها ناموفق؛ `php artisan test` اجرا نشد. تست MySQL و بازبینی مرورگری همچنان نیازمند تأییدند.

## معیار ادامه
اجرای easy-update.bat و run-tests.bat، تست فازهای ۱ تا ۳ و سناریوهای docs/PHASE_03.md. سپس بازبینی فاز ۴ طبق docs/PHASE_04.md و سپس بازبینی فاز ۵ طبق docs/PHASE_05.md؛ بازبینی چت و تعامل اجتماعی طبق docs/PHASE_06.md؛ بازبینی دفتر مالی طبق docs/PHASE_07.md؛ بازبینی تولید طبق docs/PHASE_08.md؛ بازبینی باشگاه طبق docs/PHASE_09.md؛ بازبینی یکپارچه و گیت‌های انتشار طبق docs/PHASE_10.md.


## فاز ۵.۱ — تجربه اعضا
- خانه شخصی مبتنی بر وضعیت واقعی، منوی کمینه، مسیر شایستگی، بازار خلوت و صفحه اختصاصی بازی.
- نمایش مرحله جاری و شورا در همان بازی؛ جزئیات تکمیلی بازشونده؛ افزایش سرمایه اختیاری و فقط در بازه مجاز.
- منطق مالی و کنترل دسترسی تغییر نکرده؛ آزمون اجرایی و دیداری هنوز نیازمند تأیید. راهنما: docs/PHASE_05_1_UX.md.

## فاز ۶
- اتاق مرحله در مسیر بازی، پاسخ، واکنش، گزارش، گروه هم‌فکری، نظارت مدیر؛ بدون اثر روی سرمایه و رأی. کانال خصوصی Reverb و تازه‌سازی جایگزین؛ ارسال فقط در بازه مذاکره. جزئیات docs/PHASE_06.md.

## فاز ۷
- دفتر هر بازی، پیش‌نویس مالی و تأیید مدیر کل، برگشت مستند، گزارش شخصی، درخواست خروج و شبیه‌سازی بدون پرداخت. قواعد تسویه/بازخرید هنوز مصوب نیستند. راهنما: docs/PHASE_07.md.

## فاز ۸
- دفترچه ساخت هفتگی در مسیر هر بازی؛ مدیر تولید پیش‌نویس و تصویر خصوصی، مدیر کل انتشار پس از پایان هفته، اصلاح نسخه‌بندی‌شده؛ درآمد/هزینه قطعی همان هفته از دفتر مالی به صورت snapshot. آمار دانلود/فروش اعلامی با منبع، شمار هفته‌های جامانده. تست فاز ۷ پس از اصلاح نام متد کمکی موفق شد. راهنما: docs/PHASE_08.md.

## فاز ۹
- تالار خصوصی دستاوردها، نشان اختصاصی بازی، اعتبار اجتماعی مبتنی بر اعضای متمایز و رضایت اختیاری برای نمایش نام مستعار. بدون اثر مالی یا رأی. رفع خطای طول ایندکس گزارش هفتگی فاز ۸. راهنما: docs/PHASE_09.md.

## فاز ۱۰
- قفل انتشار پیش‌فرض، محدودیت loopback نسخه آزمایشی، headers امنیتی پایه، عدم ثبت فایل خصوصی، بررسی تنظیمات بدون راز، بارگذاری پویای صفحه‌ها، کنترل امن پردازش‌های Windows و تست شبیه‌سازی. CI فاز ۹ موفق بود. پرداخت/تسویه واقعی، ممیزی مستقل و پذیرش مرورگری هنوز باز هستند. راهنما docs/PHASE_10.md.

## فاز ۱۱
- CI فاز ۱۰ موفق (48133520636). اصلاح حفظ شناسه بازی در URL و مسیر کاری کارکنان. ۵ آزمون UI با Playwright، از جمله صفحه ورود واقعی و چهار آزمون داده مصنوعی؛ تست end-to-end ورود و چند حساب هنوز انجام نشده است. جزئیات و چک‌لیست docs/PHASE_11.md.

## فاز ۱۲ — دمو
- CI فاز ۱۱ در 48134919618 موفق؛ مرورگر با داده شبیه‌سازی‌شده. شش کاور مفهومی محلی، راهنمای ورود اختیاری و خوشامدگویی عضو تأییدشده؛ پیش‌نویس نمونه تولید فقط با seeder اختیاری و بدون تغییر مالی. راهنمای ارائه docs/PHASE_12.md؛ CI جدید و پذیرش واقعی باقی است.

## فاز ۱۳ — مرکز مدیریت کسب‌وکار
- صف اقدامات، آمار کسب‌وکار، پرونده عضو، مرجع سیاست‌ها و پیوند مستقیم پروژه و مرحله. CI نسخه اولیه فاز ۱۳ موفق (48137450490)؛ CI اصلاح نهایی و پذیرش واقعی باقی است. docs/PHASE_13.md.

## فاز ۱۴ — اعلان‌ها و ارتباط با اعضا
- صندوق عضو، اعلان رویدادهای مرتبط، ترجیحات و پیام مدیریتی محدود؛ سورس بسته اصلاحی در شاخه توسعه ثبت شد. اعلان هنگام استفاده؛ Push/SMS و تست یکپارچه هنوز انجام نشده‌اند. docs/PHASE_14.md.

## فاز ۱۵ — لندینگ و جذب
- لندینگ عمومی از نظر مسیر کاربری (/)، ورود جدا (/login)، ثبت رضایت و شماره بدون عضویت، پیگیری و حذف مخاطب در مرکز مدیریت. قفل انتشار و حفاظت جزئیات داخلی حفظ شده‌اند. راهنما docs/PHASE_15.md.

- اصلاح تجربه مسیر بازی: نمایش دو سطح عضویت ۱ و ۲ قبل از ساخت، پیشرفت مستقل ساخت و وضعیت درست مراحل شروع‌نشده؛ بدون تغییر قواعد یا داده مالی.

- کارت مأموریت بازی: وضعیت فعلی، دلیل انتظار، اقدام مجاز و گام بعد، مهلت واقعی، چک‌لیست آغاز و سوابق عضویت؛ بررسی شروط موجود فقط خواندنی است. آزمون جدید وضعیت‌ها و مالکیت؛ پذیرش مرورگری باقی است. اصلاح overflow تزئینات لندینگ.

- نقشه یکپارچه سطح ۱ تا آخر، مرحله بعد با وضعیت مستقل از مرحله فعال؛ گزارش پس از انتشار یا عقب‌افتادن موعد هفتگی، دستاورد پس از پایان نخستین مرحله، مالی همواره در دسترس. گزارش جدید یا دستاورد تازه در نبود اقدام اصلی یک بار خودکار باز می‌شود؛ بستن دستی با تازه‌سازی دوره‌ای بازنویسی نمی‌شود. قوانین دسترسی و مبالغ تغییر نکرده‌اند. تست مرورگر با داده مصنوعی و تست مالکیت API اضافه شد.

- پس از شروع ساخت: سه تب مأموریت، گفتگوی اعضا و پیشرفت/مالی. گفتگو مستقل از خلاصه شورا، از زمان ورود به مرحله تصمیم‌گیری قابل مشاهده؛ حق ارسال همچنان تابع مجوز API و نوبت گفتگو است. چت مرحله تکمیل‌شده برای مطالعه در دسترس است. تایمر دوم شورا حذف شد؛ جزئیات مالی در تب جدا. تست مرورگری تب و حفظ انتخاب پس از Refresh داده اضافه شد.

## اصلاح تجربه موبایل و بازخورد رویدادها
- در مرحله نخست رایگان، رابط تأیید دستی حذف شد؛ در بستن مهلت نیز عضویت واجدان شرایط در همان تراکنش تکمیل می‌شود. اتوماسیون زمان‌بند موجود همچنان محدود به محیط آزمایشی و شروط مصوب است؛ پرداخت و رأی خودکار نیستند.
- در موبایل مسیر مراحل پیش‌فرض جمع و چت فقط در تب تمام‌صفحه فعال است؛ عنوان معارفه در نوبت نخست، فیلد ارسال RTL با اندازه مناسب موبایل، آیکن راهنمای قابل‌بستن و راهنمای یک‌بار برای وضعیت مسدود. کنترل صدا به هدر واقعی عضو منتقل شد.
- خطای ۴۲۹ فارسی و همگام‌سازی اعلان‌ها با فاصله حداقل ۳۰ ثانیه و رعایت Retry-After؛ محدودیت سرور تغییر نکرده. جلوه‌های مرحله، محرمانگی و نتیجه کوتاه، پویا و با رعایت reduced-motion؛ افزایش مبلغ فقط تأیید ثبت و وزن واقعی را نشان می‌دهد، نه تشویق به خرج بیشتر یا تضمین برد. رأی محرمانه همچنان بدون اعلان هم‌نظر است.
- تست مرورگری موجود برای نمای ۳۹۰ پیکسل، معارفه، راهنمای درصد و تب مالی به‌روز شد. اجرای CI/Build و تست صدای واقعی دستگاه و داده چند کاربر هنوز لازم است. مسیر: بازی‌های من > شهر نورانی > مأموریت/معارفه/پیشرفت و مالی. فرمان‌ها: npm run build؛ php artisan test (فقط دیتابیس تست)؛ اجرای Playwright طبق CI پروژه.

## تکمیل تجربه رویدادی (مرحله دوم اصلاح UX)
- رونمایی نتیجه ثبت‌شده: نمایش کوتاه قفل، سپس نام گزینه و نتیجه شخصی؛ تنها یک بار در همان نشست مرورگر. رأی ثبت‌شده مهر می‌شود؛ هیچ داده دیگر اعضا پیش از پایان نمایش داده نمی‌شود. صدای رویداد فقط هنگام نمایش اجرا می‌شود؛ یک اعلان قابل بستن در هر لحظه. ثبت رزرو و محاسبه مبلغ با وزن واقعی فعلی/قبلی، بدون تضمین سود یا تشویق به افزایش هزینه. نور متحرک محدود و reduced-motion.
- راهنمای شناور در مأموریت بعد از سه تغییر تب در ۴۵ ثانیه، فقط یک بار در مرورگر؛ نشانه احتمالی سردرگمی، بدون جمع‌آوری داده رفتاری سرور. متن بازار، خانه و کیف پول کوتاه و شرایط مراحل بازار بازشونده؛ ریسک و تأیید مالی قابل مشاهده باقی ماند.
- CI کامیت 651a84e: ۹۶ آزمون PHP موفق و ۳ ناموفق؛ ۱۶ آزمون مرورگر موفق و ۲ ناموفق؛ Windows موفق. اصلاح fixtureهای آزمون مشاهده‌گر برای مرحله دوم (مرحله اول رایگان خودکار)، آزمون حد نصاب واقعی، آزمون‌های متن راهنما و هم‌زمانی اعلان، و آزمون رونمایی پس از نتیجه و عدم تکرار پس از refresh. نتیجه CI جدید هنوز نیازمند تأیید است. تست روی گوشی واقعی و اتوماسیون عملیاتی همچنان باقی است.

## اصلاح تعامل و ورود به تولید
- درگ مبلغ با pointer capture و لمس، حفظ ورودی کیبورد؛ Info رأی کنار نام در چت، توضیحات به بالای صفحه منتقل شده؛ زمان‌بندی شورا در جزئیات بازشونده و معارفه فقط در اولین مرحله.
- بعد از نتیجه قطعی اولین انتخاب، مرحله تصمیم بسته و مهلت استراحت مرحله بعد فعال می‌شود؛ گزارش تکمیل واقعی تولید یا هزینه ساخت به‌صورت خودکار جعل نمی‌شود. گردش مراحل دیگر طبق سیاست قبلی. اتوماسیون هنوز آزمایشی است.
- دیالوگ راهنمای انتقال مرحله و ورود تولید، خلاصه نتیجه و اثر رأی شخصی/امتیاز جمعی گزینه‌ها پس از قطعی شدن، بدون افشای رأی محرمانه افراد دیگر. دکمه مستقیم گزارش تولید، طراحی کارت گزارش و نمایش گزارش‌های منتشرشده واقعی. گزارش تولید حتی پیش از انتشار اولین گزارش در مرحله اجرای غیرتصمیمی در دسترس است.
- CI قبلی 0ebec29 موفق بود؛ CI این تغییر و آزمون لمس روی گوشی واقعی هنوز در انتظار. مسیر تست: بازی‌های من > شهر نورانی > مأموریت / معارفه / پیشرفت و مالی > گزارش تولید. تست‌های PHP و مرورگر به‌روز شدند.

## معرفی سینمایی گزینه‌های هر مرحله
- در نخستین مشاهده مرحله تصمیم‌گیری با گزینه‌های تاییدشده، معرفی تمام گزینه‌ها به ترتیب موجود و با زمان مطالعه تحت کنترل کاربر نمایش داده می‌شود؛ متن کامل، هزینه برآوردی و رسانه‌های ثبت‌شده، بدون ثبت رأی یا نمایش حمایت. قابلیت مرور مجدد و رد کردن؛ یادآوری یک بار در هر مرورگر/عضو/مرحله (شناسه و تاریخ ایجاد)، بدون ذخیره سروری. حالت کاهش حرکت و کنترل صدا رعایت شده است.
- اصلاح رگرسیون Info: پنجره واحد، بدون انیمیشن خروج متداخل، مرکز بالای viewport و بدون تداخل جهت RTL. CI دا۵ac3b: PHP و Windows موفق؛ ۳ تست مرورگر ناموفق مربوط به Info. آزمون مرورگر معرفی، جابه‌جایی، عدم ثبت رأی، عدم تکرار پس از reload و مرور مجدد اضافه شد. CI جدید و تست گوشی واقعی هنوز لازم است.

## نتیجه هر تصمیم و صفحه انتشار بازی
- پنجره نتیجه با بدنه اسکرول مستقل و CTA ثابت؛ نتیجه هر شورای قطعی شامل گزینه منتخب، رأی خود عضو، وزن و امتیاز جمعی گزینه‌ها؛ بدون نمایش رأی محرمانه اشخاص دیگر. مشاهده نهایی تولید همچنان جمع‌بندی همه تصمیم‌هاست.
- صفحه انتشار برای اعضای همان پروژه: لینک‌های HTTPS بازی، نسخه، معرفی، تیزر و اسکرین‌شات خصوصی، نمودار هفتگی دانلود/نصب/فروش/درآمد/هزینه، مشارکت شخصی و اسناد قطعی. تیم از تولید و گزارش‌ها > صفحه انتشار بازی پیش‌نویس را ثبت می‌کند؛ انتشار با مدیر، پس از تکمیل مراحل. گزارش نصب اختیاری و نامشخص جدا از صفر است. مجموع‌ها فقط هفته‌های دارای گزارش، نمودار ۲۶ گزارش آخر؛ داده یکتا/اتصال API مارکت‌ها موجود نیست و تسویه سود فعال نشده است. نسخه آزمایشی فقط؛ انتشار واقعی روی مارکت‌ها یا استقرار انجام نشده.
- مهاجرت افزایشی و بدون حذف داده؛ وضعیت تست جدید هنوز مشخص نیست. تست قبلی 6174c36 موفق بود.

## مسیر ساده‌شده بازی (قالب جدید)
- قالب پیش‌فرض چهارمرحله‌ای برای بازی تازه: ایده، طراحی (ظاهر و مکانیک در یک بسته گزینه)، تولید/آزمون، انتشار/درآمد. انتخاب قالب ۲۴/۴۸/۹۶ ساعت و زمان دلخواه؛ عضویت جدا از نمایش مراحل ساخت. بازی‌های دارای مشارکت و شوراهای موجود بدون تغییر باقی می‌مانند. نمونه تک‌نفره تازه از قالب متوسط استفاده می‌کند؛ بازنشانی فقط با تصمیم صریح کاربر، نه به‌صورت خودکار.
- شوراهای compact با snapshot مستقل flow_mode: نیمه اول گفتگو، انتخاب قابل تغییر و یک بازه اختیاری افزایش مبلغ در همان صفحه؛ سپس محاسبه خودکار همان نوبت و نیمه دوم رأی محرمانه. حد نصاب، سقف‌ها، محاسبه وزن، دور دوم و رفع تساوی حفظ شده‌اند. انتخاب قبلی همچنان معتبر است، رأی خودکار ساخته نمی‌شود. پنجره افزایش مبلغ در جزئیات بازشونده قرار دارد.
- ورود خودکار فقط برای واجدان شرایط با مبلغ لازم صفر؛ در صورت آمادگی همه اعضای واجد شرایط و حد نصاب، دروازه بدون انتظار اضافه بسته می‌شود. تصمیم قطعی مرحله compact را می‌بندد؛ تولید و انتشار همچنان نیازمند گزارش و تأیید واقعی هستند. اتوماسیون محدود به آزمایشگاه فعال است.
- CI کامیت 346a2a4 موفق. این بسته افزایشی هنوز نیازمند CI و پذیرش موبایل است.

## رفع مسیر انتشار آزمایشگاه تک‌نفره
- علت: تکمیل مراحل با انتشار مستقل بود؛ دکمه ادامه تست پس از تکمیل غیرفعال می‌شد و تب گزارش ساخت باز می‌ماند. اکنون پس از آخرین تحویل و نیز برای نمونه قدیمی تکمیل‌شده بدون انتشار، از مسیر محافظت‌شده آزمایشگاه انتشار شبیه‌سازی‌شده و سه هفته آمار فرضی ایجاد می‌شود. گزارش‌ها و اسناد صوری مشخص و قابل بازبینی هستند؛ گزارش دستی یا پیش‌نویس تیم جایگزین نمی‌شود. تکرار عملیات بدون ثبت مجدد، بدون بازنشانی و بدون لینک نصب ساختگی. همه‌چیز فقط در دیتابیس محلی آزمایشی مجاز است.
- تب صفحه بازی پس از انتشار انتخاب می‌شود، چت قدیمی ستون کنار صفحه انتشار را اشغال نمی‌کند. سابقه ساخت و مالی مستقل باقی مانده. برای بازی واقعی ثبت مشخصات و تأیید مدیر همچنان الزامی است. آزمون کامل تک‌نفره، آمار نمونه و بازیابی بدون ثبت تکراری به‌روز شد. CI قبلی efc61f4 موفق، CI جدید هنوز نیازمند تأیید است.

## نمودارهای تعاملی انتشار
- جایگزینی میله‌های CSS با ECharts محلی (وابستگی موجود): روند خطی دانلود و نصب با امکان مقایسه، فروش؛ نمودار مستقل درآمد/هزینه ستونی و نتیجه عملیاتی خطی از snapshot همان هفته. انتخاب ۴/۱۲/همه گزارش‌های موجود (حداکثر ۲۶)، تاریخ شمسی، لمس/hover و انتخاب هفته با کیبورد، جدول اعداد، resize و reduced-motion. مقدار نامشخص صفر نیست و فاصله گزارش‌ها با گسست خط نمایش داده می‌شود. هیچ تغییر مالی یا وابستگی جدیدی ایجاد نشد. تست مرورگری به‌روز شد؛ CI و پذیرش موبایل این نسخه هنوز لازم است.

## خلوت‌سازی پس از تکمیل ساخت
پس از پایان مراحل یا انتشار، داشبورد بازی جایگزین مسیر ساخت، خلاصه تکراری، گفتگو و تب‌های قدیمی می‌شود. سوابق تولید و تصمیم‌ها و اسناد مالی با دکمه داشبورد در دسترس می‌مانند؛ انتخاب بازی دیگر و تنظیم نمودار حفظ می‌شود. هیچ داده‌ای حذف نشده است. آزمون مرورگر به‌روز شد. CI قبلی 083dc8f موفق؛ CI جدید هنوز تأیید نشده است.

## تصویرسازی محلی و حرکت صفحات
- دو WebP محلی بهینه (hero و مجموعه چهار آیکن) از طرح تولیدشده بدون متن و آمار نمونه، در public/play-art. معرفی عمومی، خانه اعضا، پس‌زمینه ورود دسکتاپ و نماد انتشار در نبود تصویر واقعی. رسانه واقعی بازی اولویت دارد؛ طرح مفهومی هرگز به عنوان آمار یا تصویر بازی واقعی نشان داده نمی‌شود.
- حرکت یک‌باره عناصر منتخب هنگام ورود به viewport، نور طلایی و حرکت محدود Hero، hover دسکتاپ و پاسخ لمس، با احترام به reduced-motion و بدون مخفی کردن محتوا یا CDN/وابستگی جدید. تغییر صرفاً بصری؛ ثبت‌نام، قوانین مالی و داده‌ها دست‌نخورده‌اند. تست‌های landing برای تصویر، عرض موبایل و کاهش حرکت به‌روز شد. CI و پذیرش دیداری این کامیت در انتظار.

## ۱۴۰۵/۰۹/۲۰ | ظاهر سینمایی هیواد پلی
- شاخه codex/hivadplay-cinematic از afa8779. در / روی «شروع مأموریت» بزنید و هر دو انتخاب هر سه دنیا را امتحان کنید. نتیجه قابل تغییر است و هیچ رأی یا درخواست عضویتی ارسال نمی‌شود.
- در /login و خانه اعضا تصویر کاوشگر، در بازار شش کاور محلی در نبود تصویر پروژه، در نمای کلی مدیریت تصویر شهر و در تمام پنل‌ها رنگ، منو و حرکت مشترک بررسی شوند. نشان از آیکون رسمی hivadit.com/wp-content/uploads/2025/12/cropped-512logo-1-192x192.png استخراج شد.
- npm run build موفق. هشت آزمون منتخب Chromium با قالب‌های بیلدشده و پاسخ‌های آزمایشی، بدون اجرای PHP یا دیتابیس، موفق بودند. فرمان بازآزمایی در محیط پروژه با سرور محلی و Playwright نصب‌شده
  npx playwright test landing.spec.mjs interface.spec.mjs -g 'landing respects|public landing|interest form|each world|mock learner|demo concept|mock market|real public entrance'
- بررسی عرض ۳۲۰، ۳۹۰، ۹۱۲، ۱۴۴۰ در معرفی، ورود و خانه عضو و مدیر. پیش‌نمایش با داده مصنوعی در docs/preview. گردش کامل نقش‌ها و اتصال واقعی به سرور بررسی نشده است.

## اجرای سریع پس از Pull
- با نصب سالم و نبود lock، مسیر عادی و ForceBuild وابستگی‌های محلی را با نسخه‌های مستقیم و فایل‌های نصب‌شده بررسی می‌کنند. در صورت وجود lock مقایسه قبلی پابرجاست. بررسی محلی بدون lock تضمین بازتولید دقیق نسخه‌های غیرمستقیم نیست. برای ساخت مجدد lock غایب از -OnlineDependencies استفاده شود.
- تست‌ها با node scripts/test-local-state.mjs و node scripts/test-vendor.mjs و اجرای بخش Composer در PowerShell 7 روی نمونهٔ موقت بدون lock قبول شد. اجرای کامل Windows/XAMPP بررسی نشده است. در easy-update.bat پس از Pull انتظار می‌رود در نصب سالم خبری از Loading composer repositories نباشد.

## لندینگ شخصیت هیواد
- تصویر اصلی از https://hivad-studio.ir/img/photo/hero.webp با نسخه محلی و تصویر جدید برگرفته از همین شخصیت برای فرم، ورود و خانهٔ عضو. نقشهٔ سه جزیره جایگزین آیکون‌های قدیمی صفحه معرفی شد.
- تست دستی در /#journey روی رصدخانه کلیک کنید، سپس جزیرهٔ بعدی و انتخاب مسیر. در /#membership گزینهٔ دوم تصویر مسابقه را نشان می‌دهد و «آشنایی با عضویت» نوع درخواست فرم را تغییر می‌دهد. در /#faq پاسخ‌ها باز و بسته می‌شوند.
- npm run build موفق. ۹ تست منتخب Chromium با قالب بیلدشده و API آزمایشی قبول شد. فرمان تست روی سرور محلی
  npx playwright test landing.spec.mjs interface.spec.mjs -g 'map and membership|landing respects|public landing|interest form|each world|mock learner|demo concept|mock market|real public entrance'
- کنترل عرض ۳۲۰، ۳۹۰، ۷۶۸، ۹۱۲، ۱۰۲۴ و ۱۴۴۰ برای لندینگ، ورود، خانه عضو و مدیریت. تصاویر لندینگ کامل در docs/preview.

## ارزیابی و دستاوردها
- در اجرای محلی پس از easy-update.bat، بانک پیش‌فرض آکادمی ۴۰ سؤال در هشت موضوع دارد. سؤال‌های ویرایش‌شدهٔ مدیر حفظ می‌شوند. هر نوبت ۸ سؤال منتشرشده (در بانک کوچک حداقل ۳) با اولویت سؤال‌های غایب در نوبت قبل دارد. کلید و ترتیب در سرور برای همان نوبت ثابت است. حد نصاب، تأیید و قواعد مالی تغییری نکرده‌اند.
- در آکادمی بعد از ثبت نمرهٔ کافی، تأیید مدیر را از پنل مدیریت یا در محیط تک‌نفره با شبیه‌سازی انجام دهید. صفحهٔ فعال در وضعیت انتظار هر ۱۵ ثانیه نتیجه را می‌گیرد. در خانه یا آکادمی بعد از تأیید، جشن براساس شناسهٔ سفارش و آزمون نمایش داده می‌شود. پس از بستن، بازپخش از آکادمی ممکن است. نمایش نشان منتخب در خانه و وضعیت دیده شدن در مرورگر محلی نگهداری می‌شود. نشان‌ها از اطلاعات واقعی باشگاه می‌آیند.
- تست هدر خانه در عرض ۳۲۰، ۳۹۰، ۷۶۸ و ۱۴۴۰، انتخاب نشان در تالار، پنجرهٔ جشن، آزمون و معرفی با دادهٔ آزمایشی Chromium. بیلد npm run build و ۱۲ تست منتخب موفق. فرمان برای محیط محلی با Playwright
  npx playwright test landing.spec.mjs interface.spec.mjs -g 'merit reveal|member hero|mock exam|map and membership|landing respects|public landing|interest form|each world|mock learner|demo concept|mock market|real public entrance'
- php scripts/test-academy-draw.php با ۵۰۰ نوبت و بانک‌های کوچک موفق. php -l برای کدهای تغییر یافته موفق. تست اتصال Laravel/MySQL اجرا نشده است. بازآزمایی در hivadplay_v2_test با php artisan test --filter=PhaseTwoTest.

## کیفیت تصویر هدر
- در / منظرهٔ مستقل ۱۵۳۶×۱۰۲۴ در محدودهٔ تصویر قرار گرفت. در /login و /login#/dashboard نسخهٔ ۱۵۳۶×۱۰۲۴ تصویر شخصیت جایگزین نسخهٔ کوچک شد. فایل‌ها محلی‌اند.
- npm run build و ۱۲ تست منتخب Chromium با همان فرمان بخش ارزیابی موفق بودند. کنترل عرض لندینگ و خانه با دادهٔ نمونه در ۳۹۰، ۱۴۴۰ و ۱۹۲۰ انجام شد.

## پایداری نور انتشار و نشان‌های پنل
- لایهٔ نور متحرک از کارت انتشار حذف شد. در بازی‌های من، یک بازی منتشرشده را باز کنید و هنگام ورود و بازخوانی، سمت چپ کارت را بررسی کنید. نمودارهای دانلود و مالی در همین صفحه هستند.
- در خانه، مسیر پیشرفت نشان‌ها از اطلاعات عضو می‌آید. در تالار دستاوردها روی تصویر نشان قفل یا باز بزنید. انتخاب نشان کسب‌شده برای نمایش در خانه روی همین مرورگر ذخیره می‌شود. ۹ نماد محلی، کارت‌های مأموریت، آکادمی، کیف پول، بازی‌ها، پیام‌ها، جدول‌ها و گزارش‌های مدیریت با ظاهر مشترک به‌روز شدند. قواعد عضویت و محاسبات مالی تغییری نکردند.
- npm run build موفق بود و هشدار اندازهٔ بستهٔ بالای ۵۰۰ کیلوبایت باقی است. در محیط محلی موقت با قالب‌های ساخته‌شده، Chromium و پاسخ‌های شبیه‌سازی‌شده، node_modules/.bin/playwright test -c local-test.config.mjs landing.spec.mjs interface.spec.mjs اجرا شد. هر ۲۸ سناریو موفق بودند. برای اجرای معمول با سرور پروژه از npx playwright test landing.spec.mjs interface.spec.mjs استفاده کنید. تست جدید نور کارت در عرض‌های ۱۴۴۰ و ۳۹۰ فریم‌های ۰، ۲۵۰۰ و ۵۰۰۰ میلی‌ثانیه را مقایسه می‌کند. تست دیگر جزئیات و انتخاب نشان را بررسی می‌کند. تست گزارش بلند پس از بستن پیام دستاورد اجرا می‌شود.
- عرض صفحات خانه، تالار، انتشار، کاربران، کیف پول، بازار و آکادمی در ۳۲۰، ۳۹۰ و ۱۴۴۰ کنترل شد. نمونه‌های تصویری با دادهٔ آزمایشی در docs/preview قرار دارند. بک‌اند و ویندوز در این مرحله تست نشدند.

## نمونهٔ رأی‌گیری در لندینگ
- در /#worlds یک بازی را انتخاب کنید، به یکی از دو پیشنهاد رأی بدهید و پیامد احتمالی آن را ببینید. «تغییر رأی» سؤال را باز می‌کند و «چطور عضو شوم؟» به بخش عضویت می‌رود. این تمرین رأی واقعی ارسال نمی‌کند.
- npm run build و node_modules/.bin/playwright test -c local-test.config.mjs landing.spec.mjs با پیکربندی موقت Chromium و قالب محلی موفق بودند. هر ۵ تست از جمله بررسی شش انتخاب و عدم ارسال POST در تمرین گذشت. عرض ۳۲۰، ۳۹۰ و ۱۴۴۰ در نتیجهٔ رقابت رومیزی بدون اسکرول افقی بررسی شد. پیش‌نمایش در docs/preview/vote1440.jpg است.

## ارزیابی روند ساخت و موفقیت بازی
- در /login#/academy پس از پیش‌نیازها، مرور نکات را ببینید و آزمون تازه‌ای آغاز کنید. ۸ پرسش از ۴۰ سناریوی پیش‌فرض دربارهٔ انتخاب ایده، ریسک، شورا، محدودهٔ تولید، حقوق مشارکت، ماندگاری، هزینهٔ جذب و گزارش انتشار انتخاب می‌شوند. کدهای گروه قبلی برای سازگاری حفظ شده‌اند. easy-update.bat از طریق DemoSeeder متن‌های پیش‌فرض دست‌نخورده را جایگزین می‌کند. ویرایش مدیر، وضعیت انتشار و نسخهٔ ذخیره‌شدهٔ آزمون قبلی حفظ می‌شوند.
- در آزمون فعال، «رد کردن آزمون آزمایشی با نمرهٔ ۸۰٪» فقط برای سفارش دمو در local/testing با HIVAD_DEMO_MODE فعال نمایش داده می‌شود. سرور نمره را ثابت ثبت می‌کند، گزارش ممیزی می‌سازد و نتیجه در انتظار بررسی می‌ماند. در مدیریت آکادمی، بخش بررسی‌ها، برچسب آزمایشی را کنترل کنید.
- npm run build، php -l برای فایل‌های تغییرکرده، php scripts/test-academy-draw.php با ۵۰۰ انتخاب و node_modules/.bin/playwright test -c local-test.config.mjs landing.spec.mjs interface.spec.mjs با ۲۹ تست موفق بودند. مرورگر از پیکربندی موقت و پاسخ‌های شبیه‌سازی‌شده استفاده کرد. تطبیق ۴۰ متن قبلی و اجرای مستقل skipDemo با مدل‌های شبیه‌سازی‌شده برای محیط، مالکیت، سفارش، انقضا، تکرار و نمره بررسی شد. php artisan test --filter=PhaseTwoTest به دلیل نبود vendor و MySQL اجرا نشد. فقط روی hivadplay_v2_test اجرا شود.

## Integrate council voting, topics and community highlights in chat
بازی‌های من ← گفتگوی تمام‌صفحه برای رأی، موضوع پیام و خلاصهٔ سه پیام مفید. مدیریت گفتگو برای سنجاق. php -l و npm run build و ۵ تست Chromium با npx playwright test interface.spec.mjs -g "vote|chat|council" با تنظیمات محلی و API شبیه‌سازی‌شده موفق بودند. اجرای دیتابیس در این محیط ممکن نیست.

## Compare approved options with production estimates and media
مدیریت مراحل ← فرم گزینه برای زمان، پیچیدگی، مزیت و محدودیت. شورای بازی ← مقایسه گزینه‌ها. php -l و npm run build و npx playwright test interface.spec.mjs -g "member vote|active game" با تنظیمات محلی و API شبیه‌سازی‌شده، دو تست موفق شامل مقایسه در ۳۹۰ پیکسل.

## Show launch checks and next steps and suppress reminders after voting
بازار ← جزئیات بازی برای شرایط شروع، مأموریت برای انتظار و گام بعدی، شورا برای تعریف درصدها و اعتبار انتخاب قبلی. php -l و npm run build و npx playwright test interface.spec.mjs -g "market|mission|member vote|active game" با تنظیمات محلی و API نمایشی، چهار تست موفق. یادآوری دورهای مجزا به رأی همان دور وابسته شد.

## Add member playtests, private bug images and production review
تولید ← آزمایشگاه برای انتشار و پایان لینک نسخه، بازی‌های من ← پیشرفت و مالی ← آزمایشگاه برای گزارش تصویر و ارزیابی. دسترسی به خود لینک خارجی به تنظیمات میزبان وابسته است. php -l و npm run build و npx playwright test interface.spec.mjs -g "active game|published game|game after refresh|playtest" چهار تست موفق با API نمایشی، شامل ارسال و پیگیری در عرض ۳۶۰. پایگاه آزمایشی در دسترس نبود.

## Celebrate published games with optional credits and downloadable creator cards
بازی منتشرشده ← جشن انتشار برای شمارش معکوس رونمایی، پوستر و تریلر ثبت‌شده، نشان نام‌دار هر پروژه، کارنامه، ثبت یا حذف نام و دانلود تصویر بدون اطلاعات مالی. php -l و npm run build و npx playwright test interface.spec.mjs -g "published game|release lighting" با تنظیمات محلی موفق بود. دو تست شامل دانلود PNG و نور ثابت با API نمایشی.

## Add earned XP, profile frames, missions and quarterly standings
خانه و پروفایل ← پیشرفت، تالار ← انتخاب نشان و قاب، مأموریت و لیگ سه‌ماههٔ میلادی از نام‌های نمایشی مجاز باشگاه. مدیریت باشگاه ← تنظیم وزن‌ها و حد درجه (با اثر روی سوابق). هر درس ۱۰، تأیید آکادمی ۵۰، شورای تکمیل‌شده با رأی ۳۰، عضو متمایز با بازخورد مفید در مرحله تکمیل‌شده ۱۵ و نسخهٔ دارای بازخورد پذیرفته یا رفع‌شده ۴۰ امتیاز دارد. جمع و قاب در xp_profiles هنگام مراجعه همگام می‌شوند. مدیریت گفتگو ← پاسخ رسمی. یادآوری پس از رأی منقضی می‌شود.
آزمون نهایی php -l روی تمام PHPهای تغییرکرده، بررسی مرز هشت درجه با PHP 8.2، npm run build (هشدار اندازه بسته بالای ۵۰۰ کیلوبایت) و node_modules/.bin/playwright test -c local-test.config.mjs landing.spec.mjs interface.spec.mjs با Chromium و API نمایشی موفق بود. هر ۳۱ تست از جمله رأی مستقیم در چت، مقایسه، ارسال و پیگیری باگ، دانلود کارت و قاب‌های قفل‌شده گذشت. پیکربندی موقت سرور استاتیک در مخزن نیست. اجرای معمول مرورگر با npx playwright test انجام می‌شود. php artisan test --filter=CreatorJourneyTest فقط در hivadplay_v2_test اجرا شود. به دلیل نبود وابستگی‌های لاراول و MySQL اجرا نشد. برای دریافت پنج مهاجرت افزایشی و بیلد از easy-update.bat استفاده شود.

## Replace academy step blocks with a connected RTL progress track
در /login#/academy نشان‌های متصل جای بلوک‌های رنگی را گرفتند. npm run build و npx playwright test interface.spec.mjs -g "exam|learner|merit reveal|skip requests" با تنظیمات موقت Chromium و دادهٔ نمایشی، چهار تست موفق. هدر مرحله ارزیابی در عرض‌های ۳۲۰، ۳۹۰ و ۱۴۴۰ بدون سرریز بررسی شد. تصاویر نمونه در docs/preview/academy-track-*.jpg هستند.

## Transparent result and academy icons (cinematic branch)
اصلاح مستقیم بر پایه e463fa8 شاخه cinematic: حذف تصویر مربعی hp-prize فقط در اعلان‌های GameFeedback و جایگزینی SVG بدون زمینه؛ هاله ملایم پنجره و انیمیشن حفظ شدند. مسیر متصل آکادمی و آیکون‌های آن حفظ و زمینه پرشده نشان‌ها حذف شد. سایر تصاویر و امکانات cinematic، به‌ویژه scripts/easy-run.ps1 و منطق آفلاین vendor/node_modules، دست‌نخورده‌اند. آزمون شفافیت اضافه شد: npx playwright test interface.spec.mjs -g "cinematic feedback and academy track icons"؛ اجرای CI و تست دیداری هنوز تأیید نشده است.

## Transparent shared award artwork and automatic premiere
روی شاخه cinematic: نشان merit و مجموعه awards با SVG خودبسنده و ماسک آلفای واقعی برای حذف زمینه نزدیک مشکی، با حفظ طرح طلایی؛ استفاده در جشن انتشار، کارت دانلودی، آکادمی و باشگاه. تصاویر اصلی بازی و فایل‌های Easy تغییر نکردند. جشن انتشار در نخستین مشاهده داشبورد منتشرشده برای هر عضو/پروژه/تاریخ انتشار در مرورگر باز می‌شود، پس از بسته شدن دیالوگ‌های قبلی؛ تکرار دستی باقی است. شمارش معکوس، کاهش حرکت و صدای موجود حفظ شدند. ثبت نام نمایشی اختیاری باقی است. تست مرورگری آلفای گوشه، نمایش خودکار، عدم تکرار پس از reload و دانلود کارت به‌روز شد؛ CI و بررسی دیداری هنوز اجرا نشده‌اند. ثبت اولین مشاهده محلی است نه همگام بین دستگاه‌ها.

## Shared image crop and profile avatar (cinematic)
- حساب من برای تمام نقش‌ها: انتخاب JPG/PNG/WebP، پیش‌نمایش دایره‌ای، درگ، زوم لمسی دو انگشتی/اسلایدر، چرخش ۹۰ درجه، قرینه افقی، بازنشانی، برش دوباره عکس ذخیره‌شده و حذف. خروجی JPEG 512×512 خصوصی در storage/local؛ عکس اصلی نگه‌داری نمی‌شود. مشاهده عکس محدود به خود عضو و مدیر است؛ انتشار در چت یا باشگاه به‌صورت پیش‌فرض فعال نشده است. تغییر عکس اعضای دیگر از مدیریت اضافه نشده است. مهاجرت افزایشی avatar_path، اعتبارسنجی سمت سرور، audit و حذف فایل قبلی پس از تراکنش؛ عکس هدر و حساب و قاب XP حفظ می‌شود.
- تیم تولید/مدیر: برش مشترک در رسانه گزینه‌ها (سطح‌ساز/گزینه‌سازی)، تولید و گزارش‌ها (تصاویر مستندات)، صفحه انتشار (اسکرین‌شات)؛ نسبت اصلی، مربع، عریض ۱۶:۹، ۴:۳ و عمودی ۳:۴. برای چند فایل، برش هر تصویر اختیاری و جداگانه؛ فایل PDF/ویدئو بدون تغییر. محدودیت سرور و مجوزهای موجود حفظ شدند. هیچ CDN یا وابستگی جدیدی اضافه نشد؛ پردازش Canvas مرورگر، حداکثر ورودی تصویر ۲۰ مگابایت/۴۰ مگاپیکسل و خروجی رسانه تا ۱۹۲۰ پیکسل. تصویر اصلی در صورت انصراف از برش رسانه همچنان قابل بارگذاری مطابق محدودیت سرور است. فایل‌های Easy تغییر نکردند.
- آزمون: php artisan test --filter=ProfileAvatarTest فقط در دیتابیس hivadplay_v2_test؛ npx playwright test interface.spec.mjs -g "profile image editor"؛ npm run build. آزمون‌ها اضافه شده‌اند؛ هنوز اجرا/تأیید دیداری نشده‌اند.

## Compact avatar interaction
در حساب من، کارت ویرایش جداگانه حذف شد؛ خود دایره عکس با آیکون کوچک دوربین، و نیز قاب XP در صفحه حساب عضو، محرک ویرایش هستند. برای عکس خالی مستقیماً file picker و سپس کراپ باز می‌شود؛ تأیید برش خودکار ذخیره را انجام می‌دهد. برای عکس موجود منوی موقت تعویض/برش دوباره/حذف و در خطا تلاش مجدد در همان منو. سایر فرم‌های بارگذاری، API، دیتابیس و Easy دست‌نخورده‌اند. تست مرورگر کلیک واقعی و filechooser و ذخیره خودکار به‌روز شد؛ CI هنوز تأیید نشده است.

## Remaining opaque academy merit reference
The approved academy card still referenced /play-art/merit.webp after the shared transparent assets were introduced. Replaced it with merit-transparent.svg and explicitly removed image backgrounds, borders and shadows. Compared cinematic changes since afa8779: this was the sole remaining direct legacy merit/awards URL in added UI lines. Added a recursive source regression check and an academy badge load/alpha test. Original artwork retained for reference; Easy and all business logic unchanged. CI and visual verification pending.

## Council priority and chat avatar/anchored info (cinematic)
- Voting hierarchy: timeline, choice heading with rules Info, lightweight comparison, ballot cards, then optional contribution (collapsed even in legacy capital windows) and history. Full comparison and financial confirmation preserved; admin rules remain expanded. No voting math or financial logic changed.
- Chat: avatar URL returned only for visible messages, image endpoint requires existing room read permission and visible author message; hidden messages return no avatar, private no-store. Original self/admin profile endpoint unchanged. No avatar file path exposed. Initial fallback for missing/failed image. Chat Info only uses a compact viewport-clamped popover anchored to message button, reposition on scrolling/resizing and close when anchor leaves chat viewport. Other help retains original top placement; sealed ballot privacy unchanged.
- Added room access/hidden-message tests and browser avatar, fallback and anchored popover checks. CI and visual mobile acceptance pending. Easy files unchanged.

## Investor roster and hidden lobby controls (cinematic)
- فهرست جمع‌شونده سرمایه‌گذاران همان بازی در گفتگو: همه دارندگان مشارکت قطعی مثبت حتی بدون پیام، نام و عکس، رتبه بر اساس وزن رأی شورای جاری یا تعداد انتخاب‌های برنده قطعی همان بازی، وضعیت دارای حق رأی/تماشاگر/منتظر شورا/غیرفعال. اثرگذاری طبق وزن موجود شورا؛ بدون شورا نامشخص. شمارش برد از دور نهایی شورای completed با locked_at و کرسی معتبر؛ رأی جاری یا مبلغ مشارکت دیگران افشا نمی‌شود. API مستقل مجاز برای همان اتاق، عکس roster مجزا از عکس پیام، کنترل مالکیت پروژه، بارگذاری هنگام بازکردن و به‌روزرسانی هر ۳۰ ثانیه در حالت باز. تاریخچه رأی مخفیِ نهایی به شکل جمع تعداد برد قابل مشاهده است، نه گزینه‌های فرد در هر شورا.
- فیلتر موضوع، انتخاب موضوع بالای فیلد پیام، برچسب موضوع و گروه‌های اختصاصی در UI با lobbyEnabled=false مخفی هستند؛ ساختار و API موجود برای سطوح آینده حفظ شده‌اند، ممنوعیت API اضافه نشده. رأی سریع بالای گفتگو (مستقل از لابی) باقی است. هیچ مهاجرت یا تغییر مالی و Easy وجود ندارد. تست php artisan test --filter=PhaseSixTest (فقط hivadplay_v2_test) و آزمون مرورگری گفتگو به‌روز شدند؛ CI و پذیرش دیداری در انتظار.

## Anchor every shared Info popover (cinematic)
تمام ContextHelpها (خلاصه بازی، مأموریت، شورا، چت و سایر مصرف‌کنندگان) از موقعیت ثابت بالای صفحه به پنجره متصل به دکمه منتقل شدند. بالا یا پایین متناسب با فضای آزاد، محدود به viewport و قابل اسکرول داخلی؛ هنگام اسکرول/resize و تغییر viewport موبایل جایگاه به‌روز می‌شود و با خارج شدن آیکون از محدوده دید بسته می‌شود. نوع چت کوچک‌تر حفظ شد؛ راهنمای خودکار فقط وقتی آیکون قابل مشاهده باشد باز می‌شود. Escape، لمس بیرون و دکمه بستن حفظ شدند. تست مرورگری موقعیت در موبایل/دسکتاپ اضافه شد؛ اجرای CI و بازبینی دیداری هنوز تأیید نشده است. Easy، دیتابیس و منطق مالی تغییر نکردند.

## Responsive login card (cinematic)
صفحه /login: فاصله داخلی واقعی قاب Cinematic، عرض منعطف ستون‌ها و فرم، لوگوی وسط در موبایل، حاشیه امن نمایشگر، ورودی و دکمه‌های لمسی و OTP متناسب، امکان اسکرول طبیعی در نمایشگر کوتاه؛ حساب‌های تست در موبایل (تا ۷۶۰px) جمع‌شده و در دسکتاپ مانند قبل باز، انتخاب شماره حفظ شد. آزمون Playwright برای عرض ۳۲۰/۳۶۰/۳۹۰/۷۶۸/۱۴۴۰ و هر دو مرحله موبایل و OTP اضافه شد: npx playwright test interface.spec.mjs -g "login card keeps comfortable". CI/بررسی دیداری هنوز تأیید نشده است. منطق احراز هویت، فایل‌های Easy و دیتابیس دست‌نخورده‌اند.

## Game route blank-screen resilience
Cinematic: /login#/portfolio → stages now resets scroll on route change, renders immediate async-component loading, bounded retry/error recovery with back link, and a retry button for failed /stages data loads. Original URL selection and authorization unchanged. Intermittent blank screenshot not reproduced directly; missing route loading/error UI and scroll reset confirmed in source. Test: npx playwright test interface.spec.mjs -g "game navigation resets scroll". CI/device verification pending. Easy untouched.

## Clear landing and consultation bridge (cinematic)
لندینگ: پیام اصلی ورود به صنعت بازی بدون نیاز به برنامه‌نویسی، مسیر سه‌گام یادگیری/انتخاب بازی/مشارکت، CTA مشاوره رایگان در Hero و فرم موجود؛ تمرین رأی اختیاری، تصاویر و تعاملات حفظ شدند. ثبت فقط موبایل معتبر و رضایت. وبهوک سمت سرور بر اساس قرارداد investment-submit.php ریپوی hivad-studio (name, phone, email, description, page_url؛ فقط HTTPS crm.hivadit.com/api/lead-capture/<secret>، بدون redirect). فعال‌سازی مستقل HIVAD_CONSULTATION_ENABLED و HIVAD_CONSULTATION_WEBHOOK_URL در env سرور؛ پیش‌فرض خاموش. دمو هرگز به CRM ارسال نمی‌شود. ثبت محلی قبل از ارسال، dedup شماره، crm_status و زمان ارسال، نمایش موارد pending برای پیگیری دستی؛ بدون retry خودکار برای جلوگیری از ارسال تکراری در timeout. کلید واقعی در دسترس نبود و ارسال واقعی تست نشد. داده‌های قدیمی demo می‌مانند و خودکار منتقل نمی‌شوند. migration افزایشی، تست Http::fake و مرورگر؛ CI/پذیرش دیداری در انتظار. Easy و منطق مالی بدون تغییر.

### 2026-12-11 — Early membership, journey recovery and private consultation setup
- Public / and /#examples distinguish the initial 5M toman training and membership price from 5M conditional gift credit. The 1+2+2 split is illustrative. Publication on Cafe Bazaar and revenue are conditional. Follow the consultation link to /#interest.
- My games → enter a game. Stage fetch cancels stale requests, bounds each attempt to 10s and retries a transient failure or invalid envelope once. Recovery stays on the selected project. Standalone symbols lose decorative boxes.
- Admin dashboard → مخاطبان و درخواست‌های آشنایی → مشاوره رایگان · CRM هیواد. On HTTPS outside demo, save the CRM capture URL once. It is encrypted in private local storage. Preserve APP_KEY and storage across updates. Existing server environment configuration takes precedence. Disconnect disables panel-configured capture. Demo never sends. A new consent after a demo entry permits a single real submission. Check pending entries manually before follow-up. No secret is provided in source.
- npm run build passed. Playwright landing.spec.mjs and interface.spec.mjs passed 38/38 with local Chromium, built templates served by temporary static harness and mocked APIs. git diff --check, PHP 8.4 php -l on changed PHP files and isolated webhook URL validation passed. Run vendor/bin/phpunit --filter PhaseFifteenTest on local MySQL hivadplay_v2_test (dependencies and MySQL unavailable here). Live CRM delivery and deployment untested.

### 2026-12-11 — Public landing messaging
- Public / hero now leads with the value of entering the games market. /#journey presents market literacy, evaluating opportunities and following development. /#worlds explores genres and player appeal. The public voting simulation and project-by-project allocation examples were removed, including their client-side copy.
- The early membership offer lives at /#examples immediately above /#interest. It distinguishes the 5M toman price from the 5M gift credit after membership approval. The consultation form still submits the chosen topic and explicit consent.
- npm run build and Playwright landing.spec.mjs (6 tests, built Blade templates served by a temporary local harness with a mocked consultation endpoint) passed. Responsive coverage includes 320, 360, 390 and 1440 px. No deployment or live CRM submission.

### 2026-12-11 — Hivad Studio portfolio
- Public landing /#portfolio, before the membership section, uses the original Hivad Studio portfolio cards, category data, filters, and fan carousel. Styles are scoped to the section. Keyboard navigation stays within the carousel and the original Studio link is included.
- Original image URLs remain in use. Cards preserve their original title and icon if an image cannot load. No Studio lead forms or tracking scripts are included.
- Verify with npm run build and Playwright landing.spec.mjs. The local Playwright harness checks navigation, filtering, keyboard behavior, and image failure fallback with blocked external images. No production deployment.

### 2026-12-12 — Game-scoped staff workspace and media
- Admin: فصل‌ها و بازی‌ها → مدیریت بازی → مشخصات، مبالغ و رسانه / سطح‌سازی و مراحل / گفتگوها / گزارش تخلف / امور مالی / گزارش تولید و انتشار. Reports are scoped on the server to the selected project. Older dashboard links with a project open its corresponding tool. The production and finance roles select a game from their own game lists and continue to use the existing role permissions.
- Market introduction accepts either HTTPS links or a cropped uploaded cover (JPEG/PNG/WebP, 10 MiB) and an uploaded video (MP4/WebM, 50 MiB). Uploaded media is stored privately and served to authorized viewers. A selected file takes precedence over its URL. Stage options retain the existing URL and file picker with cropping for images. Release gallery and report images now also accept direct HTTPS links. Run the additive migration before using report media. Server/PHP upload limits apply.
- npm run build and Playwright interface.spec.mjs + landing.spec.mjs passed (40 cases using a local template harness and API fixtures). PHP lint and git diff --check passed. The upload permissions/replacement assertion in PhaseThreeTest needs a run on hivadplay_v2_test with Composer dependencies and a local MySQL instance. No deployment or financial rule change.

### Dedicated game management page
- فصل‌ها و بازی‌ها → مدیریت بازی opens #/admin-game?project=ID. The page fetches only the selected game and hides the market list and totals. The back link and browser back return to the game list. Existing dashboard links with a project are routed to the corresponding game tool.
- سطح‌سازی و مراحل → select a stage → add, edit, confirm removal, or open the media picker on an option. Saving an option opens its media picker. The shared picker supports cropped JPEG/PNG/WebP and MP4/WebM/PDF attachments. Existing HTTPS image and video fields remain.
- Option text, attachments and removal are available for scheduled and preparation decision stages before the entry gate opens. A paused game, previously opened stages, and the production role's approved options remain protected. Option removal detaches media under the stage lock and removes the files after commit. Existing demo restriction on file changes remains. The roadmap editor still protects the committed contract.
- Verification: npm run build, Playwright interface.spec.mjs + landing.spec.mjs with mock API and local template harness, focused admin routing test, PHP lint, and git diff --check. The new OptionMediaTest requires a local MySQL hivadplay_v2_test and Composer dependencies. No deployment.

### Dedicated level management routes (cinematic)
Admin → game → سطح‌سازی و مراحل is a compact level list. Each level opens #/admin-game?project=ID&tool=stages&level=POSITION, with only its operational stage, option/media tools and its own roadmap settings (when present). Back returns to the list; refresh preserves selection. Add opens a new level form, removal is explicit, using the existing roadmap save endpoint; contractual restrictions remain. Existing project details no longer show every roadmap editor; initial game creation still has the template editor. Production role workflow unchanged. No migration, financial changes or Easy changes. Test: npm run build and Playwright interface.spec.mjs -g "admin opens project tools"; test updated, actual CI/visual validation pending.

### Unified image previews and image-first upload controls
- Shared CropFilePicker: local object URL previews for pending images/videos, individual crop/remove buttons on thumbnails, tile-based selection, preview for HTTPS image links in report/release, cleanup on replacement/unmount. Single-image selection opens crop; cancellation preserves previous file. Multiple images can be individually cropped before submission. No new dependencies.
- Admin game details: actual GameCover preview above the form with edit button over it, new cropped cover preview before save, optional URL/default art/remove under compact settings. Existing save API and access locks unchanged. Stage options: media button on image/placeholder and preview for option image URL. Production, release, option gallery and playtest feedback use the common picker. Profile retains circle + crop flow. Existing saved gallery records are not overwritten; remove/add per existing permissions. No migrations, Easy changes or deployment.
- Test: npm run build, Playwright interface.spec.mjs -g "image previews|admin opens project tools". Test added; build/browser execution and visual acceptance pending.

- Game list cover has a direct edit shortcut to the focused game cover; it does not trigger upload on public cards. Browser test checks crop, pending preview, cancel preserving the previous selection and removal without a server write.

### Level creation discoverability and lock explanation
Add level moved inside the level list header, visible even when disabled; focused admin API reports lock reason from any investment record (same as update restriction) or initialized stages. New-level URL displays explicit reason if locked. Backend blocks roadmap changes after operational stages exist to avoid plan/runtime mismatch. Existing funds and stages are never reset. Draft add/delete/save still uses existing endpoint. Browser tests: interface.spec.mjs -g "draft level list|level list shows the add action"; PHP lint and build pending, no deployment/Easy changes.

### Configurable internal decision flow (first executable phase)
- Draft level editor now supports a custom flow builder: optional discussion, optional capital window, mandatory final ballot, independent integer-hour durations, final vote public to authorized project members or secret. Can add/remove optional rows; vote-only works. For no voting, existing report/output level is available. Legacy and compact existing levels retain their behavior. Ordered unique steps (discussion → capital → vote) and total ≤720h validated server-side; persisted inside roadmap.rules.decision_steps and copied to stage rules. Existing financial/roadmap locks preserved. No schema change.
- Custom discussion accepts chat but not ballots; capital is only in its configured window; settlement and automatic progression use existing council machinery. Public final/runoff exposes support and named choices only to authorized room; secret final/runoff retains server-side concealment. Timeline, mission, feedback, test lab advance follow custom deadlines. Existing quorum, runoff and tie resolution preserved. Repeated independent votes or repeated arbitrary phases, standalone discussion-only level, modifying committed plans and custom instructions per internal step not implemented in this phase. Test php artisan test --filter=PhaseFiveTest on hivadplay_v2_test, npm run build, Playwright -g 'draft level list'. Tests authored, execution and visual acceptance pending. Easy untouched. No deployment.

### Fix custom level save and hourly duration
- AdminMarketController::project previously reused the Request variable $r for custom roadmap rules and unset it before the database transaction. Renamed that local reference to $rules, preserving request/media/audit processing.
- Level planned duration now editable in whole hours (1–87600); explicit roadmap.hours is authoritative, days remains a rounded-up compatibility field. Existing day-only records display days×24 and remain unchanged unless the administrator edits duration; committed-plan equality locks remain in place. Admin level index and market roadmap display exact hours. Estimated level duration is distinct from actual council, rest and gate timers; no automatic delivery triggered by this estimate. Overall game production duration remains days. No migration or Easy changes.
- Regression checks: php artisan test --filter=test_custom_flow_is_saved_and_invalid_order_is_rejected (hivadplay_v2_test only); npm run build; Playwright interface.spec.mjs -g 'draft level list'. Tests authored; execution not yet verified. No deployment.

### Multi-question councils (cinematic)
Additive schema stage_questions, nullable stage_options.stage_question_id, question_ballots. Legacy single-choice stages unchanged. After initializing stages, admin level page has question CRUD/order/max choices/winner count/privacy; assign options via existing option editor, media picker unchanged. Questions/options freeze at admission. Up to 20 questions, choices/winners up to 20; all approved options must belong to a question; readiness checks each question and worst-case combined winner cost against stage budget. Voting replaces a question's selection set (empty clears), weight 65+30 split across choices, each question independent. Effective transparency requires both a public question and public council phase; rounded 5-point support and animated rank changes, no secret ballot exposure. Per-question quorum 7; runoff only contested slots at <2-point cutoff, exact second-round tie resolved by admin with audited reason. Results stored per question, legacy scalar winner not fabricated. Demo bots, mission, notifications, roster wins, club XP and stage completion adapted. Added PHP feature/math regression tests; browser interaction and all runtime paths still need verification. No Easy changes or deployment. Test only hivadplay_v2_test, php artisan test --filter=PhaseFiveTest, php artisan test --filter=CouncilMathTest, npm run build. Existing normal update must apply additive migration.

Public rank order derives from the actual weighted tally; displayed support remains approximate. Secret rank order is stripped as well as support. Question order uses editable numeric position, not drag-and-drop; all questions have the existing quorum and are answered within the shared council window.

### Draft levels before game launch
- فصل‌ها و بازی‌ها → افزودن → ذخیره و ادامه به سطوح. Creation stores the default roadmap as editable draft stages and opens the level list. Create another level with ذخیره و ورود به سطح, then register its questions, options and cropped media on that page. Older games without stage records use آماده‌سازی برای ثبت گزینه‌ها once.
- Draft stages have no clocks and are omitted from participant stages and production reports. Launch conditions remain unchanged; successful launch promotes existing draft records in place, keeping questions, IDs and media. Draft roadmap edits synchronize under the project lock. Removing a level with authored options/questions first requires explicit removal of its content.
- npm run build, PHP lint, git diff --check, and 3 focused Playwright scenarios (local mocked API) passed. Laravel feature assertions for pre-launch editing and refused early launch were added to PhaseThreeTest; require local MySQL hivadplay_v2_test and Composer dependencies. Uses existing status field and the existing stage questions migration. No deployment.

### Solo demo fixtures for multi-question voting
- On the guarded solo demo game only, empty decision stages receive example questions and approved options before admission. Stage 3 has three questions (one public single choice, one public two-of-four with two winners, one secret single choice). Stage 4 has two secret questions. A fresh solo seed uses a vote-only secret flow for stage 4. Existing authored options/questions and started games are preserved.
- Seven demo bots use the real ballot rules. Several bots select two options in round one; the member's selections remain manual and can be replaced. The old compact capital window in stage 3 and subsequent reports and simulated release remain available.
- Test flow: on local hivadplay_v2_demo, use the dedicated test member and enter the solo game after a demo participation. Submit each question, change a selection, and advance. New example data appears when an empty decision stage opens. To see the fresh scenario without overwriting an in-progress run, use a fresh demo database. The existing reset also recreates it but clears local demo data.
- PHP syntax and git diff --check passed. Updated tests/Feature/SoloDemoTest.php for multi-choice bot votes, replacement, privacy and end-to-end completion. Run php artisan test --filter=SoloDemoTest against hivadplay_v2_test. MySQL/Composer dependencies unavailable here. No deployment or migration.

### Compact stage chat and dialogs
- Chat header shows the investors icon and server-provided participant count. Removed live/read-only labels and the repeated phase description. Investor roster and moderation reports open as native dialogs. Sort investor influence and wins at the table headers in either direction.
- Active seated members can set, replace or remove reactions outside the discussion window. Message composition keeps the existing phase restriction. Observers, outsiders, hidden messages and self-reactions retain the existing restrictions.
- npm run build, PHP lint, git diff --check and two focused Playwright interface tests passed with mocked APIs. PhaseSixTest includes a backend regression for out-of-discussion reactions on hivadplay_v2_test. It was not executed here because MySQL and Composer dependencies are unavailable.

### Column sorting for users and weekly reports
- مدیریت کاربران: use the arrows on name, mobile, role, level, status or last-login headers. Sorting runs before pagination, keeps active filters, and returns to the first page. Users with no recorded login stay at the bottom when sorting last login.
- نسخه نهایی بازی → جدول اعداد و جزئیات: use the week or numeric column headers. Missing values stay at the bottom. The chart retains chronological order.
- Verified with npm run build, PHP lint, git diff --check and Playwright interface.spec.mjs ('opens chat directly', 'member vote is saved', 'published game uses registered') using mocked APIs. The live MySQL user listing and reaction persistence still require an environment with installed Laravel dependencies. No deployment or migration.

### Production estimates from winning options
- فصل‌ها و بازی‌ها → سطح → افزودن یا ویرایش گزینه: set زمان اجرا (روز) using the existing estimate field. The presentation and single/multi-question ballot show each option's own duration.
- بازار → شناسنامه فرصت, مسیر خلق بازی, and admin level details show the estimate. For each undecided question, sum the fastest and slowest sets of its configured number of winners. A locked result uses only its winners, including multi-question and tie-break results. Fixed levels and levels lacking a complete option estimate use their planned roadmap time. The result is a sequential production estimate and does not drive delivery or include decision windows.
- تنظیمات سطح → روند داخلی سطح → سفارشی: set hours and minutes on each discussion, capital window or vote. Existing hour-only configuration remains valid. Deadlines use the exact duration, with the existing solo demo acceleration. Existing rest, admission and runoff rules remain in place. No schema change.
- Verified npm run build, git diff --check, PHP syntax, direct production-estimate and council-minute assertions, and Playwright 'draft level list' plus 'mock market separates' with mocked APIs. PhaseThreeTest and PhaseFiveTest cover persistence, phase boundaries and post-vote estimates and still require Laravel dependencies and the hivadplay_v2_test MySQL database. No deployment.

### Option execution time in minutes
- فصل‌ها و بازی‌ها → سطح → افزودن یا ویرایش گزینه: enter زمان اجرا (دقیقه). Ballots and option presentations show the exact elapsed estimate in readable days, hours and minutes. Project ranges and final estimates sum exact minutes.
- Additive migration backfills prior day values at 1,440 minutes per day. Legacy API day input still works. The custom decision-flow editor continues to configure discussion, optional capital and final vote separately.
- Verification: npm run build, PHP syntax, direct mixed-minute estimate assertions and git diff --check. PhaseFourTest covers option save, clear and legacy input and PhaseFiveTest covers exact minute totals. Run these against hivadplay_v2_test. No deployment.

### Options grouped under each question
- فصل‌ها و بازی‌ها → سطح: create the question, then use افزودن گزینه in its card. New options inherit the parent question automatically. Edit an existing option to move it, including options left unassigned. The legacy vote is available in گزینه‌های رأی‌گیری ساده when the level has no questions.
- Verified npm run build, git diff --check and Playwright 'draft level list' and 'admin opens project tools' with mocked APIs. No deployment.

### Admin level layout
- فصل‌ها و بازی‌ها → سطوح بازی → سطح: tabs follow configuration, questions/options, execution. Existing decision levels open on content; report-only levels open on execution. New levels show the settings form first. Saving changes to an existing level reloads the content on the same level.
- Entry/budget rules are expandable in settings. Status, timing, participant counts and operational actions live in execution. Draft participant counts and empty media covers are omitted. Option actions wrap on mobile.
- Verified npm run build, git diff --check, and Playwright 'draft level list' and 'admin opens project tools' using mocked APIs. No deployment.

### Question-first ballot content management
- فصل‌ها و بازی‌ها → سطح → سؤال‌ها و گزینه‌ها opens the question list. Create/save questions there, then enter مدیریت گزینه‌ها for a specific question. The option editor appears only inside that question and automatically assigns new options to it. Return to the list to choose a different question.
- Existing options without a question appear behind گزینه‌های قبلی بدون سؤال and can be edited or assigned to a question. Creating standalone options from the managed ballot screen has been removed.
- Verified npm run build, git diff --check and both Playwright tests 'draft level list' and 'admin opens project tools' with mocked APIs. No deployment.

### Staff game build roadmap
- مدیریت بازی → مسیر ساخت بازی is the landing tab after saving or opening a game. Follow the game profile, level structure, question and option preparation, market readiness, launch, execution and release. Each step lists the responsible role and links to its existing tool. Production staff use تولید و گزارش‌ها → بازی → مسیر ساخت بازی; launch remains an admin action governed by the existing demo and eligibility checks.
- Lights reflect saved readiness, stage status and release time. The current level shows the corresponding next task. A visible guide refreshes every 30 seconds and on request. No new workflow transitions or database columns.
- Verified npm run build, PHP syntax, direct roadmap-state assertions, git diff --check and Playwright 'admin opens project tools', 'draft level list' and 'production staff opens the active level' with mocked APIs. The authenticated roadmap endpoint has not been exercised against MySQL here. No deployment.

### Complete build-roadmap sample
- «نگهبانان زاینده‌رود · نمونهٔ ساخت بازی» is added by the local demo seed and appears under فصل‌ها و بازی‌ها → مدیریت بازی → مسیر ساخت بازی. Five levels, four questions and ten approved options include estimates, comparison details and three local concept images.
- The sample has eight dedicated demo participants (09120000041 through 09120000048), a closed market window and sufficient demo funding. It starts as an editable-to-the-extent-allowed set of draft levels, ready for the manager to run شروع اجرای بازی. Decisions, reports and publication are exercised through their normal flows. Re-seeding preserves the sample and existing games. No external payments or deployment.
- npm run build, git diff --check and Laravel smoke checks on an isolated SQLite database named hivadplay_v2_test passed. The smoke run verified repeat seed, market readiness, gate opening, one- and two-winner ballots, and activation of level 4. MySQL was not exercised here.

### Admin early progression and consensus
- مدیریت بازی → مسیر ساخت بازی → سطح → وضعیت اجرا: admins can end rest, close a free or paid admission window early when existing qualification checks pass, shorten the current council window, and settle or count submitted votes through their existing workflows. Later window lengths and past deadlines are preserved; the early action is audited and rejects stale phase requests.
- Before formal ballots and with no unsettled capital, admins can record consensus by selecting the configured number of approved winners per question (or one option in legacy ballots) and saving a reason. The result is identified as consensus and follows the existing level completion rules. Production reports retain their normal workflow.
- Additive migration stores overridden council deadlines; deployment has not been run. Verified PHP syntax, npm run build, git diff --check, Playwright 'admin can advance discussion', and a Laravel smoke run on isolated SQLite hivadplay_v2_test covering early gate, preserved vote duration, stale requests, early count, capital settlement and consensus. MySQL migration not exercised here.

### Recover a ballot blocked by quorum
- مدیریت بازی → سطح جاری → وضعیت اجرا shows actual eligible seats and vote counts for each pending question to admins. If the seated members still qualify, an admin can grant a new voting window without clearing ballots, settled requests or participation. Round-two retry preserves first-round winners and reopens only contested questions.
- Attempting to close a vote early below quorum now leaves it open. Normal expiry can still block a result. Blocked votes do not expose unfinished option scores to members. Reopening is audited and uses the existing demo-only authorization.
- Verified npm run build, git diff --check, PHP lint, Playwright 'admin sees missing quorum', and isolated SQLite hivadplay_v2_test smoke checks for first-round and runoff reopening, vote preservation and progression. No deployment.

### Blank local game-building workshop
- Windows: use easy-update.bat -Workshop to update and start, or easy-run.bat -Workshop for subsequent starts. A separate hivadplay_v2_workshop database, storage directory and session cookie preserve existing demo data. The first start seeds the administrator (09120000001 / 12345) and Academy prerequisites, with no games or seasons. Subsequent starts preserve authored games.
- فصل‌ها و بازی‌ها → تعریف اولین فصل → تعریف اولین بازی: publish both with current participation dates, configure levels and approve the authored options, then open مسیر ساخت بازی → تست مرحله. Each click progresses one action, including simulated participation, admission, discussion, ballots, tally and an explicitly simulated report output. The existing resolution UI handles a tie or blocked vote. Publish an actual test release only after specifying its version and links.
- Verified PHP syntax, git diff --check, npm run build and a Laravel smoke run on the isolated SQLite hivadplay_v2_test database. The smoke run checked the empty seed, a new custom project, eight bots, chat, ballots, level progression, simulated delivery and the disabled-workshop guard. Windows launcher and MySQL were not run here. No deployment.

### Compact option media controls
- مدیریت بازی → سطح → سؤال‌ها و گزینه‌ها → مدیریت گزینه‌ها: each editable option has its own small image-plus control that opens the file picker. Crop, remove pending files, and upload appear as needed after selection. Existing media retain their viewer and compact delete control.
- Verified npm run build, git diff --check and Playwright 'admin opens project tools', including opening the file chooser and selecting a PDF in the option card. No deployment.

### Flexible council windows
- مدیریت بازی → سطح → تنظیمات و زمان‌بندی → الگو → چینش آزاد نوبت‌ها. Add, repeat, move or remove discussion, capital and voting windows before the pinned final ballot. Each window has a title, description, time and independent extra capabilities. Preliminary ballots have separate rounds and respect question confidentiality. Final and runoff ballots are always secret in this mode. The existing 720-hour combined duration remains.
- Legacy rules and running councils retain their behavior. Capital settlement remains an audited gate and extends downstream windows if settlement is delayed. Added a migration to widen round IDs. No deployment.
- Verified npm run build, PHP lint, git diff --check, timeline assertions and Laravel smoke on isolated SQLite hivadplay_v2_test covering 12 windows, simultaneous permissions, preliminary ballot separation, settlement and certified final-stage progression. MySQL migration and browser rendering were not exercised here.

### Draft level execution guidance
- A draft level's execution tab now links to the build roadmap and explains when admission becomes available. In the isolated workshop the first draft also exposes «تست مرحله» directly; server readiness and permission checks still apply.
- Verified npm run build and git diff --check. No deployment.

### Workshop prerequisites feedback
- «تست مرحله» reports each missing level, unpublished game/season, or inactive participation window separately. Links open the game editor, level list or relevant season editor. Existing prerequisites still apply.
- Verified npm run build, PHP lint and git diff --check. No deployment.

### Per-question approval feedback
- مدیریت بازی → سطح → وضعیت اجرا: opening admission or starting council now reports the question, approved count, and required count. Manage approvals via سؤال‌ها و گزینه‌ها → مدیریت گزینه‌ها.
- Verified git diff --check. PHP runtime and local panel were unavailable for execution.

### Workshop preparation budget
- مدیریت بازی → سطح جاری → تنظیمات و زمان‌بندی: in the isolated workshop, a level in preparation with exclusively automated participants can save its option budget. The same transaction updates the runtime rules and roadmap, checks the total against project capacity, and records the change.
- Verified npm run build and git diff --check. PHP runtime and local panel were unavailable for execution.

### Automatic level option budget
- وضعیت اجرا shows the maximum cost of approved winners. For each question it adds the highest costs up to the configured winner count. A legacy ballot uses its highest approved cost.
- Removed manual budget entry. Admission checks the sum of derived level budgets against project capacity. Existing saved budget keys remain readable for compatibility.
- Verified npm run build and git diff --check. PHP runtime was unavailable.

### Ready workshop member accounts
- The guarded local workshop seed adds the standard active members ending in 04, 05, 07 and 08. Re-running the launcher preserves existing accounts and authored game data. Level-two members retain the Academy demo eligibility path.
- Verified git diff --check. PHP runtime and the local login flow were unavailable.

### Dedicated game creation and admin dialogs
- فصل‌ها و بازی‌ها → افزودن بازی opens a dedicated creation page, then continues to the saved game's roadmap. Season forms and the Academy editors and eligibility review open as dialogs.
- Verified npm run build and git diff --check. The browser smoke run could not start because the Chromium executable was missing.

- Academy eligibility review shows a full-width required reason on rejection only and sends no reason on approval. Verified npm run build and git diff --check.

### Game discovery and Persian date pickers
- Members can view published games in published seasons before Academy approval. Participation and wallet access remain gated. The member navigation and discovery page use «فرصت‌های بازی‌سازی».
- All four native date/datetime fields in season, game, finance and weekly production forms use the Persian calendar picker. Existing API date formats are preserved.
- Verified npm run build, git diff --check, and Node checks for Nowruz, the leap-year boundary, and Persian date conversion. Browser and Laravel execution were unavailable.

### Money inputs and duration previews
- Typed amounts in game, level, option, finance and Academy forms display comma grouping and submit integers. Minute inputs show the equivalent duration below the field, including the combined duration of a council window.
- Verified npm run build, git diff --check and Node checks for Persian/Arabic digits, grouping, validation and day/hour/minute conversion. Browser UI was not exercised.

### Admin corrections after participation
- Game and season settings require explicit administrator confirmation when participation already exists. The existing admin audit records the confirmation. Historical investments and their terms snapshots remain intact.
- Level settings remain editable before that level opens, including preparation in an initialized roadmap. The service updates the unopened runtime stage and shifts its rest deadline if the configured rest time changes. An initialized roadmap retains its stage count.
- Verified npm run build and git diff --check. PHP runtime and browser execution were unavailable.

### Discovery roadmap and image zoom
- The discovery game details show a vertical roadmap with estimated duration visible and per-step requirements expandable.
- Content images in game covers, options, file previews, reports, releases, playtest feedback and the landing page open a shared keyboard-operable zoom viewer.
- Verified npm run build and git diff --check. Browser UI was not exercised.

### Admin corrections to council content and full image display
- مدیریت بازی → محتوای رأی‌گیری: administrators can confirm a warning to edit questions, options and media after members have been admitted. When a council exists, copy and media remain editable while ballot rules, approved option membership and cost/time are preserved. Destructive question/option removal remains limited to before admission.
- Council start revalidates the derived budget after any pre-council edits. The image viewer opens in an uncropped fit-to-window view and offers «نمایش کامل» to return to it.
- Verified npm run build and git diff --check. PHP runtime and browser UI were unavailable for execution.

### Timed transitions without page reload
- Discovery refreshes expired opening/closing countdowns automatically using effective season and game dates. Stage execution and member journey refresh automatically, and an expired Academy attempt refreshes its displayed status.
- The existing ten-second scheduler now processes the isolated workshop database. Ready games start when participation closes or fills; expired rest and admission, council start and final counts use the existing service checks. Production reports retain their normal flow.
- Verified npm run build, git diff --check and Node assertions for effective opening and closing times. Local Laravel scheduler and browser execution were unavailable.

- Option cards always show the admin edit action. If the gate has opened, clicking it presents a confirmation dialog before opening the option editor dialog. Verified npm run build and git diff --check.

- Discovery roadmap hides all time values in rows and expanded stage details. The overall game build estimate remains in the game profile. Verified npm run build and git diff --check.

- Member missions distinguish the individual's admission from the shared waiting period, show qualified entrant counts and unmet distribution when relevant, and explain the next transition. Free auto-enrollment also creates a missing eligible membership record. Verified npm run build, git diff --check, and Node mission-state checks. Browser and PHP execution were unavailable.

- The member journey header uses the selected project's saved cover and opens it in the full-image viewer. Verified npm run build and git diff --check. Browser rendering was not exercised.

- Admins can reopen blocked admission before a council exists, with a new deadline. The stage keeps existing memberships and shows qualified count and concentration issues. Verified npm run build and git diff --check. Local PHP execution was unavailable.

- Blocked admission shows the exact qualified count, largest share and required cap to admins, with a direct edit link. The demo/workshop scheduler resumes before council once admission checks pass. Members see the specific reason without amounts. Verified npm run build and git diff --check. Local scheduler execution was unavailable.

### First council turn during admission
- بازی‌های من → مأموریت من: admitted members see the first turn while the admission timer is running. They can review options and post in the existing room when the first turn permits chat. Voting and additional participation use the regular timed council permissions.
- The local scheduler closes admission early when the qualified count and participation distribution meet the existing thresholds. At expiry it starts with the qualified entrants already admitted, even below those early-close thresholds. With zero qualified entrants, the stage remains blocked. The normal council start creates the full turn timer.
- Verified with `npm run build`, `git diff --check`, and Node assertions for admitted members with chat on and off and for observers. PHP and browser execution were unavailable.

### Complete option previews during admission
- بازی‌های من → مأموریت من → شرکت در این مرحله: approved options appear beneath their question with saved description, estimated cost, duration, image and video. Uploaded media uses the shared viewer. Legacy options and day-based estimates remain visible.
- Verified with `npm run build` and `git diff --check`. The member page was not exercised in a browser.

- بازی‌های من → مأموریت من: approved options are visible directly during admission and pending council start. The card explains when voting opens. Entry conditions remain expandable.

- Admission option previews use individual cards with a compact vote status, readable descriptions, and wrapping cost and duration labels. Verified with `npm run build` and `git diff --check`.

- بازی‌های من → مأموریت من → رأی‌گیری: vote confirmation uses a checkmark and tells members they can edit before the deadline. The question ballot shows the member's latest earlier choice when there is no vote in the current round. Each round retains its own tally and visibility. Verified with `npm run build` and `git diff --check`. PHP and browser execution were unavailable.

- مدیریت سطح → شورای تصمیم‌گیری → پایان زودتر رأی‌گیری: the confirmed admin action closes and resolves the final ballot or runoff using the same rules as automatic expiry, including low-turnout defaults. Verified with `npm run build` and `git diff --check`. PHP and browser execution were unavailable.

- مدیریت بازی → سطح‌سازی و مراحل: the level list shows overall completion and links directly to the current execution page. Levels default to execution, with a status summary, the next level and grouped timing details. The execution tab follows the next level when a completion is observed, including after a background refresh. Opening a completed level directly still shows its history. Verified with `npm run build` and `git diff --check`. Live browser and scheduler verification remain pending.

- وضعیت اجرا → دروازه ورود: admins see qualified counts and the share threshold before closing. They can keep admission open or explicitly close and proceed with current qualified entrants. Early closure still requires at least one qualified entrant. The automatic early-close threshold stays in effect. Verified with `npm run build` and `git diff --check`. Live PHP and browser checks remain pending.

- بازی‌های من → مأموریت من → مسیر تصمیم‌گیری: all configured turns are visible with their current, finished or upcoming status and chat, vote and participation availability. Dates stay in an expandable section. Member mission actions follow the configured permissions, including turns with all actions closed. Verified with `npm run build`, `git diff --check`, and Node assertions for mixed and closed turns. Mobile browser rendering was not exercised.

- گزارش تولید و انتشار: independent build updates can be drafted by staff and published by administrators throughout the project, including multiple updates in the same week. Weekly reports retain their revision and financial tracking. Explicit final publication makes the approved profile and its media available to guests under /games. Existing member-only releases can be published publicly from the release form. Apply the additive production update migration before use. Verified with `npm run build` and `git diff --check`. The Feature test covers multiple same-week updates, weekly metric isolation, and guest release access. PHP and the database were unavailable to run it.

- مدیریت بازی → پنل آزمایش: in the isolated local workshop, create a fresh run of the selected game with copied draft levels, options, questions, default winners, and option media. Previous runs and source data are preserved. The panel steps through synthetic funding, admission, conversations, votes, capital requests, reports, and a private release preview. Runs are excluded from discovery, ordinary investment and public publication. Verified with `npm run build` and `git diff --check`. PHP and database execution were unavailable.

- Windows launchers apply pending Laravel migrations before seeding and starting services. Use `easy-update.bat -Workshop` for the workshop database, or omit `-Workshop` for the demo database. The report/release migration can resume after a partial MySQL schema change. Verified with `git diff --check`; Windows PowerShell and PHP/MySQL were unavailable here.

- The member XP indicator uses a rounded gold progress bar on a dark track, with the rank and XP value readable separately. The accessible native progress element remains. Verified with `npm run build` and `git diff --check`; visual browser testing was unavailable.

- Windows workshop reset: after pulling the branch, run `easy-run.bat -ResetRoadWorkshop`. With services stopped and pending migrations applied, the guarded CLI command replaces application data only in the local `hivadplay_v2_workshop` database. Season 1, Teh-e Jadeh with four draft build levels, six options and the images from the design conversation, and demo accounts are seeded together in a transaction. Normal starts preserve data. The demo database is outside the reset scope. Verified with `git diff --check` and ImageMagick dimension checks for all seven WebP assets. PHP, MySQL and Windows PowerShell were unavailable to run the reset here.

- مدیریت بازی → کاور، رسانه و گزینه‌ها: accept the bundled Teh-e Jadeh images and, in the local Laravel environment, loopback HTTP links. The forms accept and preview bundled relative paths. Verified with `npm run build` and `git diff --check`. Local PHP/API execution was unavailable.

- Workshop Teh-e Jadeh now seeds all roadmap fields required by the game editor and a positive build duration. An additive migration fills missing fields in the previously seeded game and its runs, preserving their decisions and progress. Verified with `git diff --check`. PHP/MySQL were unavailable to run the migration.

- مدیریت بازی → پنل آزمایش: the single-game admin response now reports workshop availability, so opening the dedicated management page enables the panel inside the local workshop. A copied run links back to its source panel, and the normal demo shows the workshop launch command. Verified with `npm run build` and `git diff --check`. The live PHP response was not exercised.

- پنل آزمایش: once simulated funding creates participants, the guarded admin response shows an actual workshop member and a link to that run's member journey. A private window preserves the separate admin session. Member OTP login retains the numeric game destination. Verified with `npm run build` and `git diff --check`. The two-session flow was not exercised against PHP/MySQL.

- پنل آزمایش → نمای کاربر آزمایشی: the direct button switches between the two local loopback hostnames so a new tab gets a distinct session cookie. The original-host link remains available for private browsing. Verified with Node URL assertions, `npm run build`, and `git diff --check`. Live browser login and Windows localhost resolution were not tested.

- شورای تصمیم‌گیری: public support cards show weighted shares and a voter-name dialog. Turns without voting show the latest public round when available. Secret rounds and explicitly secret questions return neither named voters nor live support, including to admins. Verified with `npm run build` and `git diff --check`. Regression cases for public carry-over and secret payloads were added to PhaseFiveTest, but PHP/MySQL and live browser execution were unavailable.

- شورای تصمیم‌گیری → افزایش مشارکت: demo increases now commit immediately in request order, debit the wallet and update both project investment and council weight in one transaction. Existing individual limits and capacity apply, and pre-existing held requests retain reserved capacity until settlement. Duplicate submissions are idempotent and end-of-turn settlement skips committed increases. The member card displays the updated share and weight. Verified with `npm run build` and `git diff --check`. The PHP integration test was updated, but PHP/MySQL execution was unavailable.

- پنل آزمایش → افزایش مشارکت: a new isolated run adds one participant when equal initial shares would exactly fill the configured individual cap and the budget permits it. Current runs can open their own share settings. The member mission suppresses the impossible contribution action and the council shows the server's blocking reason. Verified with `npm run build`, `git diff --check`, and Node checks for blocked, available, and mixed vote turns. Live PHP/MySQL was unavailable.

- افزایش مشارکت now quotes the amount permitted by the game, round and available wallet credit. The amount button is the explicit confirmation, and the server receipt or an error remains visible beside the control after submission or refresh. Members with insufficient credit get a wallet shortcut. Verified with `npm run build` and `git diff --check`; the PHP receipt assertion could not run without PHP/MySQL.

- پنل آزمایش → ورود اعضای آزمایشی: one workshop step admits members, closes the gate, and starts the first council turn in the same transaction. A production-only level proceeds to its output form. An already-closed run can still use the separate council start action. Verified with `npm run build` and `git diff --check`; live PHP/MySQL was unavailable.

- Public option cards group support percentage and the voter-count button beside each other. The shared support meter stays visible when details are expanded or collapsed. Published question results show their aggregate meter. Verified with `npm run build` and `git diff --check`; browser rendering was not exercised.

- مسیر تصمیم‌گیری: a right-side vertical timeline highlights the current turn and fills the segment toward the next turn over the current window. The next light waits for the server-confirmed phase. Verified with `npm run build`, `git diff --check`, and two Playwright-run timing tests (`test -g 'council timeflow'`). Browser rendering was not exercised.

- مأموریت من / شورای تصمیم‌گیری: when a demo capital round ends, an authorized member or admin refresh can close it automatically even when the scheduler does not process the workshop run. Prior holds use the existing transactional settlement, immediate increases are skipped, and delayed flexible rounds preserve the next turn's duration. Paused games are left for the admin to resume. Verified with `npm run build`, `git diff --check`, and Node assertions for the mission copy and paused state. Run `php artisan test --filter=PhaseFiveTest` on the test database to verify both fallback paths. PHP/MySQL were unavailable here.

- مأموریت من → نتیجهٔ مراحل / سوابق و مالی: final decisions retain each question's winners and unselected options, including after the council advances and after the game finishes. The latest decision opens by default. The result celebration uses the same outcomes for both a live council response and a journey refresh.
- بازار بازی و شورای تصمیم‌گیری: the first participation confirmation shows the server-recorded amount and stays on screen until continued. Paid stage entry and successful capital increases receive a distinct confirmation. The council shows the member's rank by current vote weight, with equal weights sharing the same rank. The increase confirmation includes the change in vote weight and any rank gain. No new voting weights or rewards are assigned. Verified with `npm run build`, `git diff --check`, server-rendered Vue history fixtures, and Node assertions for per-question and single-choice results. The Playwright case `final stage decisions` could not start because the Chromium binary was missing. PHP/MySQL execution was unavailable.

- مأموریت من → شورای تصمیم‌گیری: the member's saved selections in single-option and question ballots have a mint “انتخاب شما” badge, a static neon frame, and a short light sweep on selection. The gold leader badge stays separate. Reduced-motion preferences keep the badge and frame visible without animation. Verified with `npm run build`, `git diff --check`, Vue SSR ballot fixtures (multiple selections, private voting and staff view), and a CSS reduced-motion assertion. The existing Playwright vote-switch case now checks that the badge moves to the saved choice. Chromium was unavailable to run the browser case.

- ورود → دریافت و تأیید کد پیامکی: same-session retries during the cooldown reopen a valid code without sending another SMS or resetting its expiration. Other sessions get the remaining wait from the server; a failed send starts a 15-second retry window. A per-mobile cache lock serializes delivery across browser sessions. The existing send and verification ceilings still apply. The login buttons show retry countdowns using server headers and elapsed wall time. Verified with `npm run build`, `git diff --check`, and Node assertions for the API error and Retry-After handling. Added cases to `php artisan test --filter=PhaseOneTest` and `playwright test -g 'SMS cooldown'`. PHP/MySQL and Chromium execution were unavailable here.

- فرصت‌های بازی‌سازی: the available-credit card uses a clear balance, a gold wallet link, and a separate refresh control with a loading state. Mobile places refresh next to the balance and both links in the row below. Verified with `npm run build`, `git diff --check`, and Vue template and responsive CSS assertions. The visual layout was not checked in a browser.

- مدیریت فصل‌ها و بازی‌ها → مدیریت بازی → داشبورد بازی: the new default game view polls every five seconds while visible. It shows the current level and council turn, deadline, active channels, aggregate turnout, admission conditions, capacity and increases, a paginated current roster, and the latest 40 significant game events. Event sources include membership entry, confirmed investments and increases, stage and council transitions, chat activity, and published production reports. The admin-only endpoint omits ballot selections and chat text. Verified with `npm run build`, `git diff --check`, Vue template compilation and route placement checks. Added integration coverage in `php artisan test --filter=PhaseFiveTest` and the browser case for scoped game management. PHP/MySQL and Chromium were unavailable here.

- پنل آزمایش → داشبورد اجرای آزمایشی: the workshop links directly to the dashboard for the run it is advancing. The source-game dashboard links to the latest run, and a run dashboard identifies itself and links back to its source workshop. The two rosters stay scoped to their own projects. Verified with `npm run build`, `git diff --check`, and Vue template/link checks. Added a case in `php artisan test --filter=PhaseFiveTest` for the source and run rosters. PHP/MySQL were unavailable here.

- بازخورد اعضا: confirmed wallet top-ups open a focused receipt with the server-confirmed credit and balance, a short count-up and sound, and Escape/continue controls. Replay of the same ledger entry in the session is suppressed. Academy completion shows progress, course completion and qualifying exam submission have their own feedback, and sending playtest feedback has a short acknowledgment. Merit reveal shows both the actual membership gift and the remaining gift balance. The inbox also records a wallet-linked gift notification. Reduced-motion and sound preferences apply. Verified with `npm run build`, `git diff --check`, and Node assertions for rejecting invalid credits and deduplicating a confirmed receipt. Added browser assertions for the wallet, gift, and exam flows and feature assertions in PhaseTwoTest. Chromium and PHP/MySQL were unavailable here.

- کیف پول → شارژ آزمایشی: the wallet opens its own receipt dialog straight from the confirmed top-up response. The latest top-up can be opened again from the wallet after closing the dialog or reloading, with no repeat charge. The browser regression `wallet opens the charge receipt` passed in Chromium at a 360 px viewport with a 100,000,000-toman credit, a failed attempt, the animated amount, a reload, and Escape dismissal. The academy demo-skip browser case also passed. Both browser cases used mocked API responses. Verified with `npm run build` and `git diff --check`.

- کیف پول → پیش‌نمایش دیالوگ شارژ: demo members can preview the same animated receipt with an explicitly hypothetical balance, including accounts where top-up is unavailable. Preview makes no financial API call. Verified with `npm run build`, `git diff --check`, and Chromium fixtures for the actual receipt and demo preview, including the non-demo visibility check.

- کیف پول → رسید ثبت شارژ: the wallet keeps the pending request key per account in the browser session until the member dismisses the confirmed receipt. If a response is interrupted, a wallet refresh matches the exact ledger reference and restores the receipt without posting another top-up. Verified with `npm run build`, `git diff --check`, and three Chromium tests covering the confirmed charge, the demo preview without a POST, and a committed charge whose response never arrives before page reload. Browser API responses were mocked.

- پنل آزمایش → نمای کاربر آزمایشی: the member journey identifies workshop runs and refreshes the visible view every three seconds, including immediately on return to the tab when idle. Returning preserves the selected run and fetches the latest stage and council phase without relaxing vote secrecy. The journey response is private and no-store. Verified JavaScript syntax and refresh behavior with simulated timing. Vite, PHP and browser checks were unavailable because the execution environment failed to connect.

- پنل آزمایش → اجرای تازه از ابتدا: new copied workshop runs create dedicated accounts at the funding step, keeping their wallet and journey separate from previous runs. Previous runs keep their recorded history. The panel identifies the run and provides the new viewer's login, while a viewer opened under the old account can explicitly switch accounts without losing the target link. Added a two-run test to PhaseFiveTest. Vue script syntax and navigation wiring were checked. The execution environment failed to connect, so Vite, PHP/MySQL and browser tests were unavailable.

- پاک‌سازی اجراهای آزمایشی: `easy-run.bat -ClearWorkshopRuns` stops the local services, uses the workshop database, and deletes generated runs and their stage, council, chat, production and participation records. Source games, seasons and member accounts remain. Past wallet and audit history remains available, with wallet rows detached from deleted investments. After the launcher restarts, create the next run from the source game's workshop panel. Checked PHP syntax with an 8.3 parser, the launcher's operation order, and `git diff --check`. The two-run deletion and recovery case was added to PhaseFiveTest. PHP/MySQL and Windows PowerShell were unavailable to execute the cleanup here.

- بازی‌های من → مأموریت من: the first production stage uses «در انتظار شروع» during preparation, with a countdown labeled «تا پایان آماده‌سازی برای شروع». The timer help states when entry opens, and the portfolio tile uses the same status. Later stages keep their preparation and rest labels. Verified with `npm run build`, `git diff --check`, and Node assertions for first-stage preparation, an expired deadline, later-stage preparation, and admission. Updated the timer case in `tests/Browser/interface.spec.mjs`.

- بازی‌های من → مأموریت من → مشاهده گزینه‌های رأی: the voting shortcut scrolls to and focuses the actual option list after the council loads. Member cards use less vertical space, with the crown and personal selection badge inline on question cards. Support, voter count, and voting controls remain accessible with details collapsed. Verified with `npm run build`, `git diff --check`, the mission routing case, and the 360 px Chromium case `mission vote shortcut focuses the compact option list after the council loads` with mocked API responses.

- بازی‌های من → مأموریت من → گزینه‌های رأی: the insufficient-turnout rule and configured defaults are available through the question's info button, beside the choice limit. The rule is hidden until opened and final outcome explanations remain visible. Verified with `npm run build`, `git diff --check`, and the 360 px Chromium case `mission vote shortcut focuses the compact option list after the council loads`, including opening and closing the help.

- بازی‌های من → مأموریت من → رأی‌گیری: member ballots with a single question show its title without a question counter, arrows, or numbered steps; multiple questions keep «سؤال n از m». Staff navigation is unchanged. Optional vote instructions and legacy insufficient-turnout and support explanations open via the existing Info component; saved/busy states, conditional warnings, outcome explanations and voting logic are preserved. Verified by Vue SFC script/template compilation of both changed components and SSR fixtures (single member, multiple member, staff, initial, saved, busy; child components stubbed). Full Vite build, live mobile browser test and integration tests were not run because the repo clone was unavailable. Review one-question and multiple-question ballots and Info open/close at 360px. Ported to codex/hivadplay-cinematic at the owner's request, without deployment.

- بازی‌های من → نتیجهٔ نهایی مرحله: the council view and journey snapshots share an account-scoped result reveal. Final results take priority over other feedback, survive automatic stage progression and reload until acknowledged, and wait for a hidden tab to return. The modal distinguishes a win, partial win, loss, or no recorded final choice, and shows the winning and personal options. Verified with `npm run build`, PHP 8.3 syntax parsing, `git diff --check`, and the four Chromium cases matched by `final level decision|member vote is saved|long decision results|mission vote shortcut`. Browser tests used mocked API responses. PHP/MySQL integration was unavailable.

- مدیریت بازی → سطوح → گفتگوی سطح: administrators can start conversations in started levels and post as «تیم هیواد». Members and administrators can compose an emoji or one cropped private image, with optional text. Images inherit room authorization and disappear from viewers when moderated. Tested on a 360 px Chromium fixture and checked PHP 8.3 syntax. Backend tests are `PhaseSixTest` and `TeamPilotTest`.
- cPanel team pilot: `TeamPilotSeeder` seeds only a separate test database, with one configured admin, five distinct members, one game, and four questions in its physics/gameplay level. Only that game uses the five-person quorum. Staging uses webhook login and keeps the fixed local OTP disabled. Setup and smoke tests are in `docs/CPANEL_PILOT.md`. The branch workflow runs MySQL feature tests and packages production Composer dependencies and built assets.

- نصب cPanel → `public/install.php`: an HTTPS-only browser installer consumes a private one-time key, creates settings and database tables, provisions the first five accounts, and disables itself. It rejects an existing independent installation or nonempty database. The sample is titled «ته جاده» in «فصل اول». The five accounts enter as ordinary level-one members and complete standard package registration, assessment, and admin approval. Exam bypass and self-issued trial credit are disabled for this installation. The existing simulated purchase and participation never charge real money. CI includes browser-entry installer smoke coverage via `bash scripts/test-cpanel-installer.sh` and the full five-person flow via `php artisan test --filter=TeamPilotTest`.
