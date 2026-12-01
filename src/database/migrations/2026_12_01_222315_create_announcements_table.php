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
        // 授業のお知らせ（休講・教室変更など）。1つの授業に何件でも出せる
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            // 記録として残すため、お知らせがある授業・ユーザーは消させない（cascadeOnDelete を付けない）
            $table->foreignId('course_id')->constrained();
            // だれが投稿したか
            $table->foreignId('user_id')->constrained();
            $table->string('title', 50);
            $table->string('body', 1000);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
