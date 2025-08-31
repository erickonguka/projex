<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar',
        'country',
        'phone',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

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

    public function documents()
    {
        return $this->hasMany(Document::class, 'owner_id');
    }

    public function collaboratedDocuments()
    {
        return $this->belongsToMany(Document::class, 'document_collaborators', 'user_id', 'document_id')
                    ->withPivot('permission', 'status', 'last_activity_at')
                    ->wherePivot('status', 'accepted')
                    ->withTimestamps();
    }

    public function documentCollaborations()
    {
        return $this->hasMany(\App\Models\DocumentCollaborator::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function fileUploads()
    {
        return $this->hasMany(FileUpload::class);
    }
}
