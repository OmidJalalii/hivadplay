<?php
namespace Database\Seeders;
use App\Models\{MarketSeason,GameProject};
use Illuminate\Database\Seeder;

class MarketDemoSeeder extends Seeder {
    public function run():void {
        if(!app()->environment(['local','testing'])||!config('hivad.demo_mode'))throw new \RuntimeException('Demo seeder disabled.');
        // Relative dates are initialized once; re-running never resets a live demo.
        $season=MarketSeason::firstOrCreate(['code'=>'demo-season-01'],[
            'title'=>'فصل آغازگران','description'=>'فرصت‌های نمونه برای تجربه مشارکت در ساخت بازی. همه داده‌ها و تراکنش‌ها آزمایشی هستند.',
            'opens_at'=>now()->subDays(10),'closes_at'=>now()->addDays(90),'published'=>true]);
        $games=[
            ['light','سرزمین نور','پازل نور و آینه','puzzle',1700000,40000000,30,45,'medium','God of Light','مسیر نور را با آینه‌ها تغییر دهید و دنیایی خاموش را روشن کنید. روایت و گرافیک در شورا انتخاب خواهند شد.',-2,12],
            ['words','نبرد کلمات','کلمات و رقابت','word',1000000,30000000,25,35,'medium','آمیرزا','چالش واژه‌ها، مراحل کوتاه و رقابت اجتماعی؛ نمونه اولیه بر اساس مکانیک‌های شناخته‌شده طراحی می‌شود.',-1,9],
            ['ludo','منچ رویال','بردگیم آنلاین','board',2000000,50000000,30,70,'high','منچرز','یک بازی منچ با اتاق‌های دوستانه و رقابت آنلاین؛ موضوع و تم بصری با مشارکت اعضا انتخاب می‌شود.',2,18],
            ['race','مسابقات شهری','مسابقه‌ای','racing',1500000,45000000,30,60,'high','نمونه‌های مسابقه‌ای top-down','رقابت در مسیرهای شهری با کنترل ساده؛ کیفیت عملکرد موبایل و رفتار حریفان باید اعتبارسنجی شود.',-9,-2],
            ['island','جزیره اسرارآمیز','ماجراجویی','adventure',1200000,36000000,30,55,'medium','پازل‌های ماجراجویی','کشف سرزمین، حل معماها و انتخاب مسیر داستانی. معرفی فرصت موقتاً متوقف شده است.',-3,15],
        ];
        foreach($games as [$code,$title,$genre,$art,$minimum,$capacity,$floorPercent,$duration,$risk,$reference,$description,$start,$end]){
            GameProject::firstOrCreate(['code'=>'demo-'.$code],[
                'season_id'=>$season->id,'title'=>$title,'genre'=>$genre,'art'=>$art,'description'=>$description,'reference_game'=>$reference,
                'minimum'=>$minimum,'capacity'=>$capacity,'funding_floor'=>intdiv($capacity*$floorPercent,100),'max_percent'=>15,'duration_days'=>$duration,
                'risk'=>$risk,'risk_notes'=>'داده نمونه: هزینه تولید، عملکرد فنی، جذب بازیکن و درآمد تجاری نامطمئن‌اند. زیرساخت و مجوز بسته‌های آماده باید قبل از تولید بررسی شوند. هیچ بازده یا بازخریدی تضمین نشده است.',
                'roadmap'=>[
                    ['title'=>'انتخاب ایده و سناریو','days'=>4,'description'=>'انتخاب مسیر میان گزینه‌های امکان‌سنجی‌شده'],
                    ['title'=>'هویت گرافیکی','days'=>6,'description'=>'انتخاب سبک هنری پس از تدوین گزینه‌ها'],
                    ['title'=>'طراحی مکانیک و امکانات','days'=>7,'description'=>'تصمیم درباره امکانات در محدوده بودجه'],
                    ['title'=>'تولید و آزمون','days'=>max(1,$duration-22),'description'=>'ساخت، نمونه آزمایشی و گزارش تیم'],
                    ['title'=>'انتشار و معرفی','days'=>5,'description'=>'آماده‌سازی انتشار و برنامه معرفی'],
                ],
                'opens_at'=>now()->addDays($start),'closes_at'=>now()->addDays($end),'published'=>true,'paused'=>$code==='island'
            ]);
        }
    }
}
