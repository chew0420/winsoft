<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\tbl_user;
use App\Rules\BcryptPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\UniqueConstraintViolationException;

class RegisterController extends Controller
{
    public function index()
    {
        return view('visitor.register.register');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([

            'name' => [
                'bail',
                'required',
                'string',
                'max:100'
            ],

            'email' => [
                'bail',
                'required',
                'string',
                'email',
                'max:100',
                Rule::unique('tbl_user', 'email')
            ],

            'phone_number' => [
                'bail',
                'nullable',
                'string',
                'max:20',
                'regex:/\A(?=(?:[^0-9]*[0-9]){7,15}[^0-9]*\z)\+?[0-9() -]+\z/'
            ],

            'password' => [
                'bail',
                'required',
                'string',
                'min:15',
                new BcryptPassword(),
                'confirmed'
            ],

            'password_confirmation' => [
                'required',
                'string',
                new BcryptPassword()
            ]

        ], [

            'phone_number.regex' =>
                'Please enter a valid phone number.',

            'password.min' =>
                'The password must contain at least 15 characters.',

            'password.confirmed' =>
                'The password confirmation does not match.'

        ]);

        $user = new tbl_user();

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        $user->phone_number =
            $validated['phone_number'] ?? null;

        $user->password =
            Hash::make($validated['password']);

        $user->role = 'customer';
        $user->status = 'active';

        try {

            if($user->save()) {

                return redirect()->back()->with(
                    'success',
                    'Account Successfully Created!'
                );

            }

        } catch(UniqueConstraintViolationException $e) {

            throw ValidationException::withMessages([
                'email' =>
                    'This email address is already registered.'
            ]);

        }

        return redirect()->back()
            ->withInput(
                $request->only(
                    'name',
                    'email',
                    'phone_number'
                )
            )
            ->with(
                'error',
                'Registration Failed. Please try again.'
            );
    }
}