<?php

namespace Database\Seeders;

use App\Models\AdSlot;
use App\Models\AdSlotMedia;
use App\Models\CampaignPackage;
use App\Models\CustomizationOption;
use App\Models\Game;
use App\Models\Inquiry;
use App\Models\InvestmentOpportunity;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DemoAccountsSeeder::class);
        $owner = User::where('email', 'studio@hivadplay.test')->firstOrFail();
        $studio = Studio::create(['user_id' => $owner->id, 'name' => 'Hivad Games', 'legal_name' => 'آینده پردازان هیواد', 'bio_fa' => 'تولیدکننده بازی‌های دیجیتال، واقعیت مجازی و تجربه‌های تعاملی.', 'bio_en' => 'Developer of digital games, VR and interactive experiences.', 'website' => 'https://hivadit.com', 'country' => 'IR', 'city' => 'Isfahan', 'verification_status' => 'verified']);

        $games = [
            [
                'slug' => 'ahmadabad-teahouse', 'title_fa' => 'چایخونه احمدآباد', 'title_en' => 'Ahmadabad Teahouse', 'genre' => 'Casual',
                'short_description_fa' => 'یک بازی سریع و ایرانی درباره مدیریت چایخانه و پذیرایی از مشتریان.',
                'short_description_en' => 'A fast-paced Iranian game about running a teahouse and serving customers.',
                'description_fa' => 'بازیکن در یک چایخانه شلوغ سفارش‌ها را مدیریت می‌کند، چای دم می‌کند و با افزایش سرعت و دقت امتیاز می‌گیرد. فضای شهری و عناصر محیطی متعدد، ظرفیت مناسبی برای تبلیغات و کمپین‌های مناسبتی فراهم کرده است.',
                'description_en' => 'Players manage orders in a lively teahouse, brew tea and earn points through speed and accuracy. Its urban setting offers multiple placements for brands and seasonal campaigns.',
                'platforms' => ['web', 'android', 'exhibition'], 'release_status' => 'released', 'audience' => 'عمومی، ۱۵ تا ۴۰ سال',
                'cover_path' => 'assets/images/game-teahouse.svg', 'play_url' => 'https://hivadit.com/games/ahmadabad', 'declared_players' => 18400,
                'allows_ads' => true, 'allows_investment' => true, 'allows_customization' => true, 'allows_campaigns' => true,
            ],
            [
                'slug' => 'kohnoor', 'title_fa' => 'کوه نور', 'title_en' => 'Kohnoor', 'genre' => 'Puzzle',
                'short_description_fa' => 'پازل نور و مسیر با فضای اسرارآمیز، مناسب کمپین‌های جایزه‌محور.',
                'short_description_en' => 'A mysterious light-path puzzle designed for reward-led campaigns.',
                'description_fa' => 'کاربر با هدایت پرتوهای نور و حل معماها به مراحل بعدی می‌رسد. ساختار مرحله‌ای بازی برای اسپانسر مرحله، جوایز برند و رقابت امتیازی مناسب است.',
                'description_en' => 'Players guide beams of light and solve puzzles. Its level structure supports sponsorships, branded rewards and leaderboard competitions.',
                'platforms' => ['web', 'pc'], 'release_status' => 'released', 'audience' => 'نوجوان و بزرگسال',
                'cover_path' => 'assets/images/game-mountain.svg', 'play_url' => 'https://hivadit.com/games/kohnoor', 'declared_players' => 9200,
                'allows_ads' => true, 'allows_investment' => false, 'allows_customization' => true, 'allows_campaigns' => true,
            ],
            [
                'slug' => 'management-factory', 'title_fa' => 'کارخانه مدیریتی', 'title_en' => 'Management Factory', 'genre' => 'Simulation',
                'short_description_fa' => 'یک تجربه مدیریتی Idle برای تبدیل رفتار کاربر به پیشرفت و پاداش.',
                'short_description_en' => 'An idle management experience that turns engagement into progress and rewards.',
                'description_fa' => 'کاربر کارخانه خود را توسعه می‌دهد، منابع را مدیریت می‌کند و با انجام مأموریت‌ها پاداش می‌گیرد. هسته بازی برای کمپین‌های فروش، آموزش و وفادارسازی قابل تنظیم است.',
                'description_en' => 'Users grow a factory, manage resources and earn rewards through missions. Its core is configurable for sales, training and loyalty campaigns.',
                'platforms' => ['web', 'android', 'ios'], 'release_status' => 'prototype', 'audience' => 'کاربران سازمانی و مشتریان برند',
                'cover_path' => 'assets/images/game-factory.svg', 'declared_players' => 2800,
                'allows_ads' => false, 'allows_investment' => true, 'allows_customization' => true, 'allows_campaigns' => true,
            ],
        ];

        foreach ($games as $index => $data) {
            $game = Game::create(array_merge($data, ['studio_id' => $studio->id, 'status' => 'published', 'is_featured' => true, 'is_demo' => true, 'published_at' => now()->subDays($index * 4)]));
            $this->seedCommercialOptions($game, $index);
        }

        $brand = User::where('email', 'brand@hivadplay.test')->firstOrFail();
        foreach (Game::take(3)->get() as $index => $game) {
            Inquiry::create(['game_id' => $game->id, 'user_id' => $brand->id, 'type' => ['campaign','customization','ad'][$index], 'name' => 'کاربر نمونه '.($index + 1), 'company' => 'برند نمایشی', 'phone' => '09121111111', 'email' => 'brand@hivadplay.test', 'budget_min' => 200000000, 'budget_max' => 900000000, 'message' => 'درخواست نمایشی برای بررسی گردش کار سامانه.', 'status' => ['new','reviewing','qualified'][$index]]);
        }
    }

    private function seedCommercialOptions(Game $game, int $index): void
    {
        if ($game->allows_ads) {
            $poster = AdSlot::create(['game_id' => $game->id, 'title_fa' => 'پوستر محیط اصلی', 'title_en' => 'Main environment poster', 'description_fa' => 'پوستر برند به‌صورت طبیعی در محیط اصلی مرحله قرار می‌گیرد و هنگام بازی در میدان دید کاربر است.', 'description_en' => 'A brand poster naturally integrated into the main level and visible during gameplay.', 'placement' => 'دیوار اصلی مرحله اول', 'placement_scene_fa' => 'کنار مسیر اصلی حرکت بازیکن، پیش از رسیدن به نقطه هدف', 'placement_scene_en' => 'Beside the primary player path, before the goal area', 'media_type' => 'environment_poster', 'format' => '2:3 portrait', 'visibility_seconds' => 12, 'view_frequency' => 'یک بار در هر دور بازی', 'device_targets' => $game->platforms, 'audience_note_fa' => $game->audience, 'technical_requirements_fa' => 'تصویر بدون حاشیه، فضای رنگی RGB و خروجی PNG یا WebP', 'asset_width' => 1200, 'asset_height' => 1800, 'duration_days' => 30, 'estimated_views' => 25000 + ($index * 5000), 'price' => 180000000, 'preview_path' => $game->cover_path, 'status' => 'available']);
            AdSlotMedia::create(['ad_slot_id' => $poster->id, 'type' => 'image', 'path' => $game->cover_path, 'caption_fa' => 'نمای نمونه محل قرارگیری تبلیغ', 'caption_en' => 'Sample placement preview', 'is_primary' => true]);
            $result = AdSlot::create(['game_id' => $game->id, 'title_fa' => 'اسپانسر صفحه نتیجه', 'title_en' => 'Results screen sponsor', 'description_fa' => 'لوگو، پیام کوتاه و فراخوان برند پس از پایان هر دور نمایش داده می‌شود.', 'description_en' => 'Brand logo, message and CTA shown after every completed round.', 'placement' => 'صفحه پایان هر دور', 'placement_scene_fa' => 'پس از ثبت امتیاز و پیش از شروع دور بعدی', 'placement_scene_en' => 'After score submission and before the next round', 'media_type' => 'results_screen', 'format' => '16:9', 'visibility_seconds' => 6, 'view_frequency' => 'پس از هر دور کامل', 'device_targets' => $game->platforms, 'technical_requirements_fa' => 'فایل افقی PNG یا ویدیوی MP4 بدون صدا', 'asset_width' => 1920, 'asset_height' => 1080, 'video_max_seconds' => 6, 'duration_days' => 14, 'estimated_views' => 12000, 'price' => 120000000, 'status' => 'available']);
            AdSlotMedia::create(['ad_slot_id' => $result->id, 'type' => 'image', 'path' => $game->cover_path, 'caption_fa' => 'نمونه صفحه نتیجه', 'caption_en' => 'Results screen sample', 'is_primary' => true]);
        }
        if ($game->allows_customization) {
            foreach ([['branding','لوگو و رنگ سازمانی','Logo and brand colors','simple',7,90000000],['characters','شخصیت‌ها و محصولات','Characters and products','medium',18,260000000],['crm','لیدگیری و اتصال CRM','Lead capture and CRM','advanced',25,390000000],['kiosk','نسخه نمایشگاهی و کیوسک','Exhibition and kiosk build','medium',14,220000000]] as $option) {
                CustomizationOption::create(['game_id'=>$game->id,'key'=>$option[0],'title_fa'=>$option[1],'title_en'=>$option[2],'complexity'=>$option[3],'delivery_days'=>$option[4],'base_price'=>$option[5],'is_available'=>true]);
            }
        }
        if ($game->allows_campaigns) {
            CampaignPackage::create(['game_id'=>$game->id,'title_fa'=>'کمپین سریع مناسبتی','title_en'=>'Quick seasonal campaign','occasion'=>'یلدا · نوروز · افتتاحیه','duration_days'=>14,'capacity'=>20000,'features'=>['برندینگ پایه','ثبت شماره تماس','لیدربورد','گزارش نهایی'],'base_price'=>450000000,'is_active'=>true]);
            CampaignPackage::create(['game_id'=>$game->id,'title_fa'=>'کمپین کامل فروش','title_en'=>'Full sales campaign','occasion'=>'فروش و وفادارسازی','duration_days'=>30,'capacity'=>50000,'features'=>['سفارشی‌سازی پیشرفته','کد تخفیف و جایزه','اتصال CRM','داشبورد زنده'],'base_price'=>890000000,'is_active'=>true]);
        }
        if ($game->allows_investment) {
            InvestmentOpportunity::create(['game_id'=>$game->id,'stage'=>$game->release_status === 'prototype' ? 'production' : 'published_growth','amount_min'=>500000000,'amount_max'=>3000000000,'use_of_funds_fa'=>'توسعه محتوا، بازاریابی و انتشار در پلتفرم‌های جدید','use_of_funds_en'=>'Content expansion, marketing and new platform releases','collaboration_types'=>['revenue_share','publishing','marketing_partnership'],'status'=>'open']);
        }
    }
}

