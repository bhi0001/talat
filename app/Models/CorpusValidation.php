<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CorpusValidation extends Model
{
    use HasFactory;

    protected $fillable = [
        'corpus_entry_id',
        'user_id',
        'decision',
        'score',
        'comment',
        'previous_ar_td_latin',
        'previous_fr',
        'new_ar_td_latin',
        'new_fr',
    ];

    public function corpusEntry()
    {
        return $this->belongsTo(CorpusEntry::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}