<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\tbl_user;
use Illuminate\Support\Facades\Hash;

class RegisterController extends Controller
{
    public function index()
    {
        return view('visitor.register.register');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:tbl_user,email',
            'phone_number' => 'nullable|string|max:20',
            'password' => 'required|string|min:8',
        ]);

        $user = new tbl_user;
        $user->name = $request->name;
        $user->email = $request->email;
        $user->phone_number = $request->phone_number;
        $user->password = Hash::make($request->password);
        $user->role = 'customer';
        $user->status = 'active';

        if ($user->save()) {
            return redirect()->back()->with(
                'success',
                'Account Successfully Created!'
            );
        }

        return redirect()->back()
            ->withInput($request->only('name', 'email', 'phone_number'))
            ->with('error', 'Registration Failed. Please try again.');
    }
}