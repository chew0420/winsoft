<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\tbl_user;

class RequireRole
{
    public function handle(Request $request, Closure $next, string $role)
    {
        $roles = [
            'customer' => ['session' => 'LoggedCustomer', 'database' => 'customer'],
            'staff' => ['session' => 'LoggedStaff', 'database' => 'staff'],
            'technician' => ['session' => 'LoggedTechnician', 'database' => 'technician'],
            'superadmin' => ['session' => 'LoggedSuperadmin', 'database' => 'admin'],
        ];

        if($role === 'route') {
            $role = $request->route('role');
        }

        if(!is_string($role) || !isset($roles[$role])) {
            abort(403, 'Invalid access role.');
        }

        $activeSessions = [];

        foreach($roles as $roleName => $settings) {
            if($request->session()->has($settings['session'])) {
                $activeSessions[] = $roleName;
            }
        }

        if(count($activeSessions) === 0) {
            return redirect('/login')->with('fail', 'Please log in to continue.');
        }

        if(count($activeSessions) !== 1) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login')->with('fail', 'Invalid session. Please log in again.');
        }

        if($activeSessions[0] !== $role) {
            abort(403, 'You do not have permission to access this page.');
        }

        $settings = $roles[$role];

        // Retrieve the authenticated account's immutable ID.
        $userId = $request->session()->get('LoggedUserId');

        if (!is_int($userId) || $userId <= 0) {

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login')->with(
                'fail',
                'Your session has expired. Please log in again.'
            );
        }

        // Verify that the session still belongs to the same account.
        $user = tbl_user::where('user_id', $userId)
            ->where(
                'email',
                $request->session()->get($settings['session'])
            )
            ->where('role', $settings['database'])
            ->where('status', 'active')
            ->first();

        if(!$user) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login')->with('fail', 'Your account is no longer available. Please contact the administrator.');
        }

        return $next($request);
    }
}