<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 履修の状態（pending=申請中 / approved=承認 / rejected=却下）と、決まった日時
        Schema::table('timetable_entries', function (Blueprint $table) {
            $table->string('status')->default('pending');
            // 申請中のあいだは空
            $table->timestamp('decided_at')->nullable();
        });

        // W9 までに登録した行は「承認」にする（しないと全員が申請中になり、受講者数が0人になる）
        DB::table('timetable_entries')->update([
            'status' => 'approved',
            'decided_at' => DB::raw('created_at'),
        ]);

        // 授業の定員
        Schema::table('courses', function (Blueprint $table) {
            $table->integer('capacity')->default(40);
        });

        // 管理者（教務課）かどうか
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('capacity');
        });

        Schema::table('timetable_entries', function (Blueprint $table) {
            $table->dropColumn(['status', 'decided_at']);
        });
    }
};
