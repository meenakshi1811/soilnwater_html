<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * An Education Hub "Who are you?" page as the admin edited it (key: students, teachers,
 * institutions), or the pages' shared settings (key: common). See App\Support\EducationHubPages.
 */
class EducationHubPage extends Model
{
    protected $fillable = [
        'key',
        'content',
        'photo_path',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
        ];
    }
}
