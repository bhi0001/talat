<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HybridCampaignResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'hybrid_campaign_id',
        'configuration',
        'bleu_score',
        'chrf_score',
        'ter_score',
        'exact_matches',
        'exact_match_percent',
        'lexicon_entries',
        'matched_sentences',
        'fallback_sentences',
        'coverage_percent',
        'metrics',
    ];

    protected $casts = [
        'metrics' => 'array',
        'bleu_score' => 'decimal:4',
        'chrf_score' => 'decimal:4',
        'ter_score' => 'decimal:4',
        'exact_match_percent' => 'decimal:4',
        'coverage_percent' => 'decimal:4',
    ];

    public function campaign()
    {
        return $this->belongsTo(
            HybridCampaign::class,
            'hybrid_campaign_id'
        );
    }
}