<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LmsMaterial extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'content' => \App\Casts\SanitizedHtml::class,
    ];

    public function chapter()
    {
        return $this->belongsTo(LmsChapter::class, 'lms_chapter_id');
    }
}
