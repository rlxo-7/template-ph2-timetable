<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class MaterialController extends Controller
{
    // 教務課が授業に資料をアップロードする（ルートの can:decide-enrollments で教務課だけに絞っている）
    public function store(Request $request, Course $course)
    {
        $request->validate([
            'material_title' => ['required', 'string', 'max:' . Material::TITLE_MAX],
            'material_file' => ['required', 'file', 'mimes:pdf', 'max:' . Material::FILE_MAX_KB],
        ], [
            'material_title.required' => '資料名を入力してください。',
            'material_title.max' => '資料名は' . Material::TITLE_MAX . '文字以内で入力してください。',
            'material_file.required' => 'PDF ファイルを選んでください。',
            'material_file.file' => 'ファイルのアップロードに失敗しました。',
            'material_file.mimes' => 'アップロードできるのは PDF だけです。',
            'material_file.max' => 'ファイルは10MB以下にしてください。',
        ]);

        $file = $request->file('material_file');

        // ランダムな名前で storage/app/private/materials に保存する（利用者が付けた名前はパスに使わない）
        $path = $file->store('materials');

        $material = new Material([
            'title' => $request->input('material_title'),
        ]);
        $material->course_id = $course->id;
        $material->user_id = $request->user()->id;
        $material->path = $path;
        $material->original_name = Material::storableName($file->getClientOriginalName());

        // 行の保存に失敗したら、どこからも使われないファイルが残らないように消してからエラーにする
        try {
            $material->save();
        } catch (\Throwable $e) {
            Storage::delete($path);
            throw $e;
        }

        return redirect('/courses/' . $course->id)
            ->with('material_status', '資料「' . $material->title . '」をアップロードしました。');
    }

    // 資料をダウンロードする（教務課と、その授業が承認済みの学生だけ。MaterialPolicy で判定する）
    public function download(Material $material)
    {
        Gate::authorize('download', $material);

        // 行はあるのにファイルが無いときは、エラー画面ではなく 404 にする
        if (! Storage::exists($material->path)) {
            abort(404);
        }

        // ファイルは storage/app/private にあるので、ブラウザから直接は開けない。必ずここを通る
        return Storage::download($material->path, $material->original_name);
    }

    // 教務課が資料のファイルを差し替える（ルートの can:decide-enrollments で教務課だけに絞っている）
    public function replace(Request $request, Material $material)
    {
        // 授業ページには資料の数だけ差し替えのフォームがあるので、資料ごとに別のエラーの袋に入れる
        $request->validateWithBag('replace' . $material->id, [
            'replacement_file' => ['required', 'file', 'mimes:pdf', 'max:' . Material::FILE_MAX_KB],
        ], [
            'replacement_file.required' => 'PDF ファイルを選んでください。',
            'replacement_file.file' => 'ファイルのアップロードに失敗しました。',
            'replacement_file.mimes' => 'アップロードできるのは PDF だけです。',
            'replacement_file.max' => 'ファイルは10MB以下にしてください。',
        ]);

        $file = $request->file('replacement_file');
        $oldPath = $material->path;

        // 1. 新しいファイルを保存する
        $newPath = $file->store('materials');

        // 2. 行を新しいファイルに向ける（失敗したら新しいファイルを消す。古いファイルはまだ残っている）
        $material->path = $newPath;
        $material->original_name = Material::storableName($file->getClientOriginalName());
        try {
            $material->save();
        } catch (\Throwable $e) {
            Storage::delete($newPath);
            throw $e;
        }

        // 3. 行が新しいファイルを指してから、古いファイルを消す
        Storage::delete($oldPath);

        return redirect('/courses/' . $material->course_id)
            ->with('material_status', '資料「' . $material->title . '」を差し替えました。');
    }
}
