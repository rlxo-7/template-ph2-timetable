<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

// 履修の承認のルール
class ApprovalTest extends TestCase
{
    // テストごとにトランザクションを開き、終わったらロールバックする（timetable_test にデータを残さない）
    use DatabaseTransactions;

    // テストで使う授業。複製したデータに残っている申請に左右されないよう、
    // この授業の申請を消してから定員を決める（消した行もテストの終わりに元に戻る）
    private function emptyCourse(int $capacity = 40): Course
    {
        $course = Course::where('code', 'ST201')->first();
        TimetableEntry::where('course_id', $course->id)->delete();
        $course->capacity = $capacity;
        $course->save();

        return $course;
    }

    // 指定した状態の申請を、新しい学生で1件作る。status は作った後に代入して保存する
    private function makeEntry(Course $course, string $status = 'pending'): TimetableEntry
    {
        $student = User::factory()->create();
        $entry = $student->entries()->create(['course_id' => $course->id]);
        $entry->status = $status;
        $entry->save();

        return $entry;
    }

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    // ---------- 承認画面を開ける人 ----------

    public function test_学生は承認画面を開けない(): void
    {
        $student = User::factory()->create();

        $response = $this->actingAs($student)->get('/admin/entries');

        $response->assertForbidden();
    }

    public function test_管理者は承認画面を開ける(): void
    {
        $entry = $this->makeEntry($this->emptyCourse());

        $response = $this->actingAs($this->admin())->get('/admin/entries');

        // 開けて、申請中の学生の名前が一覧に出ている
        $response->assertOk();
        $response->assertSee($entry->user->name);
    }

    // ---------- 承認 ----------

    public function test_学生が承認リクエストを直接送ると403で拒否される(): void
    {
        $entry = $this->makeEntry($this->emptyCourse());
        $student = User::factory()->create();

        $response = $this->actingAs($student)
            ->from('/entries')
            ->post('/admin/entries/' . $entry->id . '/approve');

        // 403 で止まり、申請中のまま
        $response->assertForbidden();
        $this->assertSame('pending', $entry->fresh()->status);
        $this->assertNull($entry->fresh()->decided_at);
    }

    public function test_管理者が承認すると承認済みになる(): void
    {
        $entry = $this->makeEntry($this->emptyCourse());

        $response = $this->actingAs($this->admin())
            ->from('/admin/entries')
            ->post('/admin/entries/' . $entry->id . '/approve');

        // 一覧に戻り、承認済みになって、決めた日時が入っている
        $response->assertRedirect('/admin/entries');
        $response->assertSessionHasNoErrors();
        $this->assertSame('approved', $entry->fresh()->status);
        $this->assertNotNull($entry->fresh()->decided_at);
    }

    public function test_定員まであと1人なら承認できる(): void
    {
        // 定員2人、承認済み1人 → あと1人
        $course = $this->emptyCourse(2);
        $this->makeEntry($course, 'approved');
        $entry = $this->makeEntry($course, 'pending');

        $response = $this->actingAs($this->admin())
            ->from('/admin/entries')
            ->post('/admin/entries/' . $entry->id . '/approve');

        // 承認でき、承認済みがちょうど定員の2人になる
        $response->assertRedirect('/admin/entries');
        $response->assertSessionHasNoErrors();
        $this->assertSame('approved', $entry->fresh()->status);
        $this->assertSame(2, $course->students()->count());
    }

    public function test_定員に達していれば承認できない(): void
    {
        // 定員2人、承認済み2人 → 満員
        $course = $this->emptyCourse(2);
        $this->makeEntry($course, 'approved');
        $this->makeEntry($course, 'approved');
        $entry = $this->makeEntry($course, 'pending');

        $response = $this->actingAs($this->admin())
            ->from('/admin/entries')
            ->post('/admin/entries/' . $entry->id . '/approve');

        // エラー付きで戻され、申請中のまま。承認済みは2人のまま増えていない
        $response->assertRedirect('/admin/entries');
        $response->assertSessionHasErrors('entry');
        $this->assertSame('pending', $entry->fresh()->status);
        $this->assertSame(2, $course->students()->count());
    }

    public function test_却下した申請は後から承認できない(): void
    {
        $course = $this->emptyCourse();
        $entry = $this->makeEntry($course, 'rejected');

        $response = $this->actingAs($this->admin())
            ->from('/admin/entries')
            ->post('/admin/entries/' . $entry->id . '/approve');

        // エラー付きで戻され、却下のまま。承認済みの人も増えていない
        $response->assertRedirect('/admin/entries');
        $response->assertSessionHasErrors('entry');
        $this->assertSame('rejected', $entry->fresh()->status);
        $this->assertSame(0, $course->students()->count());
    }
}
