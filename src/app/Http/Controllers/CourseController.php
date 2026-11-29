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
        ]);
        $keyword = $validated['q'] ?? '';
        $pattern = '%' . addcslashes($keyword, '\\%_') . '%';

        $courses = Course::with([
            'timetableEntries' => function ($query) use ($request) {
                $query->where('user_id', $request->user()->id);
            },
        ])
        ->when($keyword !== '', function ($query) use ($pattern) {
            $query->where(function ($query) use ($pattern) {
                $query->where('name', 'like', $pattern)
                    ->orWhere('teacher', 'like', $pattern);
            });
        })
        ->orderBy('day')
            ->orderBy('period')
            ->get();

        return view('courses.index', [
            'courses' => $courses,
        ]);
    }

    public function show(Course $course)
    {
        $reviews = $course->reviews()
            ->with('user')
            ->latest()
            ->get();

        return view('courses.show', [
            'course' => $course,
            'reviews' => $reviews,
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
}