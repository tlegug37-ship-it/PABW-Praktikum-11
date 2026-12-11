<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string|null $cover_path
 * @property string|null $cover_name
 * @property string|null $cover_url
 */
class Book extends Model
{
    protected $fillable = [
        'judul',
        'penulis',
        'penerbit',
        'tahun_terbit',
        'stok',
        'cover_path',
        'cover_name',
    ];

    protected $hidden = [
        'cover_path',
    ];

    protected $appends = [
        'cover_url',
    ];

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    protected function coverUrl(): Attribute
    {
        return Attribute::get(
            fn (): ?string => $this->cover_path
                ? url("/api/books/{$this->id}/cover")
                : null
        );
    }
}