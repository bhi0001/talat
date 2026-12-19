<?php

namespace App\Models;
use App\Models\CorpusEntry;
use App\Models\CorpusValidation;
use App\Models\CorpusImport;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }


    public function createdCorpusEntries()
{
    return $this->hasMany(CorpusEntry::class, 'created_by');
}

public function validatedCorpusEntries()
{
    return $this->hasMany(CorpusEntry::class, 'validated_by');
}

public function corpusValidations()
{
    return $this->hasMany(CorpusValidation::class);
}

public function corpusImports()
{
    return $this->hasMany(CorpusImport::class);
}

public function translationHistories()
{
    return $this->hasMany(
        TranslationHistory::class
    );
}
}
