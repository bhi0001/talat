<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PreprocessingRun extends Model
{
    use HasFactory;

    protected $fillable = [
        'dataset_version_id',
        'name',
        'normalize_spaces',
        'lowercase_source',
        'lowercase_target',
        'total_entries',
        'processed_entries',
        'flagged_entries',
        'generated_by',
        'generated_at',
    ];

    protected $casts = [
        'normalize_spaces' => 'boolean',
        'lowercase_source' => 'boolean',
        'lowercase_target' => 'boolean',
        'generated_at' => 'datetime',
    ];

    public function datasetVersion()
    {
        return $this->belongsTo(
            DatasetVersion::class
        );
    }

    public function entries()
    {
        return $this->hasMany(
            PreprocessedEntry::class
        );
    }

    public function generator()
    {
        return $this->belongsTo(
            User::class,
            'generated_by'
        );
    }
}