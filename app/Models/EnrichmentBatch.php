<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EnrichmentBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'corpus_source_id',
        'name',
        'import_type',
        'filename',
        'total_rows',
        'accepted_rows',
        'duplicate_rows',
        'rejected_rows',
        'status',
        'notes',
        'created_by',
        'imported_at',
    ];

    protected $casts = [
        'imported_at' => 'datetime',
    ];

    public function source()
    {
        return $this->belongsTo(
            CorpusSource::class,
            'corpus_source_id'
        );
    }

    public function candidates()
    {
        return $this->hasMany(
            EnrichmentCandidate::class
        );
    }

    public function creator()
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }
}