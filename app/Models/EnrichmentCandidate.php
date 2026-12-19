<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EnrichmentCandidate extends Model
{
    use HasFactory;

    protected $fillable = [
        'enrichment_batch_id',
        'external_reference',
        'ar_td_latin',
        'fr',
        'domain',
        'register',
        'source_words',
        'target_words',
        'quality_score',
        'is_duplicate',
        'length_category',
        'issues',
        'suggestions',
        'status',
        'validated_by',
        'validated_at',
        'corpus_entry_id',
    ];

    protected $casts = [
        'issues' => 'array',
        'suggestions' => 'array',
        'is_duplicate' => 'boolean',
        'quality_score' => 'float',
        'validated_at' => 'datetime',
    ];

    public function batch()
    {
        return $this->belongsTo(
            EnrichmentBatch::class,
            'enrichment_batch_id'
        );
    }

    public function validator()
    {
        return $this->belongsTo(
            User::class,
            'validated_by'
        );
    }

    public function corpusEntry()
    {
        return $this->belongsTo(
            CorpusEntry::class
        );
    }
}