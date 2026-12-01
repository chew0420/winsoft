<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class tbl_store extends Model
{
    protected $table = 'tbl_store';
    protected $primaryKey = 'store_id';

    protected $fillable = [
        'store_name',
        'store_type',
        'image',
        'address',
        'city',
        'state',
        'postcode',
        'phone_number',
        'email',
        'opening_time',
        'closing_time',
        'operating_days',
        'map_url',
        'accept_service_booking',
        'status',
        'display_order'
    ];

    protected $casts = [
        'operating_days' => 'array',
        'accept_service_booking' => 'boolean'
    ];

    public function serviceRequests(){
        return $this->hasMany(tbl_service_request::class, 'store_id', 'store_id');
    }

    public function scopeActive($query){
        return $query->where('status', 'active');
    }

    public function scopeBookable($query){
        return $query->where('status', 'active')->where('accept_service_booking', true);
    }

    public function getImageUrlAttribute(){
        return $this->image && is_file(public_path($this->image)) ? asset($this->image) : null;
    }

    public function getPhoneLinkAttribute(){
        if(!$this->phone_number) return null;

        $phone = preg_replace('/[^0-9+]/', '', $this->phone_number);

        if(str_starts_with($phone, '0')) {
            $phone = '+60'.substr($phone, 1);
        }

        return 'tel:'.$phone;
    }

    public function getDirectionsUrlAttribute(){
        return $this->map_url ?: 'https://www.google.com/maps/search/?api=1&query='.urlencode($this->address);
    }

    public function getTypeLabelAttribute(){
        return $this->store_type === 'headquarters' ? 'Headquarters' : 'Branch';
    }

    public function getBusinessHoursAttribute(){
        return date('g:i A', strtotime($this->opening_time)).' - '.date('g:i A', strtotime($this->closing_time));
    }

    public function getOperatingDaysLabelAttribute(){
        $days = [
            1 => 'Mon',
            2 => 'Tue',
            3 => 'Wed',
            4 => 'Thu',
            5 => 'Fri',
            6 => 'Sat',
            7 => 'Sun'
        ];

        $selectedDays = array_map('intval', $this->operating_days ?? []);
        sort($selectedDays);

        if($selectedDays === [1, 2, 3, 4, 5, 6, 7]) return 'Every Day';
        if($selectedDays === [1, 2, 3, 4, 5, 6]) return 'Monday - Saturday';
        if($selectedDays === [1, 2, 3, 4, 5]) return 'Monday - Friday';

        return implode(', ', array_map(fn($day) => $days[$day] ?? '', $selectedDays));
    }
}