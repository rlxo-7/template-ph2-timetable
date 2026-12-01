<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Material;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// 要望3：授業の資料を配る
class MaterialTest extends TestCase
{
    // DB はテストごとにロールバックする
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // ファイルは本物の storage に保存せず、テスト用の入れ物に保存する（DatabaseTransactions はファイルを戻さないため）
        Storage::fake('local');
    }

    private function course(): Course
    {
        return Course::where('code', 'ST201')->first();
    }

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    // 指定した状態で授業を申請している学生を作る（status は作った後に代入して保存する）
    private function student(Course $course, ?string $status = null): User
    {
        $student = User::factory()->create();

        if ($status !== null) {
            $entry = $student->entries()->create(['course_id' => $course->id]);
            $entry->status = $status;
            $entry->save();
        }

        return $student;
    }

    // テスト用の PDF（サイズは KB）
    private function pdf(string $name = 'slide.pdf', int $kilobytes = 100): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kilobytes, 'application/pdf');
    }

    // 資料を1件用意する（ファイルはテスト用の入れ物に保存する）
    private function makeMaterial(Course $course, string $title = '第1回 スライド', string $name = 'old.pdf'): Material
    {
        $material = new Material(['title' => $title]);
        $material->course_id = $course->id;
        $material->user_id = $this->admin()->id;
        $material->path = $this->pdf($name)->store('materials');
        $material->original_name = $name;
        $material->save();

        return $material;
    }

    // ---------- アップロード ----------

    public function test_学生は資料をアップロードできない(): void
    {
        $course = $this->course();
        $student = $this->student($course, 'approved');
        $before = Material::where('course_id', $course->id)->count();

        $response = $this->actingAs($student)
            ->from('/courses/' . $course->id)
            ->post('/courses/' . $course->id . '/materials', [
                'material_title' => '第1回 スライド',
                'material_file' => $this->pdf(),
            ]);

        // 403 で止まり、資料の行もファイルも増えていない
        $response->assertForbidden();
        $this->assertSame($before, Material::where('course_id', $course->id)->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_教務課は資料をアップロードできる(): void
    {
        $course = $this->course();

        $response = $this->actingAs($this->admin())
            ->from('/courses/' . $course->id)
            ->post('/courses/' . $course->id . '/materials', [
                'material_title' => 'テスト用の資料',
                'material_file' => $this->pdf('第1回.pdf'),
            ]);

        $response->assertRedirect('/courses/' . $course->id);
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('material_status', '資料「テスト用の資料」をアップロードしました。');

        // 行ができ、ファイルはランダムな名前で materials に保存され、元の名前は original_name に残る
        $material = Material::where('title', 'テスト用の資料')->first();
        $this->assertNotNull($material);
        $this->assertSame($course->id, $material->course_id);
        $this->assertSame('第1回.pdf', $material->original_name);
        $this->assertStringStartsWith('materials/', $material->path);
        $this->assertStringNotContainsString('第1回', $material->path);
        Storage::disk('local')->assertExists($material->path);
    }

    public function test_資料名とファイルは必須(): void
    {
        $course = $this->course();
        $before = Material::where('course_id', $course->id)->count();

        $response = $this->actingAs($this->admin())
            ->from('/courses/' . $course->id)
            ->post('/courses/' . $course->id . '/materials', [
                'material_title' => '',
            ]);

        $response->assertRedirect('/courses/' . $course->id);
        $response->assertSessionHasErrors(['material_title', 'material_file']);
        $this->assertSame($before, Material::where('course_id', $course->id)->count());
    }

    public function test_pdf以外はアップロードできない(): void
    {
        $course = $this->course();

        $response = $this->actingAs($this->admin())
            ->from('/courses/' . $course->id)
            ->post('/courses/' . $course->id . '/materials', [
                'material_title' => '画像の資料',
                'material_file' => UploadedFile::fake()->create('photo.png', 10, 'image/png'),
            ]);

        $response->assertSessionHasErrors('material_file');
        $this->assertDatabaseMissing('materials', ['title' => '画像の資料']);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_10mbを超えるファイルはアップロードできない(): void
    {
        $course = $this->course();

        $response = $this->actingAs($this->admin())
            ->from('/courses/' . $course->id)
            ->post('/courses/' . $course->id . '/materials', [
                'material_title' => '大きすぎる資料',
                'material_file' => $this->pdf('big.pdf', Material::FILE_MAX_KB + 1),
            ]);

        $response->assertSessionHasErrors('material_file');
        $this->assertDatabaseMissing('materials', ['title' => '大きすぎる資料']);
    }

    public function test_ちょうど10mbのファイルはアップロードできる(): void
    {
        $course = $this->course();

        $response = $this->actingAs($this->admin())
            ->from('/courses/' . $course->id)
            ->post('/courses/' . $course->id . '/materials', [
                'material_title' => 'ちょうど10MBの資料',
                'material_file' => $this->pdf('just.pdf', Material::FILE_MAX_KB),
            ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('materials', ['title' => 'ちょうど10MBの資料']);
    }

    public function test_ファイル名が長すぎてもpdfの拡張子を残して保存できる(): void
    {
        $course = $this->course();
        // 拡張子を入れて 300 文字のファイル名
        $longName = str_repeat('あ', 296) . '.pdf';

        $response = $this->actingAs($this->admin())
            ->from('/courses/' . $course->id)
            ->post('/courses/' . $course->id . '/materials', [
                'material_title' => '名前の長い資料',
                'material_file' => $this->pdf($longName),
            ]);

        // 500 にならずに保存され、元の名前は 255 文字に切り詰められて .pdf で終わる
        $response->assertRedirect('/courses/' . $course->id);
        $material = Material::where('title', '名前の長い資料')->first();
        $this->assertNotNull($material);
        $this->assertSame(Material::ORIGINAL_NAME_MAX, mb_strlen($material->original_name));
        $this->assertStringEndsWith('.pdf', $material->original_name);
    }

    // ---------- ダウンロード ----------

    public function test_教務課は資料をダウンロードできる(): void
    {
        $material = $this->makeMaterial($this->course(), '第1回 スライド', 'slide.pdf');

        $response = $this->actingAs($this->admin())->get('/materials/' . $material->id . '/download');

        $response->assertOk();
        $response->assertDownload('slide.pdf');
    }

    public function test_承認済みの学生は資料をダウンロードできる(): void
    {
        $course = $this->course();
        $material = $this->makeMaterial($course, '第1回 スライド', 'slide.pdf');

        $response = $this->actingAs($this->student($course, 'approved'))
            ->get('/materials/' . $material->id . '/download');

        $response->assertOk();
        $response->assertDownload('slide.pdf');
    }

    public function test_申請中の学生は資料をダウンロードできない(): void
    {
        $course = $this->course();
        $material = $this->makeMaterial($course);

        $response = $this->actingAs($this->student($course, 'pending'))
            ->get('/materials/' . $material->id . '/download');

        $response->assertForbidden();
    }

    public function test_却下された学生は資料をダウンロードできない(): void
    {
        $course = $this->course();
        $material = $this->makeMaterial($course);

        $response = $this->actingAs($this->student($course, 'rejected'))
            ->get('/materials/' . $material->id . '/download');

        $response->assertForbidden();
    }

    public function test_履修していない学生はurlを知っていても資料をダウンロードできない(): void
    {
        $course = $this->course();
        $material = $this->makeMaterial($course);
        // 別の授業（心理学概論）は承認済みの学生
        $student = $this->student(Course::where('code', 'PS100')->first(), 'approved');

        $response = $this->actingAs($student)->get('/materials/' . $material->id . '/download');

        $response->assertForbidden();
    }

    public function test_未ログインでは資料をダウンロードできない(): void
    {
        $material = $this->makeMaterial($this->course());

        $response = $this->get('/materials/' . $material->id . '/download');

        $response->assertRedirect('/login');
    }

    // ---------- 一覧 ----------

    public function test_資料の一覧は未履修の学生には出ない(): void
    {
        $course = $this->course();
        $this->makeMaterial($course, '見せたくない資料名');

        // 未履修の学生：資料名は出ず、案内だけが出る
        $this->actingAs($this->student($course))
            ->get('/courses/' . $course->id)
            ->assertOk()
            ->assertDontSee('見せたくない資料名')
            ->assertSee('履修が承認されると資料を見られます');

        // 承認済みの学生：資料名が出る
        $this->actingAs($this->student($course, 'approved'))
            ->get('/courses/' . $course->id)
            ->assertOk()
            ->assertSee('見せたくない資料名');
    }

    // ---------- 差し替え ----------

    public function test_学生は資料を差し替えられない(): void
    {
        $course = $this->course();
        $material = $this->makeMaterial($course);
        $oldPath = $material->path;

        $response = $this->actingAs($this->student($course, 'approved'))
            ->from('/courses/' . $course->id)
            ->post('/materials/' . $material->id . '/replace', [
                'replacement_file' => $this->pdf('new.pdf'),
            ]);

        // 403 で止まり、行も古いファイルもそのまま
        $response->assertForbidden();
        $this->assertSame($oldPath, $material->fresh()->path);
        $this->assertSame('old.pdf', $material->fresh()->original_name);
        Storage::disk('local')->assertExists($oldPath);
    }

    public function test_教務課が差し替えると新しい資料がダウンロードされ古いファイルは消える(): void
    {
        $course = $this->course();
        $material = $this->makeMaterial($course);
        $oldPath = $material->path;
        $admin = $this->admin();

        $response = $this->actingAs($admin)
            ->from('/courses/' . $course->id)
            ->post('/materials/' . $material->id . '/replace', [
                'replacement_file' => $this->pdf('new.pdf'),
            ]);

        $response->assertRedirect('/courses/' . $course->id);
        $response->assertSessionHasNoErrors();

        // 同じ行のまま新しいファイルを指し、古いファイルは消えている
        $fresh = $material->fresh();
        $this->assertNotSame($oldPath, $fresh->path);
        $this->assertSame('new.pdf', $fresh->original_name);
        Storage::disk('local')->assertExists($fresh->path);
        Storage::disk('local')->assertMissing($oldPath);

        // 同じリンクから、新しい資料がダウンロードされる
        $this->actingAs($admin)
            ->get('/materials/' . $material->id . '/download')
            ->assertDownload('new.pdf');
    }

    // ---------- 画面 ----------

    public function test_授業ページが開ける(): void
    {
        $course = $this->course();
        $this->makeMaterial($course, '第1回 スライド');

        // 教務課：一覧、差し替え、アップロードのフォームが出る
        $this->actingAs($this->admin())
            ->get('/courses/' . $course->id)
            ->assertOk()
            ->assertSee('第1回 スライド')
            ->assertSee('差し替える')
            ->assertSee('アップロードする');

        // 承認済みの学生：一覧は出るが、差し替えとアップロードのフォームは出ない
        $this->actingAs($this->student($course, 'approved'))
            ->get('/courses/' . $course->id)
            ->assertOk()
            ->assertSee('第1回 スライド')
            ->assertDontSee('差し替える')
            ->assertDontSee('アップロードする');
    }
}
