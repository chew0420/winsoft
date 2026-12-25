<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\tbl_user;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use App\Rules\BcryptPassword;

class LoginController extends Controller
{
    //
    function index(){
        return view("visitor.login.login");
    }

    public function check(Request $request){
        $validated = $request->validate([

            'email' => [
                'bail',
                'required',
                'string',
                'email',
                'max:100'
            ],

            'password' => [
                'bail',
                'required',
                'string',
                new BcryptPassword()
            ]

        ]);

        $email = trim($validated['email']);
        $password = $validated['password'];

        $throttleKey = 'winsoft-login:'.hash(
            'sha256',
            strtolower($email).'|'.$request->ip()
        );

        if(RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return redirect()->back()
                ->withInput($request->only('email'))
                ->with('fail', 'Too many login attempts. Please try again in '.$seconds.' seconds.');
        }

        $userInfo = DB::table('tbl_user')
            ->where('email', $email)
            ->first();

        if(!$userInfo || !Hash::check($password, $userInfo->password)) {
            RateLimiter::hit($throttleKey, 60);

            return redirect()->back()
                ->withInput($request->only('email'))
                ->with('fail', 'Email or Password is Invalid!');
        }

        if(!in_array($userInfo->role, ['customer', 'admin', 'staff', 'technician'], true)) {
            RateLimiter::hit($throttleKey, 60);

            return redirect()->back()
                ->with('fail', 'Invalid account role.');
        }

        if($userInfo->status !== 'active') {
            RateLimiter::hit($throttleKey, 60);

            return redirect()->back()
                ->withInput($request->only('email'))
                ->with('fail', 'Your account has been deactivated. Please contact the administrator.');
        }

        RateLimiter::clear($throttleKey);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Bind the session to the authenticated user's ID.
        $request->session()->put(
            'LoggedUserId',
            (int) $userInfo->user_id
        );

        return $this->handleSuccessfulLogin(
            $request,
            $userInfo,
            $email
        );
    }

    private function clearSession($request)
    {
        $request->session()->remove('LoggedCustomer');
        $request->session()->remove('LoggedStaff');
        $request->session()->remove('LoggedTechnician');
        $request->session()->remove('LoggedSuperadmin');
    }

    private function handleSuccessfulLogin($request, $userInfo, $email)
    {   
        if ($userInfo->role === 'customer') {
            $request->session()->put('LoggedCustomer', $userInfo->email);
            return redirect('customerHomePage');

        } else if ($userInfo->role === 'admin') {
            $request->session()->put('LoggedSuperadmin', $userInfo->email);
            return redirect('superadminHomePage');

        } else if ($userInfo->role === 'staff') {
            $request->session()->put('LoggedStaff', $userInfo->email);
            return redirect('staffHomePage');
            
        } else if ($userInfo->role === 'technician') {
            $request->session()->put('LoggedTechnician', $userInfo->email);
            return redirect('technicianHomePage');
        }
    }
}
