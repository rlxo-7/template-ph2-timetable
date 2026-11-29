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
