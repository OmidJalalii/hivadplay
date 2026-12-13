<?php
namespace Database\Seeders;
use App\Models\User;
use Illuminate\Database\Seeder;
class DemoSeeder extends Seeder {
    public function run():void{
        if(!app()->environment(['local','testing'])||!config('hivad.demo_mode'))throw new \RuntimeException('Demo seeder disabled.');
        if(config('hivad.blank_workshop')){
            if(!\App\Services\BuildWorkshopService::enabled())throw new \RuntimeException('Workshop database guard failed.');
            User::firstOrCreate(['mobile'=>'09120000001'],['name'=>'مدیر کل هیواد','role'=>'admin','membership_level'=>1,'active'=>true]);
            $this->call(AcademyDemoSeeder::class);
            return;
        }
        $rows=[
            ['مدیر کل هیواد','09120000001','admin',1,true],
            ['مدیر تولید','09120000002','production',1,true],
            ['مدیر مالی','09120000003','finance',1,true],
            ['آرمان رضایی','09120000004','member',1,true],
            ['نیلوفر احمدی','09120000005','member',2,true],
            ['کاربر غیرفعال','09120000006','member',1,false],
            ['سامان محمدی','09120000007','member',2,true],
            ['مهسا کریمی','09120000008','member',1,true]
        ];
        foreach($rows as [$name,$mobile,$role,$level,$active])User::firstOrCreate(['mobile'=>$mobile],['name'=>$name,'role'=>$role,'membership_level'=>$level,'active'=>$active]);
        $this->call(AcademyDemoSeeder::class);
        $this->call(MarketDemoSeeder::class);
        $this->call(StageDemoSeeder::class);
        if(app()->environment('local'))$this->call(BuildRoadmapDemoSeeder::class);
        if(\App\Services\DemoLabService::enabled())$this->call(SoloDemoSeeder::class);
    }
}

