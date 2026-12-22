<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class FacebookPost extends Model
{
    use HasUuids;

    protected $fillable = [
        'facebook_post_id',
        'title',
        'message',
        'permalink_url',
        'media_urls',
        'raw_payload',
        'suggested_type',
        'status',
        'facebook_created_at',
        'reviewed_at',
        'reviewed_by',
    ];

    protected $casts = [
        'media_urls' => 'array',
        'raw_payload' => 'array',
        'facebook_created_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];
}
