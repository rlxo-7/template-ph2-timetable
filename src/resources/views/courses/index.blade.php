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

    @if ($errors->has('tag'))
    <p role="alert">{{ $errors->first('tag') }}</p>
    @endif

    <form action="{{ url('/courses') }}" method="GET">
    <input type="search" name="q" value="{{ request('q') }}">
    <input type="hidden" name="tag" value="{{ request('tag') }}">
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

            @if ($course->tags->isNotEmpty())
            <p>
                    @foreach ($course->tags as $tag)
                        <a href="{{ url('/courses') . '?' . http_build_query(['tag' => $tag->id, 'q' => request('q')]) }}">{{ $tag->name }}</a>
                    @endforeach
                </p>
            @endif

            @if ($favoriteIds->contains($course->id))
            <form action="{{ url('/courses/' . $course->id . '/favorite') }}" method="POST">
            @csrf
            @method('DELETE')
            <button type="submit">★</button>
            </form>
            @else
    <form action="{{ url('/courses/' . $course->id . '/favorite') }}" method="POST">
        @csrf
        <button type="submit">☆</button>
    </form>
@endif
<p>気になる：{{ $course->favorited_by_count }}人</p>
<p>受講者：{{ $course->students_count }} / {{ $course->capacity }}人</p>

            @if ($course->timetableEntries->isNotEmpty())
                <p>{{ $course->timetableEntries->first()->statusLabel() }}</p>
            @elseif (! auth()->user()->is_admin)
                <form action="{{ url('/entries') }}" method="POST">
                    @csrf
                    <input type="hidden" name="course_id" value="{{ $course->id }}">
                    <button type="submit">申請する</button>
                </form>
            @endif
        </section>
    @empty
        <p>該当する授業はありません。</p>
    @endforelse
</body>
</html>