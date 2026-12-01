<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

// 履修の申請と取り消しのルール
class EnrollmentTest extends TestCase
{
    // テストごとにトランザクションを開き、終わったらロールバックする（timetable_test にデータを残さない）
    use DatabaseTransactions;

    // テストで使う授業（テスト用DBに複製した授業データから取る）
    private function course(): Course
    {
        return Course::where('code', 'ST201')->first();
    }

    // 指定した状態の申請を1件作る。status は $fillable に入れず、作った後に代入して保存する
    private function makeEntry(User $student, Course $course, string $status = 'pending'): TimetableEntry
    {
        $entry = $student->entries()->create(['course_id' => $course->id]);
        $entry->status = $status;
        $entry->save();

        return $entry;
    }

    // ---------- 申請 ----------

    public function test_未ログインでは申請できない(): void
    {
        $course = $this->course();
        $before = TimetableEntry::where('course_id', $course->id)->count();

        // ログインせずに申請する
        $response = $this->post('/entries', ['course_id' => $course->id]);

        // ログイン画面に戻され、この授業の申請は1件も増えていない
        $response->assertRedirect('/login');
        $this->assertSame($before, TimetableEntry::where('course_id', $course->id)->count());
    }

    public function test_学生が申請すると申請中が1件できる(): void
    {
        $student = User::factory()->create();
        $course = $this->course();

        $response = $this->actingAs($student)
            ->from('/courses')
            ->post('/entries', ['course_id' => $course->id]);

        // 時間割に移り、その学生の「申請中」の行がちょうど1件できている
        $response->assertRedirect('/entries');
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('timetable_entries', [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'pending',
        ]);
        $this->assertSame(1, TimetableEntry::where('user_id', $student->id)->count());
    }

    public function test_却下された授業には再申請できない(): void
    {
        $student = User::factory()->create();
        $course = $this->course();
        $entry = $this->makeEntry($student, $course, 'rejected');

        $response = $this->actingAs($student)
            ->from('/courses')
            ->post('/entries', ['course_id' => $course->id]);

        // 元の画面にエラー付きで戻され、却下の行は1件のまま、状態も却下のまま
        $response->assertRedirect('/courses');
        $response->assertSessionHasErrors('course_id');
        $this->assertSame(1, TimetableEntry::where('user_id', $student->id)->count());
        $this->assertSame('rejected', $entry->fresh()->status);
    }

    // ---------- 取り消し ----------

    public function test_自分の申請中は取り消せる(): void
    {
        $student = User::factory()->create();
        $entry = $this->makeEntry($student, $this->course(), 'pending');
        // 同じ学生の、別の授業の申請（取り消しの巻き添えで消えてはいけない）
        $otherEntry = $this->makeEntry($student, Course::where('code', 'PS100')->first(), 'approved');

        $response = $this->actingAs($student)
            ->from('/entries')
            ->delete('/entries/' . $entry->id);

        // 時間割に戻り、取り消した行だけが消えて、別の授業の申請は残っている
        $response->assertRedirect('/entries');
        $this->assertDatabaseMissing('timetable_entries', ['id' => $entry->id]);
        $this->assertDatabaseHas('timetable_entries', ['id' => $otherEntry->id]);
    }

    public function test_他人の申請は取り消せない(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $entry = $this->makeEntry($owner, $this->course(), 'pending');

        $response = $this->actingAs($other)
            ->from('/entries')
            ->delete('/entries/' . $entry->id);

        // 403 で止まり、持ち主の行は申請中のまま残っている
        $response->assertForbidden();
        $this->assertDatabaseHas('timetable_entries', [
            'id' => $entry->id,
            'status' => 'pending',
        ]);
    }

    public function test_承認済みの申請は取り消せない(): void
    {
        $student = User::factory()->create();
        $entry = $this->makeEntry($student, $this->course(), 'approved');

        $response = $this->actingAs($student)
            ->from('/entries')
            ->delete('/entries/' . $entry->id);

        // エラー付きで戻され、行は承認済みのまま残っている
        $response->assertRedirect('/entries');
        $response->assertSessionHasErrors('entry');
        $this->assertDatabaseHas('timetable_entries', [
            'id' => $entry->id,
            'status' => 'approved',
        ]);
    }
}
