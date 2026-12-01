<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\TimetableEntry;
use Illuminate\Support\Facades\DB;

class EntryApprovalController extends Controller
{
    // 申請中の一覧（古い申請から順に）
    public function index()
    {
        $entries = TimetableEntry::with([
                'user',
                'course' => function ($query) {
                    $query->withCount('students');
                },
            ])
            ->where('status', 'pending')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        return view('admin.entries.index', [
            'entries' => $entries,
        ]);
    }

    // 承認する
    public function approve(TimetableEntry $entry)
    {
        // 数える・確かめる・保存するを1つのトランザクションにまとめる。
        // ロックはトランザクションの終わり（COMMIT / ROLLBACK）まで続く
        return DB::transaction(function () use ($entry) {
            // 授業の行をロックする。同じ授業を承認しようとする別のリクエストは、ここで待たされる
            $course = Course::lockForUpdate()->findOrFail($entry->course_id);

            // 待っているあいだに状態が変わったかもしれないので、申請の行もロックして読み直す
            $entry = TimetableEntry::lockForUpdate()->findOrFail($entry->id);

            // 決められるのは申請中だけ（承認済み・却下済みは決め直さない）
            if ($entry->status !== 'pending') {
                return back()->withErrors([
                    'entry' => 'この申請はすでに承認または却下されています。',
                ]);
            }

            // 承認済みの人数は、ロックを取った後の別の SQL で数える。
            // 先に承認したリクエストの COMMIT 後に始まる SQL なので、その承認も数に入る
            if ($course->students()->count() >= $course->capacity) {
                return back()->withErrors([
                    'entry' => "{$course->name}は定員（{$course->capacity}人）に達しています。",
                ]);
            }

            $entry->status = 'approved';
            $entry->decided_at = now();
            $entry->save();

            return redirect('/admin/entries');
        });
    }

    // 却下する
    public function reject(TimetableEntry $entry)
    {
        return DB::transaction(function () use ($entry) {
            // 承認と同時に押されても、どちらか一方だけが決まるように申請の行をロックして読み直す
            $entry = TimetableEntry::lockForUpdate()->findOrFail($entry->id);

            if ($entry->status !== 'pending') {
                return back()->withErrors([
                    'entry' => 'この申請はすでに承認または却下されています。',
                ]);
            }

            $entry->status = 'rejected';
            $entry->decided_at = now();
            $entry->save();

            return redirect('/admin/entries');
        });
    }
}
