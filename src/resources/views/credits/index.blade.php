<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>単位の確認 | POSSE大学</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen">
<main class="mx-auto max-w-3xl px-4 py-6">
    <div class="mb-4 flex justify-end gap-2">
        <a href="{{ url('/entries') }}" class="rounded-lg bg-[#1f3a5f] px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">時間割に戻る</a>
    </div>

    <h1 class="mb-4 text-xl font-bold">今学期の単位</h1>

    <section class="mb-6 rounded-lg border border-slate-200 bg-white px-5 py-4">
        <h2 class="mb-2 text-base font-bold">単位の合計（承認済みの授業）</h2>
        <p class="text-2xl font-bold">合計 {{ $approvedCredits }} / {{ $limit }}単位</p>

        @if ($overCredits > 0)
            <p class="mt-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-bold text-red-800" role="alert">上限（{{ $limit }}単位）を {{ $overCredits }}単位 超えています</p>
        @endif

        <p class="mt-3 text-sm text-slate-600">申請中 {{ $pendingCredits }}単位（承認されると合計に入ります）</p>
    </section>

    <section class="mb-6 rounded-lg border border-slate-200 bg-white">
        <div class="border-b border-slate-200 px-5 pt-4 pb-3">
            <h2 class="text-base font-bold">時間割に入っていない必修</h2>
        </div>
        @if ($missingRequired->isEmpty())
            <p class="px-5 py-4 text-sm text-slate-600">必修はすべて履修済みです。</p>
        @else
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-2 font-medium">曜日・時限</th>
                        <th class="px-4 py-2 font-medium">授業名</th>
                        <th class="px-4 py-2 font-medium">単位</th>
                        <th class="px-4 py-2 font-medium">状態</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($missingRequired as $item)
                        <tr class="border-t border-slate-200">
                            <td class="px-4 py-2 whitespace-nowrap">{{ ['月', '火', '水', '木', '金'][$item['course']->day - 1] }}曜 {{ $item['course']->period }}限</td>
                            <td class="px-4 py-2"><a href="{{ url('/courses/' . $item['course']->id) }}" class="text-blue-800 underline">{{ $item['course']->name }}</a></td>
                            <td class="px-4 py-2">{{ $item['course']->credits }}</td>
                            <td class="px-4 py-2 whitespace-nowrap">
                                @switch($item['status'])
                                    @case('pending') 申請中 @break
                                    @case('rejected') <span class="font-bold text-red-700">却下</span> @break
                                    @default 未申請
                                @endswitch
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
