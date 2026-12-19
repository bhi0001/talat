<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CorpusImport extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'filename',
        'stored_path',
        'total_rows',
        'imported_rows',
        'duplicate_rows',
        'rejected_rows',
        'status',
        'error_message',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}