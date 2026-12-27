<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class tbl_user extends Model
{
    //
    protected $table = 'tbl_user';
    protected $primaryKey = 'user_id';

    protected $hidden = [
        'password',
    ];

    public function maskedEmail(): string
    {
        $email = trim((string) $this->email);

        if ($email === '' || !str_contains($email, '@')) {
            return 'Not provided';
        }

        [$local, $domain] = explode('@', $email, 2);

        $length = mb_strlen($local);

        if ($length <= 2) {
            return str_repeat('*', max(1, $length))
                . '@' . $domain;
        }

        return mb_substr($local, 0, 2)
            . str_repeat('*', $length - 2)
            . '@' . $domain;
    }

    public function maskedPhoneNumber(): string
    {
        $phone = preg_replace(
            '/[^0-9]/',
            '',
            (string) $this->phone_number
        );

        if ($phone === '') {
            return 'Not provided';
        }

        $length = strlen($phone);

        if ($length <= 4) {
            return str_repeat('*', $length);
        }

        return substr($phone, 0, 2)
            . str_repeat('*', $length - 4)
            . substr($phone, -2);
    }

}