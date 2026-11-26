<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    protected $table = 'holidays';

    protected $fillable = [
        'name',
        'date',
        'type',
        'is_recurring',
        'year',
        'description',
        'is_active',
    ];

    protected $casts = [
        'date'         => 'date',
        'is_recurring' => 'boolean',
        'is_active'    => 'boolean',
    ];

    // Belirli bir tarihin tatil olup olmadığını kontrol et
    public static function isHoliday($date): bool
    {
        $date = \Carbon\Carbon::parse($date);

        // Tekrarlı tatiller (her yıl aynı gün/ay)
        $recurring = self::where('is_recurring', true)
            ->where('is_active', true)
            ->whereMonth('date', $date->month)
            ->whereDay('date', $date->day)
            ->exists();

        if ($recurring) return true;

        // Tekrarlı olmayan (yıla özel, dini bayramlar vb.)
        return self::where('is_recurring', false)
            ->where('is_active', true)
            ->where('date', $date->format('Y-m-d'))
            ->exists();
    }

    // Belirli bir yıl için tüm tatilleri getir
    public static function forYear(int $year)
    {
        // Tekrarlı tatilleri o yıla uyarlayarak getir
        $recurring = self::where('is_recurring', true)
            ->where('is_active', true)
            ->get()
            ->map(function ($holiday) use ($year) {
                $date = \Carbon\Carbon::parse($holiday->date);
                $holiday->date = $date->setYear($year)->format('Y-m-d');
                return $holiday;
            });

        // O yıla özel tatiller
        $yearly = self::where('is_recurring', false)
            ->where('is_active', true)
            ->where('year', $year)
            ->get();

        return $recurring->merge($yearly)->sortBy('date');
    }
}
