<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>{{ $course->name }}の詳細</title>
</head>
<body>
    <a href="{{ url('/courses') }}">授業一覧へ戻る</a>

    <h1>{{ $course->name }}</h1>
    <dl>
        <dt>曜日・時限</dt>
        <dd>{{ ['月', '火', '水', '木', '金'][$course->day - 1] }}曜 {{ $course->period }}限</dd>
        <dt>担当教員</dt>
        <dd>{{ $course->teacher }}</dd>
        <dt>教室</dt>
        <dd>{{ $course->room }}</dd>
    </dl>

    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif

    <h2>お知らせ</h2>
    @forelse ($announcements as $announcement)
        <article>
            <h3>{{ $announcement->title }}</h3>
            {{-- エスケープしたまま、改行だけを表示する --}}
            <p style="white-space: pre-wrap;">{{ $announcement->body }}</p>
            <p><small>{{ $announcement->created_at->format('Y/m/d H:i') }}</small></p>
        </article>
    @empty
        <p>お知らせはありません。</p>
    @endforelse

    @can('decide-enrollments')
        <h3>お知らせを出す（教務課）</h3>
        <p>送信先：この授業の承認済みの学生 {{ $course->students->count() }}人</p>
        @if ($errors->has('announcement_title') || $errors->has('announcement_body'))
            <div role="alert">
                <p>{{ $errors->first('announcement_title') }}</p>
                <p>{{ $errors->first('announcement_body') }}</p>
            </div>
        @endif
        <form action="{{ url('/courses/' . $course->id . '/announcements') }}" method="POST">
            @csrf
            <p>
                <label for="announcement_title">タイトル（{{ \App\Models\Announcement::TITLE_MAX }}文字以内）</label><br>
                <input type="text" id="announcement_title" name="announcement_title" maxlength="{{ \App\Models\Announcement::TITLE_MAX }}" value="{{ old('announcement_title') }}">
            </p>
            <p>
                <label for="announcement_body">本文（{{ \App\Models\Announcement::BODY_MAX }}文字以内）</label><br>
                <textarea id="announcement_body" name="announcement_body" rows="5" maxlength="{{ \App\Models\Announcement::BODY_MAX }}">{{ old('announcement_body') }}</textarea>
            </p>
            <button type="submit">お知らせを出して、メールを送る</button>
        </form>
    @endcan

    <h2>タグ</h2>
    <ul>
        @foreach ($course->tags as $tag)
            <li>{{ $tag->name }}</li>
        @endforeach
    </ul>


    <h2>受講生</h2>
    <p>受講者数: {{ $course->students->count() }} / {{ $course->capacity }}人</p>
    <ul>
        @foreach ($course->students as $student)
            <li>{{ $student->name }}</li>
        @endforeach
    </ul>


    <h2>レビュー</h2>
    @forelse ($reviews as $review)
        <article>
            <p>{{ $review->user->name }}</p>
            <p>{{ $review->body }}</p>
            @can('delete', $review)
                <form action="{{ url('/reviews/' . $review->id) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit">削除</button>
                </form>
            @endcan
        </article>
    @empty
        <p>まだレビューはありません。</p>
    @endforelse

    <h2>レビューを投稿する</h2>
    @if ($errors->has('body'))
        <p role="alert">{{ $errors->first('body') }}</p>
    @endif
    <form action="{{ url('/courses/' . $course->id . '/reviews') }}" method="POST">
        @csrf
        <textarea name="body" rows="5">{{ old('body') }}</textarea>
        <button type="submit">投稿する</button>
    </form>
</body>
</html>
