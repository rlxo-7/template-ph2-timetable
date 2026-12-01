<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string'],
            'tag' => ['nullable', 'integer', 'exists:tags,id'],
        ]);
        $keyword = $validated['q'] ?? '';
        $pattern = '%' . addcslashes($keyword, '\\%_') . '%';

        $courses = Course::with([
            'timetableEntries' => function ($query) use ($request) {
                $query->where('user_id', $request->user()->id);
            },
            'tags',
        ])
        ->withCount(['favoritedBy', 'students'])
        
        ->when($keyword !== '', function ($query) use ($pattern) {
            $query->where(function ($query) use ($pattern) {
                $query->where('name', 'like', $pattern)
                    ->orWhere('teacher', 'like', $pattern);
            });
        })
        ->when(isset($validated['tag']), function ($query) use ($validated) {
            $query->whereHas('tags', function ($query) use ($validated) {
                $query->where('tags.id', $validated['tag']);
            });
        })
        ->orderBy('day')
            ->orderBy('period')
            ->get();
            $favoriteIds = $request->user()->favoritedCourses()->pluck('courses.id');

        return view('courses.index', [
            'courses' => $courses,
            'favoriteIds' => $favoriteIds,
        ]);
    }

    public function show(Request $request, Course $course)
    {
        $reviews = $course->reviews()
            ->with('user')
            ->latest()
            ->get();

        $course -> load('tags','students');

        // この授業のお知らせ（新しい順）
        $announcements = $course->announcements()
            ->latest()
            ->orderByDesc('id')
            ->get();

        // 資料は、教務課と承認済みの学生にだけ渡す（それ以外の人には資料名も見せない）
        $canSeeMaterials = $course->isMaterialOpenTo($request->user());
        $materials = $canSeeMaterials
            ? $course->materials()->orderBy('created_at')->orderBy('id')->get()
            : collect();

        return view('courses.show', [
            'course' => $course,
            'reviews' => $reviews,
            'announcements' => $announcements,
            'canSeeMaterials' => $canSeeMaterials,
            'materials' => $materials,
        ]);
    }

    public function storeReview(Request $request, Course $course)
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ], [
            'body.required' => 'レビューを入力してください',
            'body.max' => 'レビューは1000文字以内で入力してください',
        ]);

        $request->user()->reviews()->create([
            'course_id' => $course->id,
            'body' => $validated['body'],
        ]);

        return redirect('/courses/' . $course->id);
    }

    public function destroyReview(Review $review)
    {
        $courseId = $review->course_id;

        Gate::authorize('delete', $review);
        $review->delete();

        return redirect('/courses/' . $courseId);
    }

    public function favorite(Request $request, Course $course)
    {
        $request->user()->favoritedCourses()->syncWithoutDetaching([$course->id]);
        return back();
    }

    public function unfavorite(Request $request, Course $course)
    {
        $request->user()->favoritedCourses()->detach($course->id);
        return back();
    }
}