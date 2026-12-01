<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\tbl_user;

class CheckEmployeeAccount
{
    public function handle(Request $request, Closure $next){
        $employeeSessions = [
            'LoggedSuperadmin' => 'admin',
            'LoggedStaff' => 'staff',
            'LoggedTechnician' => 'technician'
        ];

        foreach($employeeSessions as $sessionKey => $role) {
            if(!$request->session()->has($sessionKey)) {
                continue;
            }

            $employee = tbl_user::where('email', $request->session()->get($sessionKey))
                ->where('role', $role)
                ->where('status', 'active')
                ->exists();

            if(!$employee) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect('/login')->with('fail', 'Your account is no longer available. Please contact the administrator.');
            }
        }

        return $next($request);
    }
}