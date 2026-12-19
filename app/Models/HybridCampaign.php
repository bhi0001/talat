<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HybridCampaign extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'dataset_version_id',
        'translation_model_id',
        'evaluation_split',
        'status',
        'checkpoint_path',
        'checkpoint_sha256',
        'evaluation_csv_path',
        'evaluation_csv_sha256',
        'lexicon_directory',
        'lexicon_metadata',
        'decoding',
        'beam_size',
        'max_length',
        'protocol_snapshot',
        'output_directory',
        'error_message',
        'started_at',
        'completed_at',
        'created_by',
    ];

    protected $casts = [
        'lexicon_metadata' => 'array',
        'protocol_snapshot' => 'array',
        'beam_size' => 'integer',
        'max_length' => 'integer',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function datasetVersion()
    {
        return $this->belongsTo(DatasetVersion::class);
    }

    public function translationModel()
    {
        return $this->belongsTo(TranslationModel::class);
    }

    public function results()
    {
        return $this->hasMany(HybridCampaignResult::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}