# نقشهٔ فایل‌های هیواد پلی

## روش استفاده

1. واژهٔ قابلیت را در همین فایل پیدا کن. برای نمونه `rg -n 'رأی|حمایت' docs/PROJECT_MAP.md`. از ستون مرتبط شروع کن. تغییر متن یا ظاهر معمولاً از UI شروع می‌شود و تغییر دسترسی، وضعیت یا مبلغ از API یا سرویس.
2. برای متن یا رفتار مشخص، همان رشته یا نام تابع را در فایل‌های ردیف با `rg -n -C 3` پیدا کن. اگر نشانی صفحه را داری، مسیرهای `#/` در `resources/js/App.vue` و مسیرهای `/api/v1` در `routes/web.php` هستند. فقط بخش لازم و فراخوانی مستقیم بعدی را بخوان.
3. برای تصمیم قبلی، کلیدواژه را در `docs/PROJECT_STATE.md` جست‌وجو کن و چند خط پیرامون آخرین موارد مرتبط را بخوان. مستندهای `docs/PHASE_*.md` مرجع جزئیات فازهای مربوط‌اند. برای رفتار فعلی، پیاده‌سازی و تست همان قابلیت را بررسی کن.

## نقاط ورود و تست‌های مرتبط

نام‌های کوتاه جدول نسبت به پوشهٔ نوع فایل هستند. `.vue` در `resources/js/components/`، `.js` در `resources/js/`، `.css` در `resources/css/`، کنترلر PHP در `app/Http/Controllers/`، سرویس PHP در `app/Services/` و کلاس تست PHP در `tests/Feature/` است. عبارت‌های انگلیسی ستون آخر برای `-g` در `tests/Browser/interface.spec.mjs` هستند، مگر فایل دیگری ذکر شده باشد.

| قابلیت و واژه‌های جست‌وجو | UI و نقطهٔ شروع | API و منطق | تست نزدیک |
| --- | --- | --- | --- |
| ورود، پیامک، OTP، محدودیت درخواست | `App.vue` در `resources/js/`، `api.js` | `AuthController.php`، `OtpSender.php`، `/auth/request` و `/auth/verify` | `PhaseOneTest.php` |
| بازی‌های من، مأموریت من، تب‌ها، تایمر، نتیجهٔ مراحل قبلی | `MemberJourney.vue` برای تب و پیمایش، `memberJourney.js` برای متن و وضعیت، `GameMission.vue`، `JourneyRoadmap.vue`، `StageDecisionHistory.vue`، `member-experience.css` | `StageController.php` → `StageService.php`، `/stages` | `mission follows readiness`، `mission vote shortcut`، `PhaseFourTest.php` |
| سطح، استراحت، ورود اعضا، حد نصاب، شروع خودکار | سمت عضو `MemberJourney.vue` و `memberJourney.js`، سمت مدیر `StageWorkspace.vue` | `StageService.php`، `StageController.php`، `AdminStageController.php`، `CouncilAutomation.php` و `routes/console.php` برای زمان‌بندی | `PhaseFourTest.php`، `PhaseFiveTest.php` |
| رأی، انتخاب، حمایت، رأی‌دهندگان، محرمانگی، حد نصاب رأی | `CouncilPanel.vue` برای پنل و درخواست، `QuestionBallot.vue` برای سؤال و کارت، `OptionSupport.vue` برای حمایت و رأی‌دهندگان، `council.css` | `CouncilController.php` → `CouncilService.php` و `QuestionCouncil.php`، `CouncilMath.php` برای محاسبه، `/stages/{stage}/council` | `member vote is saved`، `mission vote shortcut`، `PhaseFiveTest.php` |
| نوبت شورا، افزایش مشارکت، تسویه، خط پیشرفت | `CouncilTimeline.vue` و `councilTimeline.js` برای نمایش، `CouncilPanel.vue` برای ثبت | `CouncilService.php`، `QuestionCouncil.php`، `CouncilAutomation.php`، `/stages/{stage}/council/capital` | `council timeflow`، `PhaseFiveTest.php` |
| گفتگو، عکس و برش، ایموجی، آواتار، لایک و گزارش تخلف | `StageChat.vue`، `StageWorkspace.vue` برای گفتگوی سطح مدیر، `CropFilePicker.vue`، `ChatMemberProfile.vue`، `ChatInvestors.vue`، `stage-chat.css`، `stageChatSocket.js` | `StageChatController.php` → `StageChatService.php`، `/stages/{stage}/chat` | `opens chat directly`، `member vote is saved`، `PhaseSixTest.php` |
| مدیریت بازی، داشبورد زنده، رویداد و اعضا | `AdminMarket.vue` برای صفحه و تب‌ها، `AdminGameDashboard.vue` برای داشبورد | `AdminGameDashboardController.php`، `/admin/games/{project}/live` | `PhaseFiveTest.php` با فیلتر `live_game_dashboard` |
| تنظیمات و زمان‌بندی سطح، سؤال، گزینه، تصویر و معرفی | `StageWorkspace.vue`، `DecisionFlowEditor.vue`، `QuestionEditor.vue`، `OptionMedia.vue`، `StageOptionPresentation.vue`، `gameRoadmap.js` | `AdminStageController.php`، `StageService.php`، `OptionMediaController.php` | `draft level list`، `OptionMediaTest.php`، `PhaseFourTest.php` |
| پنل آزمایش، شبیه‌سازی، لینک عضو، اجرای تازه و پاک‌سازی | `WorkshopPanel.vue` و `WorkshopStepButton.vue`، `workshopMemberUrl` در `memberJourney.js` | `AdminStageController.php`، `BuildWorkshopService.php`، `DemoLabController.php`، `DemoLabService.php`، `WorkshopRunCleanup.php` و `routes/console.php` برای حذف | `PhaseFiveTest.php` با فیلتر `workshop`، `SoloDemoTest.php` |
| کیف پول، شارژ، رسید، بازخورد و صدا | `Wallet.vue` و `WalletTopupReceipt.vue` برای شارژ، `GameFeedback.vue` و `gameFeedback.js` برای رویدادها، `GameSoundToggle.vue` | `AcademyController.php` برای موجودی، `MarketController.php` → `MarketService.php` برای شارژ | `wallet opens the charge receipt`، `wallet restores the receipt`، `PhaseThreeTest.php` |
| فصل، فرصت بازی، مشارکت اولیه، سوابق مالی | `Market.vue`، `AdminMarket.vue`، `Portfolio.vue`، `ProjectFinance.vue`، `AdminFinance.vue` | `MarketService.php`، `AdminMarketController.php`، `ProjectFinanceController.php` → `ProjectFinanceService.php` | `PhaseThreeTest.php`، `PhaseSevenTest.php` |
| تولید، گزارش، تست بازی و انتشار عمومی | `AdminProduction.vue`، `ProductionReports.vue`، `Playtest.vue`، `AdminGameRelease.vue`، `ReleasedGame.vue` | `ProductionReportController.php` → `ProductionReportService.php`، `PlaytestController.php`، `GameReleaseController.php`، `ReleaseReadiness.php` | `PhaseEightTest.php`، `CreatorJourneyTest.php`، `GameReleaseTest.php` |
| آکادمی، آزمون، XP، رتبه، اعلان‌ها و پروفایل | `Academy.vue`، `AdminAcademy.vue`، `Experience.vue`، `MemberClub.vue`، `MemberNotices.vue`، `ProfileAvatar.vue` | `AcademyService.php`، `ExperienceService.php`، `ClubService.php`، `MemberNoticeService.php`، `ProfileAvatarController.php` | `PhaseTwoTest.php`، `PhaseNineTest.php`، `PhaseFourteenTest.php`، `ProfileAvatarTest.php` |
| لندینگ، فرم مشاوره، نمونه‌کار | `resources/views/landing.blade.php`، `landing.js`، `landing.css`، `studio-portfolio.js` | `InterestLeadController.php` → `ConsultationCrm.php` | `tests/Browser/landing.spec.mjs`، `PhaseFifteenTest.php` |
| راهنمای ⓘ، حرکت و تنظیمات مشترک ظاهر | `ContextHelp.vue`، `play-motion.css`، `pageMotion.js`، `app.js` برای ترتیب فایل‌های CSS | منطق راهنما در خود کامپوننت. برای محتوای راهنما، فراخوانی آن در صفحه را پیدا کن. | تست مرورگر همان صفحه |

## اجرای هدفمند

- راه‌اندازی ویندوز و دیتابیس کارگاه در `README.md`، `easy-run.bat`، `easy-update.bat` و `scripts/easy-run.ps1`. تعریف فرمان‌ها و زمان‌بندی سرور در `routes/console.php` است. حالت پاک‌سازی را فقط با مجوز و روی دیتابیس کارگاه محلی اجرا کن.
- تنظیمات برنامه در `config/hivad.php`. اگر مسئله به ذخیره یا ساختار داده مربوط است، نام جدول یا فیلد را در `app/Models/` و `database/migrations/` جست‌وجو کن. نقطهٔ شروع داده‌های نمونه `database/seeders/DatabaseSeeder.php` است.
- آزمون بک‌اند نمونه `php artisan test --filter=PhaseFiveTest` روی `hivadplay_v2_test`. برای یک رفتار خاص، نام متد تست را به فیلتر بده. تنظیمات CI در `.github/workflows/phase-01.yml` است.
- آزمون UI نمونه `npx playwright test tests/Browser/interface.spec.mjs -g 'mission vote shortcut'` با برنامهٔ محلی روی `127.0.0.1:8010`. پیش‌نیازهای Playwright در workflow و آدرس در `playwright.config.mjs` ثبت شده‌اند. بررسی ساخت فرانت‌اند با `npm run build`.

اگر فایل یا تستی جابه‌جا شد، همان ردیف را اصلاح کن. تاریخچهٔ تغییرات در `docs/PROJECT_STATE.md` می‌ماند.
