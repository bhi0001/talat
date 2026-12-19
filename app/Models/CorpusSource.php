<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CorpusSource extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'source_type',
        'language',
        'domain',
        'publisher',
        'author',
        'source_url',
        'license_name',
        'license_url',
        'license_notes',
        'redistribution_allowed',
        'description',
        'status',
        'created_by',
    ];

    protected $casts = [
        'redistribution_allowed' => 'boolean',
    ];

    public function batches()
    {
        return $this->hasMany(EnrichmentBatch::class);
    }

    public function creator()
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }
}