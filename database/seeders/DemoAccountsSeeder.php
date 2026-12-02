<?php

namespace Database\Seeders;

use App\Models\InvestorProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['name' => 'تیم بازی‌سازی هیواد', 'email' => 'studio@hivadplay.test', 'phone' => '09120000000', 'role' => 'owner'],
            ['name' => 'مدیر برند نمونه', 'email' => 'brand@hivadplay.test', 'phone' => '09121111111', 'role' => 'brand'],
            ['name' => 'سرمایه‌گذار نمونه', 'email' => 'investor@hivadplay.test', 'phone' => '09122222222', 'role' => 'investor'],
            ['name' => 'مدیر هیواد پلی', 'email' => 'admin@hivadplay.test', 'phone' => '09123333333', 'role' => 'admin'],
            ['name' => 'کارشناس هیواد پلی', 'email' => 'expert@hivadplay.test', 'phone' => '09124444444', 'role' => 'expert'],
        ];
        foreach ($accounts as $account) {
            User::updateOrCreate(['email' => $account['email']], array_merge($account, ['password' => Hash::make('password'), 'email_verified_at' => now(), 'is_active' => true]));
        }
        $investor = User::where('email', 'investor@hivadplay.test')->firstOrFail();
        InvestorProfile::updateOrCreate(['user_id' => $investor->id], ['investor_type' => 'individual', 'ticket_min' => 500000000, 'ticket_max' => 5000000000, 'currency' => 'IRR', 'verification_status' => 'verified']);
    }
}
