<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 授業の資料（PDF）。ファイルそのものは storage/app/private/materials に置き、ここには場所と名前だけを残す
        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            // 授業や教務課のユーザーを消そうとしたときは、外部キーの既定の制約で止める
            $table->foreignId('course_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->string('title', 100);
            // store() が付けたランダムな名前の保存先
            $table->string('path');
            // アップロードしたときのファイル名（ダウンロードするときの名前にだけ使う）
            $table->string('original_name');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('materials');
    }
};
