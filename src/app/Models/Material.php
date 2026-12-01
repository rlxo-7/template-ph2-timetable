<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Material extends Model
{
    // 資料名の最大文字数（バリデーションと画面で使う）
    public const TITLE_MAX = 100;

    // ファイルの最大サイズ（KB）。nginx と PHP の上限はこれより少し大きくしてある
    public const FILE_MAX_KB = 10240;

    // フォームから入れられるのは資料名だけ。保存先やファイル名はコントローラーで1項目ずつ代入する
    protected $fillable = [
        'title',
    ];

    // original_name 列に入る長さ（string の既定の 255 文字）
    public const ORIGINAL_NAME_MAX = 255;

    // 元のファイル名を、列に入る長さにそろえる。長すぎるときは拡張子 .pdf を残して切り詰める
    // （頭から切ると .pdf が消え、ダウンロードしたファイルが開けなくなるため）
    public static function storableName(string $name): string
    {
        if (mb_strlen($name) <= self::ORIGINAL_NAME_MAX) {
            return $name;
        }

        return mb_substr($name, 0, self::ORIGINAL_NAME_MAX - 4) . '.pdf';
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
