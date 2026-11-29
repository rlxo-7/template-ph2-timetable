<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>授業一覧</title>
</head>
<body>
    <h1>授業一覧</h1>

    @if ($errors->has('course_id'))
    <p role="alert">{{ $errors->first('course_id') }}</p>
    @endif
    @if ($errors->has('q'))
    <p role="alert">{{ $errors->first('q') }}</p>
    @endif

    <form action="{{ url('/courses') }}" method="GET">
    <input type="search" name="q" value="{{ request('q') }}">
    <button type="submit">検索</button>
    </form>

    @forelse ($courses as $course)
        <section>
            <p>
                {{ ['月', '火', '水', '木', '金'][$course->day - 1] }}曜
                {{ $course->period }}限
                <a href="{{ url('/courses/' . $course->id) }}">
                    {{ $course->name }}（{{ $course->teacher }}）
                </a>
            </p>

            @if ($course->timetableEntries->isNotEmpty())
                <p>登録済み</p>
            @else
                <form action="{{ url('/entries') }}" method="POST">
                    @csrf
                    <input type="hidden" name="course_id" value="{{ $course->id }}">
                    <button type="submit">登録する</button>
                </form>
            @endif
        </section>
    @empty
        <p>該当する授業はありません。</p>
    @endforelse
</body>
</html>