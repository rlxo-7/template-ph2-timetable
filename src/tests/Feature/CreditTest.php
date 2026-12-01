<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Collection;
use Tests\TestCase;

// 要望2：今学期の単位を確かめる
class CreditTest extends TestCase
{
    // テストごとにロールバックする（timetable_test にデータを残さない）
    use DatabaseTransactions;

    // 授業コードで、指定した状態の申請を1件作る。status は作った後に代入して保存する
    private function makeEntry(User $student, string $code, string $status): TimetableEntry
    {
        $course = Course::where('code', $code)->first();
        $entry = $student->entries()->create(['course_id' => $course->id]);
        $entry->status = $status;
        $entry->save();

        return $entry;
    }

    // 「時間割に入っていない必修」の中から、授業コードで1件探す（無ければ null）
    private function findMissing(Collection $items, string $code): ?array
    {
        return $items->first(fn (array $item) => $item['course']->code === $code);
    }

    // ---------- 画面とログイン ----------

    public function test_未ログインでは単位の画面を開けない(): void
    {
        $response = $this->get('/credits');

        $response->assertRedirect('/login');
    }

    public function test_単位の画面が開ける(): void
    {
        $student = User::factory()->create();

        $response = $this->actingAs($student)->get('/credits');

        $response->assertOk();
        $response->assertSee('今学期の単位');
        $response->assertSee('時間割に入っていない必修');
    }

    public function test_時間割の単位を確かめるリンクは学生にだけ出る(): void
    {
        $student = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($student)->get('/entries')
            ->assertOk()
            ->assertSee('単位を確かめる');

        $this->actingAs($admin)->get('/entries')
            ->assertOk()
            ->assertDontSee('単位を確かめる');
    }

    // ---------- 合計 ----------

    public function test_単位の合計には承認済みの授業だけを数える(): void
    {
        $student = User::factory()->create();
        $this->makeEntry($student, 'ST201', 'approved'); // 2単位
        $this->makeEntry($student, 'PE100', 'approved'); // 1単位

        $response = $this->actingAs($student)->get('/credits');

        $response->assertOk();
        $response->assertViewHas('approvedCredits', 3);
        $response->assertSee('合計 3 / 24単位');
    }

    public function test_申請中と却下の授業は合計に入らない(): void
    {
        $student = User::factory()->create();
        $this->makeEntry($student, 'ST201', 'approved'); // 2単位
        $this->makeEntry($student, 'CS101', 'pending');  // 2単位（数えない）
        $this->makeEntry($student, 'EN101', 'rejected'); // 1単位（数えない）

        $response = $this->actingAs($student)->get('/credits');

        $response->assertViewHas('approvedCredits', 2);
        $response->assertSee('合計 2 / 24単位');
    }

    public function test_申請中の単位は合計とは別に表示される(): void
    {
        $student = User::factory()->create();
        $this->makeEntry($student, 'ST201', 'approved'); // 2単位
        $this->makeEntry($student, 'CS101', 'pending');  // 2単位
        $this->makeEntry($student, 'PE100', 'pending');  // 1単位
        $this->makeEntry($student, 'EN101', 'rejected'); // 1単位（申請中にも入らない）

        $response = $this->actingAs($student)->get('/credits');

        $response->assertViewHas('approvedCredits', 2);
        $response->assertViewHas('pendingCredits', 3);
        $response->assertSee('申請中 3単位');
    }

    public function test_他の学生の単位は自分の合計に入らない(): void
    {
        $student = User::factory()->create();
        $other = User::factory()->create();
        $this->makeEntry($student, 'PE100', 'approved'); // 自分：1単位
        $this->makeEntry($other, 'ST201', 'approved');   // 他人：2単位
        $this->makeEntry($other, 'CS101', 'pending');    // 他人：申請中2単位

        $response = $this->actingAs($student)->get('/credits');

        $response->assertViewHas('approvedCredits', 1);
        $response->assertViewHas('pendingCredits', 0);
    }

    // ---------- 上限 ----------

    public function test_上限を超えていると警告が出る(): void
    {
        // テストの中だけ上限を2単位にする（承認済み3単位で1単位超える）
        config(['credits.limit' => 2]);
        $student = User::factory()->create();
        $this->makeEntry($student, 'ST201', 'approved'); // 2単位
        $this->makeEntry($student, 'PE100', 'approved'); // 1単位

        $response = $this->actingAs($student)->get('/credits');

        $response->assertSee('合計 3 / 2単位');
        $response->assertSee('上限（2単位）を 1単位 超えています');
    }

    public function test_上限ちょうどなら警告は出ない(): void
    {
        // 承認済み3単位、上限3単位（ちょうど）
        config(['credits.limit' => 3]);
        $student = User::factory()->create();
        $this->makeEntry($student, 'ST201', 'approved'); // 2単位
        $this->makeEntry($student, 'PE100', 'approved'); // 1単位

        $response = $this->actingAs($student)->get('/credits');

        $response->assertSee('合計 3 / 3単位');
        $response->assertDontSee('超えています');
    }

    public function test_上限はクエリで変えられない(): void
    {
        // 上限2単位で3単位取っている学生が、クエリで上限を100にしようとする
        config(['credits.limit' => 2]);
        $student = User::factory()->create();
        $this->makeEntry($student, 'ST201', 'approved');
        $this->makeEntry($student, 'PE100', 'approved');

        $response = $this->actingAs($student)->get('/credits?limit=100');

        // 上限は設定の2単位のままで、警告も出たまま
        $response->assertViewHas('limit', 2);
        $response->assertSee('上限（2単位）を 1単位 超えています');
    }

    // ---------- 時間割に入っていない必修 ----------

    public function test_承認済みの必修は時間割に入っていない必修に出ない(): void
    {
        $student = User::factory()->create();
        $this->makeEntry($student, 'ST201', 'approved'); // 必修

        $response = $this->actingAs($student)->get('/credits');

        $response->assertViewHas('missingRequired', function (Collection $items) {
            // 統計学は出ず、ほかの必修（例：情報倫理）は出ている
            return $this->findMissing($items, 'ST201') === null
                && $this->findMissing($items, 'IE110') !== null;
        });
    }

    public function test_申請していない必修は時間割に入っていない必修に出る(): void
    {
        $student = User::factory()->create();

        $response = $this->actingAs($student)->get('/credits');

        $response->assertViewHas('missingRequired', function (Collection $items) {
            $item = $this->findMissing($items, 'ST201');

            // 必修は全部出ていて、選択科目は出ていない
            return $item !== null
                && $item['status'] === 'none'
                && $items->count() === Course::where('required', true)->count()
                && $this->findMissing($items, 'PS100') === null;
        });
        $response->assertSee('未申請');
    }

    public function test_却下された必修は却下と表示される(): void
    {
        $student = User::factory()->create();
        $this->makeEntry($student, 'ST201', 'rejected');
        $this->makeEntry($student, 'IE110', 'pending');

        $response = $this->actingAs($student)->get('/credits');

        $response->assertViewHas('missingRequired', function (Collection $items) {
            return $this->findMissing($items, 'ST201')['status'] === 'rejected'
                && $this->findMissing($items, 'IE110')['status'] === 'pending';
        });
        $response->assertSee('却下');
        $response->assertSee('申請中');
    }
}
