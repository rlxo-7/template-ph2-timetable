<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>わたしの時間割づくり | POSSE大学</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen">

    <main class="mx-auto max-w-5xl px-4 py-6">
    <div class="mb-4 flex justify-end p-4 gap-2">
        <a href="{{ url('/courses') }}" class="rounded-lg bg-[#1f3a5f] px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">授業一覧に戻る</a>

        @can('decide-enrollments')
            <a href="{{ url('/admin/entries') }}" class="rounded-lg bg-[#1f3a5f] px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">履修の承認</a>
        @else
            {{-- 単位の確認は学生のためのもの（教務課は申請できないので出さない） --}}
            <a href="{{ url('/credits') }}" class="rounded-lg bg-[#1f3a5f] px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">単位を確かめる</a>
        @endcan

        <form action="{{ url('/logout') }}" method="POST">
            @csrf
            <button type="submit" class="rounded-lg bg-slate-600 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">ログアウト</button>
        </form>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <section class="mb-6 bg-white border border-slate-200 rounded-lg">
        <div class="px-5 pt-4 pb-3 border-b border-slate-200">
            <h2 class="text-base font-bold text-slate-800">最近のお知らせ（{{ \App\Models\Announcement::RECENT_DAYS }}日以内）</h2>
        </div>
        @if ($recentAnnouncements->isEmpty())
            <p class="px-5 py-4 text-sm text-slate-600">最近のお知らせはありません。</p>
        @else
            <ul class="divide-y divide-slate-200 text-sm">
                @foreach ($recentAnnouncements as $announcement)
                    <li class="px-5 py-3">
                        <a href="{{ url('/courses/' . $announcement->course_id) }}" class="font-medium text-blue-800 underline">【{{ $announcement->course->name }}】{{ $announcement->title }}</a>
                        <span class="ml-2 text-xs text-slate-500">{{ $announcement->created_at->format('Y/m/d H:i') }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <div class="grid gap-6 md:grid-cols-2">
    <section class="min-w-0 bg-white border border-slate-200 rounded-lg">
        <div class="px-5 pt-4 pb-3 border-b border-slate-200">
            <h2 class="text-base font-bold text-slate-800"><span class="text-slate-500 mr-2">区画1</span>登録された授業</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left text-slate-700">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                <th class="px-4 py-2 font-medium whitespace-nowrap">時限</th>
                <th class="px-4 py-2 font-medium whitespace-nowrap">授業名</th>
                <th class="px-4 py-2 font-medium whitespace-nowrap">担当教員</th>
                <th class="px-4 py-2 font-medium whitespace-nowrap">教室</th>
                <th class="px-4 py-2 font-medium whitespace-nowrap">受講者数</th>
                <th class="px-4 py-2 font-medium whitespace-nowrap">状態</th>
                <th class="px-4 py-2 font-medium whitespace-nowrap">操作</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($entries as $entry)
                <tr class="border-t border-slate-200">
                <td class="px-4 py-2 whitespace-nowrap">
                {{ ['月', '火', '水', '木', '金'][$entry->course->day - 1] }}曜 {{ $entry->course->period }}限
                </td>
                <td class="px-4 py-2 whitespace-nowrap">
                {{ $entry->course->name }}
                </td>
                <td class="px-4 py-2 whitespace-nowrap">
                {{ $entry->course->teacher }}
                </td>
                <td class="px-4 py-2 whitespace-nowrap">
                {{ $entry->course->room }}
                </td>
                <td class="px-4 py-2 whitespace-nowrap"> 
                {{ $entry->course->students_count }} / {{ $entry->course->capacity }}人
                </td>
                <td class="px-4 py-2 whitespace-nowrap">
                {{ $entry->statusLabel() }}
                </td>
                <td class="px-4 py-2 whitespace-nowrap">
                    @if ($entry->status === 'pending')
                    <form action="{{ url('/entries/' . $entry->id) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit">取り消す</button>
                    </form>
                    @endif
                </td>
                </tr>
                @endforeach        
            </tbody>
            </table>
        </div>
        </section>

        <section class="min-w-0 bg-white border border-slate-200 rounded-lg">
        <div class="px-5 pt-4 pb-3 border-b border-slate-200">
            <h2 class="text-base font-bold text-slate-800"><span class="text-slate-500 mr-2">区画2</span>必修科目</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left text-slate-700">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                <th class="px-4 py-2 font-medium whitespace-nowrap">授業名</th>
                <th class="px-4 py-2 font-medium whitespace-nowrap">単位数</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($requiredClasses as $course)
                <tr class="border-t border-slate-200">
                    <td class="px-4 py-2 whitespace-nowrap">{{ $course->name }}</td>
                    <td class="px-4 py-2 whitespace-nowrap">{{ $course->credits }}</td>
                </tr>
                @endforeach
            </tbody>
            </table>
        </div>
        </section>
    </div>
</main>
</body>
</html>
