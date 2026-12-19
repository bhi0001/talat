<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DatasetSplitEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'dataset_version_id',
        'corpus_entry_id',
        'split',
    ];

    public function datasetVersion()
    {
        return $this->belongsTo(DatasetVersion::class);
    }

    public function corpusEntry()
    {
        return $this->belongsTo(CorpusEntry::class);
    }
}