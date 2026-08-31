<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    protected static ?string $model = Department::class; // 2. التأكد من ربط الموديل الصحيح
    protected $fillable = [
        'name',
    ];
    // باقي الكود الخاص بـ Resource
}