<?php

namespace Database\Seeders;

use App\Models\{GameProject, MarketSeason};
use App\Services\{BuildWorkshopService, StageService};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RoadWorkshopSeeder extends Seeder
{
    private const ART = '/play-art/teh-jadeh/';

    public function run(): void
    {
        if (!BuildWorkshopService::enabled()) {
            throw new RuntimeException('Road sample is available only in the workshop database.');
        }

        $season = MarketSeason::create([
            'code' => 'road-season-1', 'title' => 'فصل اول',
            'description' => 'فصل آزمایشی ساخت بازی ته جاده.',
            'opens_at' => now()->subDay(), 'closes_at' => now()->addDays(30), 'published' => true,
        ]);
        $game = GameProject::create([
            'season_id' => $season->id, 'code' => 'teh-jadeh', 'title' => 'ته جاده',
            'genre' => 'رانندگی آرکید', 'art' => 'racing', 'cover_url' => self::ART.'cover.webp',
            'description' => 'با نیسان آبی در جاده‌های ایران رانندگی می‌کنید. اعضا ابتدا سناریو و سپس سبک گرافیک نسخهٔ موبایل را انتخاب می‌کنند.',
            'minimum' => 1000000, 'capacity' => 100000000,
            'funding_floor' => 10000000, 'max_percent' => 10, 'duration_days' => 73,
            'risk' => 'medium', 'risk_notes' => 'زمان ساخت به سناریو و سبک گرافیک منتخب بستگی دارد. مبالغ این کارگاه آزمایشی‌اند.',
            'opens_at' => now()->subDay(), 'closes_at' => now()->addDays(7),
            'published' => true, 'paused' => false, 'roadmap' => [
                $this->level('انتخاب ایده و داستان','سناریوی نسخهٔ اول را انتخاب کنید.',35,true),
                $this->level('انتخاب گرافیک','ظاهر بازی موبایل را انتخاب کنید.',5,true),
                $this->level('تولید و آزمایش','نسخهٔ قابل بازی را بسازید و روی موبایل آزمایش کنید.',30,false),
                $this->level('انتشار و درآمد','مشخصات نسخه و لینک دسترسی بازی را آماده کنید.',3,false),
            ],
        ]);

        app(StageService::class)->syncDrafts($game);
        $levels = $game->stages()->get()->keyBy('position');
        $this->question($levels[3], 'نسخهٔ اول بر اساس کدام سناریو ساخته شود؟', [
            ['بار تا سپیده‌دم', 'با نیسان آبی بار میوه را سالم و به‌موقع تحویل دهید.', 'fruit-delivery', 60000000, 35],
            ['آخرین بار', 'در جاده‌های شبانه رانندگی کنید و دربارهٔ مسیر و بار تصمیم بگیرید.', 'night-drive', 65000000, 36],
            ['جام ته جاده', 'در مسیرهای بسته مسابقه بدهید و رکوردتان را بهتر کنید.', 'race', 70000000, 37],
        ]);
        $this->question($levels[4], 'کدام سبک گرافیکی را برای ته جاده می‌پسندید؟', [
            ['واقع‌گرایانهٔ موبایل', 'نیسان معمولی با فرم واقعی و محیط سادهٔ مناسب موبایل.', 'realistic', 20000000, 5],
            ['کمیک و طنز', 'نیسان دفورمه با چرخ‌های پهن و رانندهٔ خپلِ دستمال‌به‌گردن.', 'cartoon', 8000000, 3],
            ['تهران دههٔ ۶۰', 'نیسان آبی میان پیکان‌ها، مغازه‌های آجری و اتوبوس‌های قدیمی تهران.', 'tehran-1360', 11000000, 4],
        ]);
    }

    private function level(string $title, string $description, int $days, bool $decision): array
    {
        $rules = [
            'decision'=>$decision,'flow_mode'=>'compact','rest_hours'=>1,'gate_hours'=>12,
            'council_hours'=>1,'entry_min'=>0,'credit_previous'=>true,
            'late_return'=>false,'late_fee_per_stage'=>0,'option_budget'=>0,
        ];
        if ($decision) {
            $rules['flexible_flow'] = true;
            $rules['decision_steps'] = [
                ['kind'=>'discussion','title'=>'گفتگو و بررسی گزینه‌ها','description'=>'نظر خود را دربارهٔ گزینه‌ها بنویسید.','minutes'=>20,'chat_open'=>true,'vote_open'=>true,'capital_open'=>false,'visibility'=>'public'],
                ['kind'=>'capital','title'=>'افزایش مشارکت','description'=>'در صورت تمایل مشارکتتان را افزایش دهید.','minutes'=>10,'chat_open'=>false,'vote_open'=>false,'capital_open'=>true,'visibility'=>'secret'],
                ['kind'=>'vote','title'=>'رأی‌گیری نهایی','description'=>'رأی نهایی خود را ثبت کنید.','minutes'=>15,'chat_open'=>false,'vote_open'=>true,'capital_open'=>false,'visibility'=>'secret'],
            ];
        }
        return compact('title','description','days','rules');
    }

    private function question($level, string $title, array $choices): void
    {
        $question = DB::table('stage_questions')->insertGetId([
            'project_stage_id'=>$level->id,'title'=>$title,'max_choices'=>1,'winner_count'=>1,
            'visibility'=>'public','created_at'=>now(),'updated_at'=>now(),
        ]);
        $default = null;
        foreach ($choices as [$name,$description,$image,$cost,$days]) {
            $option = $level->options()->create([
                'stage_question_id'=>$question,'title'=>$name,'description'=>$description,
                'image_url'=>self::ART.$image.'.webp','cost'=>$cost,'approved'=>true,
                'estimate_days'=>$days,'estimate_minutes'=>$days*1440,
            ]);
            $default ??= $option->id;
        }
        DB::table('stage_questions')->where('id',$question)->update(['default_option_ids'=>json_encode([$default],JSON_THROW_ON_ERROR)]);
    }
}
