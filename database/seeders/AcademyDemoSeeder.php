<?php
namespace Database\Seeders;
use App\Models\{MembershipPackage,AcademyLesson,AcademyQuestion,MembershipOrder,AcademyAttempt,AcademyProgress,WalletEntry,User};
use Illuminate\Database\Seeder;
use App\Services\TeamPilot;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class AcademyDemoSeeder extends Seeder {
    public function run():void {
        if(!TeamPilot::enabled()&&(!app()->environment(['local','testing'])||!config('hivad.demo_mode')))throw new \RuntimeException('Demo seeder disabled.');
        $packs=[
            ['learn','آموزش سرمایه‌گذاری','دوره آموزشی، شناخت صنعت و آزمون؛ بدون عضویت بازار.',3000000,0,true,false,false],
            ['complete','آموزش + عضویت بازار','مسیر کامل آکادمی و بازار، با اعتبار هدیه مشروط به تأیید صلاحیت.',5000000,5000000,true,true,true],
            ['market','عضویت مستقیم بازار','برای اعضای آشنا با صنعت؛ ارزیابی صلاحیت الزامی است و دوره آموزشی ندارد.',8000000,5000000,false,true,false],
        ];
        foreach($packs as [$code,$title,$description,$price,$gift,$training,$market,$featured])
            MembershipPackage::firstOrCreate(['code'=>$code],compact('title','description','price','gift','training','market','featured')+['active'=>true]);
        $lessons=[
            ['intro','هیواد پلی چیست؟',8,"هیواد پلی بازار تخصصی خلق مشارکتی بازی است. هدف فقط دریافت درآمد نیست؛ تجربه تصمیم‌گیری، خلق محصول، اعتبار اجتماعی و حضور در صنعت بازی نیز ارزش مستقل دارد.\n\nعضویت به معنای تضمین سود یا مالکیت خودکار حقوق فکری نیست. نوع حقوق و سهم درآمد در شرایط هر پروژه مشخص خواهد شد."],
            ['industry','اقتصاد صنعت بازی و ریسک سرمایه‌گذاری',12,"تولید بازی با انتشار و جذب بازیکن تفاوت دارد. موفقیت نمونه مشابه، موفقیت بازی جدید را تضمین نمی‌کند. هزینه تولید، بازاریابی، کارمزد فروشگاه و نگهداری در برآورد اقتصادی اهمیت دارند.\n\nسرمایه‌گذار باید توان پذیرش زیان و محدودیت نقدشوندگی را داشته باشد. افزایش سرمایه نباید صرفاً برای غلبه در رقابت انجام شود."],
            ['journey','از آموزش تا باشگاه صاحبان بازی',10,"سطح یک مربوط به آموزش و سطح دو مربوط به بازار تأییدشده است. پکیج آموزشِ صرف مجوز ورود به بازار نیست. پروژه‌ها مسیر اختصاصی دارند که از قبل نمایش داده می‌شود و تعداد مراحل برای همه بازی‌ها یکسان نیست.\n\nپس از انتخاب پروژه، شوراهای تصمیم‌گیری بر اساس ایده، گرافیک، امکانات و مراحل قبلی تشکیل می‌شوند. در بازه استراحت تیم تولید گزینه‌های قابل اجرا را تدوین می‌کند."],
            ['council','شورا، مذاکره و وزن رأی',15,"اعضا میان گزینه‌های تأییدشده تیم مذاکره و رأی‌گیری می‌کنند. سهم اقتصادی و قدرت رأی متفاوت‌اند. ترکیب آزمایشی ۶۵ درصد وزنی، ۳۰ درصد مساوی و ۵ درصد حق رفع تساوی هیواد است. حق ۵ درصدی در حالت عادی فعال نیست.\n\nافزایش سرمایه فقط در پنجره‌های مشخص و محرمانه انجام می‌شود؛ پیش از رأی نهایی قفل می‌شود. تغییر رأی تا پایان طبق قواعد امکان‌پذیر است."],
            ['scope','بودجه، حدود اختیار و مسئولیت',10,"تیم هیواد مسئول امکان‌سنجی گزینه‌ها، کیفیت اجرا و گزارش‌دهی است. اعضا مسئول انتخاب میان گزینه‌ها و پذیرش ریسک بازار هستند. گزینه خارج از سند محدوده یا بیش از بودجه نمی‌تواند صرفاً با رأی اکثریت تحمیل شود.\n\nنقشه راه مالی از ابتدا مشخص است و نباید یک‌طرفه تغییر کند. سرمایه‌گذار مشاهده‌گر بدون پرداخت مجدد نیز حقوق اقتصادی قبلی خود را حفظ می‌کند."],
            ['money','کیف پول، شفافیت و خروج',12,"اعتبار هدیه با وجه نقد قابل برداشت یکسان نیست. مبلغ پرداختی، سهم اقتصادی و درآمد قابل تسویه مفاهیم جداگانه‌اند. هزینه‌ها و درآمد هر پروژه باید مستقل ثبت شوند.\n\nهیواد گزارش هفتگی حتی در صورت درآمد صفر منتشر می‌کند. خروج یا بازخرید تضمین‌شده نیست؛ شرایط آن به قرارداد، هزینه انجام‌شده و پشتوانه مالی وابسته است. پرداخت و اعتبار این محیط صرفاً آزمایشی‌اند."],
        ];
        foreach($lessons as $i=>[$code,$title,$minutes,$body])AcademyLesson::firstOrCreate(['code'=>$code],['title'=>$title,'minutes'=>$minutes,'body'=>$body,'position'=>$i+1,'published'=>true]);
        $legacy=[
            ['q1','کدام پکیج به‌تنهایی دسترسی بازار نمی‌دهد؟',['آموزش + بازار','آموزش صرف','عضویت مستقیم با تأیید','همه موارد'],1],
            ['q2','آیا موفقیت یک بازی مشابه، درآمد بازی جدید را تضمین می‌کند؟',['بله همیشه','فقط با رأی اکثریت','خیر؛ بازار و اجرای واقعی تعیین‌کننده‌اند','فقط با گرافیک سه‌بعدی'],2],
            ['q3','چه زمانی حق ۵ درصدی هیواد در مدل پیشنهادی فعال می‌شود؟',['در همه رأی‌ها','هنگام تساوی مطابق قواعد','هر بار خرید پکیج','در صورت کمبود اعتبار کاربر'],1],
            ['q4','آیا سرمایه‌گذار می‌تواند قابلیتی خارج از بودجه را با رأی تحمیل کند؟',['بله اگر سرمایه بیشتری داشته باشد','بله در آخرین دقیقه','بله با لایک کافی','خیر؛ محدوده و بودجه محدودیت دارند'],3],
            ['q5','سهم اقتصادی و قدرت رأی چه رابطه‌ای دارند؟',['دو مفهوم مستقل با قواعد مشخص‌اند','همیشه کاملاً برابرند','سهم اقتصادی با لایک محاسبه می‌شود','قدرت رأی تعیین‌کننده سود قطعی است'],0],
            ['q6','اگر فرد به سطح بعد وارد نشود، چه اتفاقی برای حقوق قبلی او می‌افتد؟',['همه حقوق حذف می‌شوند','با حفظ حقوق اقتصادی مشاهده‌گر می‌شود','مجبور به خرید مجدد است','درآمد دیگران را دریافت می‌کند'],1],
            ['q7','اعتبار هدیه چه معنایی دارد؟',['وجه نقد تضمین‌شده قابل برداشت','سود محقق‌شده','اعتبار محدود به قواعد اعلام‌شده','وام بدون ریسک'],2],
            ['q8','اگر بازی درآمد نداشته باشد، بازخرید چگونه است؟',['همیشه تمام پول بازمی‌گردد','از پول بازی دیگر پرداخت می‌شود','به‌صورت خودکار پس از دو ماه','طبق شرایط قراردادی و منابع موجود، بدون تضمین'],3],
        ];
        $bank = require __DIR__.'/academy-bank.php';
        $previous = require __DIR__.'/academy-previous.php';
        $existing = AcademyQuestion::all()->keyBy('code');
        foreach (array_values($bank) as $index => $rows) {
            $topic = array_keys($bank)[$index];
            foreach ($rows as $n => [$prompt, $right, $second, $third, $fourth]) {
                $code = $n ? "$topic-$n" : $legacy[$index][0];
                $fields = ['prompt'=>$prompt, 'options'=>[$right,$second,$third,$fourth], 'correct_index'=>0];
                $old = $existing->get($code);
                if (!$old) {
                    AcademyQuestion::firstOrCreate(['code'=>$code], $fields + ['published'=>true]);
                } elseif ($old->correct_index === 0 && isset($previous[$code]) &&
                    hash('sha256', json_encode([$old->prompt, ...$old->options])) === $previous[$code]) {
                    $old->update($fields);
                } elseif (!$n) {
                    // Upgrade only the exact untouched demo wording. Never republish hidden rows.
                    [, $text, $options, $key] = $legacy[$index];
                    if ($old->prompt === $text && $old->options === $options && $old->correct_index === $key) {
                        $old->update($fields);
                    }
                }
            }
        }
        if(TeamPilot::enabled())return;
        // Keep pre-existing demo level-2 accounts usable. Never overwrite an existing order or approval.
        $pack=MembershipPackage::where('code','complete')->firstOrFail();
        $reviewer=User::where('mobile','09120000001')->where('role','admin')->first();
        if(!$reviewer)return;
        foreach(['09120000005','09120000007'] as $mobile){
            DB::transaction(function()use($mobile,$pack,$reviewer){
                $u=User::where('mobile',$mobile)->where('role','member')->where('active',true)->where('membership_level',2)->lockForUpdate()->first();
                if(!$u||MembershipOrder::where('user_id',$u->id)->exists())return;
                $order=MembershipOrder::create(['user_id'=>$u->id,'package_id'=>$pack->id,'reference'=>(string)Str::uuid(),'snapshot'=>['code'=>'complete','title'=>'آموزش + عضویت بازار','price'=>5000000,'gift'=>5000000,'training'=>true,'market'=>true],'payment_mode'=>'demo','paid_at'=>now()]);
                foreach(AcademyLesson::where('published',true)->get() as $l)AcademyProgress::firstOrCreate(['user_id'=>$u->id,'lesson_id'=>$l->id],['completed_at'=>now()]);
                $snapshot=\App\Services\AcademyDraw::make(AcademyQuestion::where('published',true)->get()->map(fn($q)=>$q->only(['id','code','prompt','options','correct_index']))->all());
                $answers=[];foreach($snapshot as $q)$answers[$q['id']]=$q['correct_index'];
                AcademyAttempt::create(['user_id'=>$u->id,'order_id'=>$order->id,'status'=>'approved','snapshot'=>$snapshot,'answers'=>$answers,'score'=>100,'pass_mark'=>70,'expires_at'=>now(),'submitted_at'=>now(),'reviewed_at'=>now(),'reviewer_id'=>$reviewer->id,'review_note'=>'داده آزمایشی از پیش تأیید شده']);
                WalletEntry::firstOrCreate(['reference'=>'membership-gift:'.$order->id],['user_id'=>$u->id,'order_id'=>$order->id,'kind'=>'gift','amount'=>5000000,'metadata'=>['demo'=>true]]);
            });
        }
    }
}
