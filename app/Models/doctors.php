<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class doctors extends Model
{
    use HasFactory;

    public function patients()
    {
        return $this->hasMany(patient_work::class, 'doctor_id');
    }

    public function getFullNameAttribute()
    {
        return trim($this->FirstName.' '.$this->LastName);
    }
}
