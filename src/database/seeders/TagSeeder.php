<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Tag;
use App\Models\Course;

class TagSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //キー＝タグ名、値＝そのタグをつける科目コードの配列
        $tags = [
            '演習あり' => ['CS101', 'PG220', 'DS230','PG120','UX250','BZ120'],
            '少人数' => ['EN101', 'EN102', 'CN100', 'UX250', 'SE300'],
            '英語で実施'   => ['EN101', 'EN102'],
            'レポート評価' => ['IE110', 'SO120', 'HI130', 'LI140', 'CA200', 'ART100'],
            '1年生向け'    => ['CS101', 'EC100', 'IE110', 'EN101', 'PS100', 'LW110'],
        ];

        foreach ($tags as $name => $codes) {
            $tag = Tag::firstOrCreate(['name' => $name]);
            //科目コードに合う授業のidを集める
            $courseIds = Course::whereIn('code', $codes)->pluck('id');
            // 科目コードの数と、見つかった授業の数が違えば警告する（打ち間違いに気づくため）
            if ($courseIds->count() !== count($codes)) {
                $this->command->warn("{$name}：見つからない科目コードがあります");
            }
            //授業とタグをつなぐ（すでにある組は飛ばしない組だけ足す）
            $tag->courses()->syncWithoutDetaching($courseIds);
        }
    }
}
