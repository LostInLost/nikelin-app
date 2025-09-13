<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, HasUuids, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'office_id',
        'name',
        'email',
        'password',
        'role',
        'position',
        'can_approve',
        'approval_level',
        'supervisor_id',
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
            'role' => UserRole::class,
            'can_approve' => 'boolean',
            'approval_level' => 'integer',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Get the office that owns the user.
     */
    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }

    /**
     * Get the supervisor that owns the user.
     */
    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    /**
     * Get the subordinates for the user.
     */
    public function subordinates(): HasMany
    {
        return $this->hasMany(User::class, 'supervisor_id');
    }

    /**
     * Get the bookings as applicant for the user.
     */
    public function bookingsAsApplicant(): HasMany
    {
        return $this->hasMany(Booking::class, 'applicant_id');
    }

    /**
     * Get the bookings as driver for the user.
     */
    public function bookingsAsDriver(): HasMany
    {
        return $this->hasMany(Booking::class, 'driver_id');
    }

    /**
     * Get the approval flows for the user.
     */
    public function approvalFlows(): HasMany
    {
        return $this->hasMany(ApprovalFlow::class, 'approver_id');
    }

    /**
     * Get the usage histories for the user.
     */
    public function usageHistories(): HasMany
    {
        return $this->hasMany(UsageHistory::class, 'driver_id');
    }

    /**
     * Get the fuel consumptions for the user.
     */
    public function fuelConsumptions(): HasMany
    {
        return $this->hasMany(FuelConsumption::class, 'driver_id');
    }

    /**
     * Scope a query to only include admin users.
     */
    public function scopeAdmins($query)
    {
        return $query->where('role', UserRole::ADMIN);
    }

    /**
     * Scope a query to only include approver users.
     */
    public function scopeApprovers($query)
    {
        return $query->where('role', UserRole::APPROVER);
    }

    #[Scope]
    public function users($query)
    {
        return $query->where('role', UserRole::USER);
    }

    /**
     * Scope a query to only include users who can approve.
     */
    public function scopeCanApprove($query)
    {
        return $query->where('can_approve', true);
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }

    /**
     * Check if user is admin
     */
    public function isAdmin(): bool
    {
        return $this->role === UserRole::ADMIN;
    }

    /**
     * Check if user is approver
     */
    public function isApprover(): bool
    {
        return $this->role === UserRole::APPROVER;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() === 'approver') {
            return $this->role === UserRole::APPROVER;
        }

        if ($panel->getId() === 'admin') {
            return $this->role === UserRole::ADMIN;
        }

        if (in_array($panel->getId(), ['admin', 'approver'])) {
            return str_ends_with($this->email, '@sekawan.com');
        }

        return true;
    }
}
