<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PreprocessedEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'preprocessing_run_id',
        'corpus_entry_id',
        'split',
        'source_text',
        'target_text',
        'source_words',
        'target_words',
        'is_flagged',
        'severity',
        'flag_reason',
    ];

    protected $casts = [
        'source_words' => 'integer',
        'target_words' => 'integer',
        'is_flagged' => 'boolean',
        'flag_reason' => 'array',
    ];

    public function preprocessingRun()
    {
        return $this->belongsTo(
            PreprocessingRun::class
        );
    }

    public function corpusEntry()
    {
        return $this->belongsTo(
            CorpusEntry::class
        );
    }
}