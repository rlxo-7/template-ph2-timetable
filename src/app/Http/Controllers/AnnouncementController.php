<?php

namespace App\Http\Controllers;

use App\Mail\AnnouncementMail;
use App\Models\Announcement;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class AnnouncementController extends Controller
{
    // お知らせを投稿する（教務課だけ。ルートの can:decide-enrollments で止めている）
    public function store(Request $request, Course $course)
    {
        // 授業ページにはレビューの投稿フォーム（body）もあるので、入力欄の名前を分けている
        $validated = $request->validate([
            'announcement_title' => ['required', 'string', 'max:' . Announcement::TITLE_MAX],
            'announcement_body' => ['required', 'string', 'max:' . Announcement::BODY_MAX],
        ], [
            'announcement_title.required' => 'お知らせのタイトルを入力してください',
            'announcement_title.max' => 'お知らせのタイトルは' . Announcement::TITLE_MAX . '文字以内で入力してください',
            'announcement_body.required' => 'お知らせの本文を入力してください',
            'announcement_body.max' => 'お知らせの本文は' . Announcement::BODY_MAX . '文字以内で入力してください',
        ]);

        // 先に保存する（メールの途中で止まっても、授業ページにはお知らせが残る）
        $announcement = new Announcement([
            'title' => $validated['announcement_title'],
            'body' => $validated['announcement_body'],
        ]);
        $announcement->course_id = $course->id;
        $announcement->user_id = $request->user()->id;
        $announcement->save();

        // 宛先は、この授業の承認済みの学生だけ（students() は W10 で承認済みに絞ってある）
        $students = $course->students()->get();

        // 1人に1通ずつ送る（ほかの学生のメールアドレスが見えないように）
        foreach ($students as $student) {
            Mail::to($student)->send(new AnnouncementMail($announcement, $student));
        }

        $message = $students->isEmpty()
            ? '0人に送信しました（承認済みの学生はいません）'
            : $students->count() . '人にメールを送信しました';

        return redirect('/courses/' . $course->id)->with('status', $message);
    }
}
