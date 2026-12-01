<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //教務課のアカウント
        User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => '教務課',
                'password' => 'password123',
                'is_admin' => true,
            ]
        );
        //SE300の店員を３にする
        DB::table('courses')->where('code', 'SE300')->update(['capacity' => 3]);
    }
}
