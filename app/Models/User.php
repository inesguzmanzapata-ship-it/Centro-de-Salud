<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role_id'])]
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

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function patientProfile(): HasOne
    {
        return $this->hasOne(PatientProfile::class);
    }

    public function staffProfile(): HasOne
    {
        return $this->hasOne(StaffProfile::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'patient_id');
    }

    public function nursingIntakes(): HasMany
    {
        return $this->hasMany(NursingIntake::class, 'nurse_user_id');
    }

    public function medicalConsultations(): HasMany
    {
        return $this->hasMany(MedicalConsultation::class, 'doctor_user_id');
    }

    public function assignedCareEncounters(): HasMany
    {
        return $this->hasMany(CareEncounter::class, 'doctor_user_id');
    }

    public function receivedCareEncounters(): HasMany
    {
        return $this->hasMany(CareEncounter::class, 'received_by_user_id');
    }

    public function careEncounterEvents(): HasMany
    {
        return $this->hasMany(CareEncounterEvent::class, 'author_user_id');
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role?->code, $roles, true);
    }

    public function pushSubscriptions()
{
    return $this->hasMany(\App\Models\PushSubscription::class);
}
}
