<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['title', 'slug', 'description', 'image', 'user_id'])]
class Blog extends Model
{
    use HasFactory;

    /**
     * Get the user that owns the blog.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Articles stay when their author's account is deleted.
     */
    protected function authorName(): Attribute
    {
        return Attribute::get(fn () => $this->user?->name ?? 'CareNest team');
    }

    /**
     * Plain text from the start of the article, without anything the sanitiser removes.
     */
    public function excerpt(int $limit = 120): string
    {
        $html = (string) str($this->description)->sanitizeHtml();

        return Str::limit(Str::squish(html_entity_decode(strip_tags(str_replace('<', ' <', $html)))), $limit);
    }
}
