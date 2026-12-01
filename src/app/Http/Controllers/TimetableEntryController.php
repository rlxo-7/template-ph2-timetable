<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Course;
use App\Models\TimetableEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TimetableEntryController extends Controller
{
public function index(Request $request)
    {


        $entries = $request->user()->entries()
                ->with(['course' => function ($query) {
                $query->withCount('students');
                }])            
                ->get()
            ->sortBy(function (TimetableEntry $entry) {
                return [
                    $entry->course->day,
                    $entry->course->period,
                ];
            })
            ->values();
			$requiredClasses = collect();

            // 最近のお知らせ：自分が承認済みの授業の、RECENT_DAYS 日以内のもの（新しい順）
            $userId = $request->user()->id;
            $recentAnnouncements = Announcement::with('course')
                ->whereHas('course.timetableEntries', function ($query) use ($userId) {
                    $query->where('user_id', $userId)
                        ->where('status', 'approved');
                })
                ->where('created_at', '>=', now()->subDays(Announcement::RECENT_DAYS))
                ->latest()
                ->orderByDesc('id')
                ->get();

            return view('timetable', [
                'entries' => $entries,
                'requiredClasses' => $requiredClasses,
                'recentAnnouncements' => $recentAnnouncements,
            ]);
    }

	public function create()
	{
		$courses = Course::orderBy('day')
        ->orderBy('period')
        ->get();
		return view('entries.create', [
        'courses' => $courses,
    ]);
	}

	public function store(Request $request)
	{
		$validated = $request->validate([
			'course_id' => ['required', 'integer', 'exists:courses,id'],
		],[
			'course_id.required' => '授業を一覧から選んでください。',
			'course_id.integer' => '授業を一覧から選んでください。',
			'course_id.exists' => '授業を一覧から選んでください。',
		]);

		$course = Course::findOrFail($validated['course_id']);

    // 教務課は申請を決める側なので、自分では申請できない（自分の申請を自分で承認できないようにする）
    if ($request->user()->is_admin) {
        return back()
            ->withInput()
            ->withErrors([
                'course_id' => '教務課のアカウントでは履修の申請はできません。',
            ]);
    }

    // 却下された授業には、もう一度申請できない（却下の行は残すので、UNIQUE 制約のエラー画面になる前に止める）
    $wasRejected = $request->user()->entries()
        ->where('course_id', $course->id)
        ->where('status', 'rejected')
        ->exists();

    if ($wasRejected) {
        return back()
            ->withInput()
            ->withErrors([
                'course_id' => 'この授業は却下されたため、もう一度申請できません。',
            ]);
    }

    // 却下された授業は時間割に入らないので、重なりの判定から外す
    $hasConflict = $request->user()->entries()
        ->where('status', '!=', 'rejected')
        ->whereHas('course', function ($query) use ($course) {
        $query->where('day', $course->day)
            ->where('period', $course->period);
    })->exists();

    if ($hasConflict) {
        return back()
            ->withInput()
            ->withErrors([
                'course_id' => '同じ曜日・時限には、すでに授業が登録されています。',
            ]);
	}

		$request->user()->entries()->create([
        'course_id' => $validated['course_id'],
    ]);


		return redirect('/entries');
    }

    public function destroy(int $id)
    {
        $entry = TimetableEntry::findOrFail($id);
        Gate::authorize('delete', $entry);

        // 取り消せるのは申請中だけ（承認・却下が決まった後は取り消せない）
        if ($entry->status !== 'pending') {
            return back()->withErrors([
                'entry' => '申請中の授業だけ取り消せます。',
            ]);
        }

        $entry->delete();

        return redirect('/entries');
    }
}
