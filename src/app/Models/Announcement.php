<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    // タイトル・本文の最大文字数（バリデーションと画面で使う）
    public const TITLE_MAX = 50;
    public const BODY_MAX = 1000;

    // 時間割に「最近のお知らせ」として出す日数
    public const RECENT_DAYS = 14;

    // 投稿フォームから入れられるのはタイトルと本文だけ
    protected $fillable = [
        'title',
        'body',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
