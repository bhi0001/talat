<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DatasetVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'seed',
        'train_ratio',
        'validation_ratio',
        'test_ratio',
        'total_entries',
        'train_count',
        'validation_count',
        'test_count',
        'corpus_hash',
        'generated_by',
        'generated_at',
    ];

    protected $casts = [
        'seed' => 'integer',
        'train_ratio' => 'decimal:4',
        'validation_ratio' => 'decimal:4',
        'test_ratio' => 'decimal:4',
        'generated_at' => 'datetime',
    ];

    public function entries()
    {
        return $this->hasMany(DatasetSplitEntry::class);
    }

    public function generator()
    {
        return $this->belongsTo(
            User::class,
            'generated_by'
        );
    }
}