<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;

class CreditController extends Controller
{
    // ログインしている本人の単位を確かめる画面（他人の分は出さない）
    public function index(Request $request)
    {
        $user = $request->user();

        // 上限は設定ファイルから読む（リクエストの値は使わない）
        $limit = config('credits.limit');

        // 単位に数えるのは承認済みの授業だけ（courses() は承認済みに絞ったリレーション）
        $approvedCredits = (int) $user->courses()->sum('courses.credits');

        // 申請中の単位は合計に入れず、別に出す
        $pendingCredits = (int) Course::whereHas('timetableEntries', function ($query) use ($user) {
            $query->where('user_id', $user->id)
                ->where('status', 'pending');
        })->sum('credits');

        // 上限を超えた単位（0 以下なら超えていない。ちょうど上限は超えていない）
        $overCredits = $approvedCredits - $limit;

        // 自分の申請の状態（course_id => status）
        $statuses = $user->entries()->pluck('status', 'course_id');

        // 時間割に入っていない必修：必修のうち、自分の申請が承認済みでないもの
        $missingRequired = Course::where('required', true)
            ->orderBy('day')
            ->orderBy('period')
            ->orderBy('code')
            ->get()
            ->reject(fn (Course $course) => $statuses->get($course->id) === 'approved')
            ->map(fn (Course $course) => [
                'course' => $course,
                // 申請していない授業は none（画面では「未申請」）
                'status' => $statuses->get($course->id, 'none'),
            ])
            ->values();

        return view('credits.index', [
            'approvedCredits' => $approvedCredits,
            'pendingCredits' => $pendingCredits,
            'limit' => $limit,
            'overCredits' => $overCredits,
            'missingRequired' => $missingRequired,
        ]);
    }
}
