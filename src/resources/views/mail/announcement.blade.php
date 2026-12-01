<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
</head>
<body style="font-family: sans-serif; color: #1e293b;">
    <p>{{ $student->name }} さん</p>

    <p>{{ $announcement->course->name }} のお知らせです。</p>

    <h2 style="font-size: 18px;">{{ $announcement->title }}</h2>
    {{-- エスケープしたまま、改行だけを表示する --}}
    <p style="white-space: pre-wrap;">{{ $announcement->body }}</p>

    <p style="color: #64748b; font-size: 12px;">出した日時：{{ $announcement->created_at->format('Y/m/d H:i') }}</p>

    <p><a href="{{ url('/courses/' . $announcement->course_id) }}">授業のページを開く</a></p>

    <p>POSSE大学 教務課</p>
</body>
</html>
