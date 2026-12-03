<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InstituteEnquiry extends Model
{
    protected $fillable = [
        'institute_id',
        'institute_material_id',
        'user_id',
        'name',
        'email',
        'phone',
        'subject',
        'message',
        'status',
    ];

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The book, uniform or other item it is about, if it came from an item's "I'm interested" */
    public function material(): BelongsTo
    {
        return $this->belongsTo(InstituteMaterial::class, 'institute_material_id');
    }
}
