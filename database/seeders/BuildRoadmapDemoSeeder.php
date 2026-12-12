<?php

namespace Database\Seeders;

use App\Models\{AcademyAttempt, GameInvestment, GameProject, MarketSeason, MembershipOrder, MembershipPackage, User, WalletEntry};
use App\Services\{MarketService, StageService};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class BuildRoadmapDemoSeeder extends Seeder
{
    public const CODE = 'demo-build-roadmap';

    public function run(): void
    {
        if (!app()->environment(['local', 'testing']) || !config('hivad.demo_mode')) {
            throw new RuntimeException('Demo only.');
        }

        $paths = [];
        try {
            DB::transaction(function () use (&$paths) {
                $admin = User::where('mobile', '09120000001')->where('role', 'admin')->lockForUpdate()->firstOrFail();
                if (GameProject::where('code', self::CODE)->exists()) {
                    return;
                }

                $mobiles = array_map(fn($number) => '091200000'.$number, range(41, 48));
                if (User::whereIn('mobile', $mobiles)->exists()) {
                    throw new RuntimeException('Sample account collision. Existing accounts were preserved.');
                }

                $season = MarketSeason::create([
                    'code' => 'demo-build-workshop', 'title' => 'کارگاه ساخت بازی',
                    'description' => 'فصل آزمایشی برای تمرین تصمیم‌گیری، تولید و انتشار.',
                    'opens_at' => now()->subDays(14), 'closes_at' => now()->addDays(30), 'published' => true,
                ]);
                $game = GameProject::create([
                    'season_id' => $season->id, 'code' => self::CODE,
                    'title' => 'نگهبانان زاینده‌رود · نمونهٔ ساخت بازی', 'genre' => 'ماجراجویی و معمایی دوبعدی',
                    'description' => 'در یک اصفهان خیالی، دو شاگرد چراغ‌ساز باید با هدایت نور و حل معماهای آب، پل‌های شهر را پیش از سپیده‌دم روشن کنند. نسخهٔ نمونه برای مرورگر موبایل و دسکتاپ طراحی شده و سه معما و حدود ده دقیقه گیم‌پلی دارد.',
                    'reference_game' => 'Monument Valley برای خوانایی معماهای بصری و روایت محیطی',
                    'art' => 'adventure', 'minimum' => 1000000, 'capacity' => 40000000,
                    'funding_floor' => 12000000, 'max_percent' => 15, 'duration_days' => 28,
                    'risk' => 'medium', 'risk_notes' => 'ریسک اصلی، افزایش زمان ساخت در صورت انتخاب گرافیک پیچیده است. تمام مبالغ و اعضای این نمونه آزمایشی هستند.',
                    'roadmap' => $this->plan(),
                    'opens_at' => now()->subDays(10), 'closes_at' => now()->subHour(),
                    'published' => true, 'paused' => false,
                ]);

                app(StageService::class)->syncDrafts($game);
                $this->seedQuestions($game, $admin, $paths);
                $this->seedParticipants($game, $admin, $mobiles);
            });
        } catch (Throwable $error) {
            if ($paths) {
                Storage::disk('local')->delete($paths);
            }
            throw $error;
        }
    }

    private function plan(): array
    {
        $levels = [
            ['سناریو و مکانیک', 4, 'داستان و دو مکانیک اصلی نسخهٔ آزمایشی را انتخاب کنید.', 6000000],
            ['گرافیک و رابط', 5, 'سبک بصری و راهنمای بازیکن را تعیین کنید.', 5000000],
            ['ساخت نمونهٔ قابل بازی', 12, 'نسخهٔ وب با سه معما، کنترل لمسی و ذخیرهٔ پیشرفت محلی تحویل شود.', 0],
            ['آزمون و اصلاح', 5, 'نسخه روی موبایل و دسکتاپ بررسی و خطاهای متوقف‌کننده رفع شوند.', 0],
            ['آماده‌سازی انتشار', 2, 'نسخه، تصاویر و متن معرفی را برای انتشار ثبت و بررسی کنید.', 0],
        ];

        return array_map(function ($level, $index) {
            [$title, $days, $description, $budget] = $level;
            $rules = [
                'rest_hours' => 0, 'gate_hours' => 1, 'council_hours' => 1, 'flow_mode' => 'compact',
                'entry_min' => 0, 'credit_previous' => true, 'late_return' => false,
                'late_fee_per_stage' => 0, 'option_budget' => $budget, 'decision' => $budget > 0,
            ];
            if ($budget > 0) {
                $rules['decision_steps'] = [
                    ['kind' => 'discussion', 'minutes' => 20],
                    ['kind' => 'vote', 'minutes' => 15, 'visibility' => $index === 0 ? 'public' : 'secret'],
                ];
            }

            return compact('title', 'days', 'description', 'rules');
        }, $levels, array_keys($levels));
    }

    private function seedQuestions(GameProject $game, User $admin, array &$paths): void
    {
        $questions = [
            [3, 'در آغاز داستان چه اتفاقی بیفتد؟', 'یک نقطهٔ شروع برای سه معمای نسخهٔ نمونه انتخاب کنید.', 1, 'public', [
                ['خاموشی پل', 'چراغ‌های پل در شب جشن خاموش می‌شوند.', 'هدف بازی از همان ابتدا روشن است.', 'به طراحی یک نمای شب نیاز دارد.', 720, 1000000, 'low'],
                ['نقشهٔ گمشده', 'دو شاگرد یک نقشهٔ ناقص پیدا می‌کنند و دنبال قطعه‌های آن می‌گردند.', 'کشف تدریجی شهر را تقویت می‌کند.', 'به متن و تصاویر بیشتری نیاز دارد.', 1080, 1400000, 'medium'],
            ]],
            [3, 'کدام دو مکانیک ساخته شوند؟', 'هر عضو می‌تواند تا دو مکانیک انتخاب کند. دو گزینه با بیشترین امتیاز ساخته می‌شوند.', 2, 'public', [
                ['چرخاندن آینه‌ها', 'مسیر پرتو را با لمس و چرخش آینه‌ها تغییر دهید.', 'کنترل لمسی ساده و نتیجهٔ فوری دارد.', 'تنوع معما به چیدمان آینه‌ها وابسته است.', 960, 1300000, 'low'],
                ['تنظیم مسیر آب', 'با باز و بسته کردن دریچه‌ها، آب را به چراغ برسانید.', 'با فضای داستان هماهنگ است.', 'بازخورد بصری جریان آب باید خوانا باشد.', 1440, 1800000, 'medium'],
                ['همکاری دو شاگرد', 'برای فعال کردن کلیدها بین دو شخصیت جابه‌جا شوید.', 'معماهای ترکیبی و متنوع‌تری می‌سازد.', 'طراحی و آزمون مسیرها طولانی‌تر است.', 2160, 2400000, 'high'],
            ]],
            [4, 'سبک بصری شهر چه باشد؟', 'خوانایی مسیر نور و زمان تولید را در انتخاب در نظر بگیرید.', 1, 'secret', [
                ['پل‌های گرم و کارتونی', 'رنگ‌های کهربایی، اشکال درشت و سایه‌های ساده.', 'برای صفحهٔ کوچک خوانایی خوبی دارد.', 'جزئیات معماری محدودتر است.', 1440, 1600000, 'low', 'city.webp'],
                ['شهر شناور و خیال‌انگیز', 'فضاهای چندلایه با ارتفاع، مه و معماری خیال‌پردازانه.', 'هویت تصویری متمایزی دارد.', 'ساخت پس‌زمینه‌ها زمان بیشتری می‌گیرد.', 2880, 2800000, 'high', 'skyline.webp'],
                ['جزیره‌های معمایی', 'هر معما در یک فضای کوچک و مستقل طراحی شود.', 'تولید و آزمون هر معما ساده‌تر است.', 'پیوستگی شهری کمتر احساس می‌شود.', 1920, 2100000, 'medium', 'island.webp'],
            ]],
            [4, 'آموزش کنترل‌ها چطور نمایش داده شود؟', 'راهنما باید در موبایل قابل استفاده باشد.', 1, 'secret', [
                ['آموزش در معمای اول', 'اولین معما با اشارهٔ کوتاه محل لمس را نشان می‌دهد.', 'آموزش هم‌زمان با بازی است.', 'معمای اول باید جداگانه طراحی شود.', 480, 600000, 'low'],
                ['راهنمای تصویری اختیاری', 'پیش از بازی، کارت راهنما قابل رد شدن است.', 'پیاده‌سازی سریع و قابل مرور است.', 'ممکن است بازیکن راهنما را رد کند.', 300, 400000, 'low'],
            ]],
        ];
        $stages = $game->stages()->get()->keyBy('position');
        $positions = [];

        foreach ($questions as [$position, $title, $description, $count, $visibility, $options]) {
            $stage = $stages[$position];
            $positions[$position] = ($positions[$position] ?? 0) + 1;
            $id = DB::table('stage_questions')->insertGetId([
                'project_stage_id' => $stage->id, 'title' => $title, 'description' => $description,
                'max_choices' => $count, 'winner_count' => $count, 'position' => $positions[$position],
                'visibility' => $visibility, 'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($options as $row) {
                [$name, $summary, $advantages, $drawbacks, $minutes, $cost, $difficulty] = $row;
                $option = $stage->options()->create([
                    'stage_question_id' => $id, 'title' => $name, 'description' => $summary,
                    'advantages' => $advantages, 'drawbacks' => $drawbacks, 'difficulty' => $difficulty,
                    'estimate_minutes' => $minutes, 'estimate_days' => (int)ceil($minutes / 1440),
                    'cost' => $cost, 'approved' => true,
                ]);
                if (isset($row[7])) {
                    $file = public_path('play-art/'.$row[7]);
                    $path = 'stage-options/'.Str::uuid().'.webp';
                    $paths[] = $path;
                    if (!Storage::disk('local')->put($path, file_get_contents($file))) {
                        throw new RuntimeException('Could not save sample option media.');
                    }
                    DB::table('stage_option_media')->insert([
                        'stage_option_id' => $option->id, 'created_by' => $admin->id,
                        'path' => $path, 'name' => 'تصویر مفهومی '.$name.'.webp', 'mime' => 'image/webp',
                        'kind' => 'image', 'bytes' => filesize($file), 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    private function seedParticipants(GameProject $game, User $admin, array $mobiles): void
    {
        $package = MembershipPackage::where('code', 'complete')->firstOrFail();
        $terms = app(MarketService::class)->terms($game) + ['demo' => true, 'fixture' => true];
        foreach ($mobiles as $index => $mobile) {
            $member = User::create([
                'name' => 'عضو آزمایشی کارگاه '.($index + 1), 'mobile' => $mobile,
                'role' => 'member', 'membership_level' => 2, 'active' => true,
            ]);
            $order = MembershipOrder::create([
                'user_id' => $member->id, 'package_id' => $package->id, 'reference' => (string)Str::uuid(),
                'snapshot' => ['code' => 'complete', 'title' => $package->title, 'price' => 5000000, 'gift' => 5000000, 'training' => true, 'market' => true],
                'payment_mode' => 'demo', 'paid_at' => now(),
            ]);
            AcademyAttempt::create([
                'user_id' => $member->id, 'order_id' => $order->id, 'status' => 'approved',
                'snapshot' => [], 'answers' => [], 'score' => 100, 'pass_mark' => 70, 'expires_at' => now(),
                'submitted_at' => now(), 'reviewed_at' => now(), 'reviewer_id' => $admin->id, 'review_note' => 'نمونهٔ کارگاه ساخت بازی',
            ]);
            WalletEntry::create([
                'user_id' => $member->id, 'order_id' => $order->id, 'kind' => 'gift', 'amount' => 5000000,
                'reference' => 'membership-gift:'.$order->id, 'metadata' => ['demo' => true, 'fixture' => true],
            ]);
            $investment = GameInvestment::create([
                'user_id' => $member->id, 'game_project_id' => $game->id, 'request_key' => (string)Str::uuid(),
                'amount' => 2000000, 'gift_used' => 2000000, 'cash_used' => 0, 'status' => 'committed',
                'purpose' => 'initial', 'terms_snapshot' => $terms,
            ]);
            WalletEntry::create([
                'user_id' => $member->id, 'investment_id' => $investment->id, 'kind' => 'investment_gift',
                'amount' => -2000000, 'reference' => 'investment_gift:'.$investment->id,
                'metadata' => ['demo' => true, 'fixture' => true, 'title' => $game->title],
            ]);
        }
    }
}
