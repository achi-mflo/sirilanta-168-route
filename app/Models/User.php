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
        'station_id',
        'role',
        'agent_id',
        'sales_partner_id'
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

    public function station()
    {
        return $this->belongsTo(Station::class);
    }

    public function stations()
    {
        return $this->belongsToMany(User::class, 'station_users', 'user_id', 'station_id')->orderByPivot('isdefault', 'ASC')->withPivot('isdefault');
    }

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }

    public function salesPartner()
    {
        return $this->belongsTo(SalesPartner::class);
    }
}
