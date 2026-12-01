<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>履修の承認 | POSSE大学</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100 text-slate-800">
    <header class="bg-[#1f3a5f] text-white">
        <div class="mx-auto max-w-5xl px-4 py-4">
            <p class="text-xs tracking-widest text-blue-100">POSSE大学 教務課</p>
            <h1 class="mt-1 text-xl font-bold">履修の承認</h1>
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-4 py-6">
        <div class="mb-4 flex justify-end gap-2">
            <a href="{{ url('/entries') }}" class="rounded-lg bg-[#1f3a5f] px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">時間割に戻る</a>
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <section class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
            @if ($entries->isEmpty())
                <p class="px-5 py-8 text-center text-sm text-slate-600">申請中の履修はありません。</p>
            @else
                <table class="w-full text-left text-sm text-slate-700">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="whitespace-nowrap px-4 py-3 font-medium">申請日時</th>
                            <th class="whitespace-nowrap px-4 py-3 font-medium">学生</th>
                            <th class="whitespace-nowrap px-4 py-3 font-medium">授業</th>
                            <th class="whitespace-nowrap px-4 py-3 font-medium">承認済み / 定員</th>
                            <th class="whitespace-nowrap px-4 py-3 font-medium">操作</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($entries as $entry)
                            <tr class="border-t border-slate-200">
                                <td class="whitespace-nowrap px-4 py-3">{{ $entry->created_at }}</td>
                                <td class="whitespace-nowrap px-4 py-3">{{ $entry->user->name }}</td>
                                <td class="whitespace-nowrap px-4 py-3">{{ $entry->course->code }} {{ $entry->course->name }}</td>
                                <td class="whitespace-nowrap px-4 py-3">{{ $entry->course->students_count }} / {{ $entry->course->capacity }}人</td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <div class="flex gap-2">
                                        <form action="{{ url('/admin/entries/' . $entry->id . '/approve') }}" method="POST">
                                            @csrf
                                            <button type="submit" class="rounded bg-[#1f3a5f] px-3 py-1 text-white hover:bg-slate-700">承認</button>
                                        </form>
                                        <form action="{{ url('/admin/entries/' . $entry->id . '/reject') }}" method="POST">
                                            @csrf
                                            <button type="submit" class="rounded bg-slate-500 px-3 py-1 text-white hover:bg-slate-600">却下</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </main>
</body>
</html>
