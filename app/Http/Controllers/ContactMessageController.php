<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\tbl_contact_message;
use App\Models\tbl_user;

class ContactMessageController extends Controller
{
    private function getCurrentUser($role){
        $sessionKey = match($role) {
            'superadmin' => 'LoggedSuperadmin',
            'staff' => 'LoggedStaff',
            default => null
        };

        $databaseRole = match($role) {
            'superadmin' => 'admin',
            'staff' => 'staff',
            default => null
        };

        if(!$sessionKey || !$databaseRole || !session()->has($sessionKey)) {
            return null;
        }

        return tbl_user::where('email', session()->get($sessionKey))
            ->where('role', $databaseRole)
            ->where('status', 'active')
            ->first();
    }

    public function index(Request $request, $role){
        $user = $this->getCurrentUser($role);

        if(!$user) {
            return redirect('/login');
        }

        $status = $request->query('status', 'all');
        $search = $request->query('search', '');

        $search = is_string($search)
            ? trim($search)
            : '';
        $subject = $request->query('subject', 'all');

        if(!in_array($status, ['all', 'unread', 'read', 'resolved'], true)) {
            $status = 'all';
        }

        $subjects = [
            'General Inquiry',
            'Product Question',
            'Order Inquiry',
            'Service Booking',
            'Technical Support',
            'Feedback',
            'Others'
        ];

        if($subject !== 'all' && !in_array($subject, $subjects, true)) {
            $subject = 'all';
        }

        $stats = [
            'all' => tbl_contact_message::count(),
            'unread' => tbl_contact_message::where('status', 'unread')->count(),
            'read' => tbl_contact_message::where('status', 'read')->count(),
            'resolved' => tbl_contact_message::where('status', 'resolved')->count()
        ];

        $query = tbl_contact_message::with('handler');

        if($status !== 'all') {
            $query->where('status', $status);
        }

        if($subject !== 'all') {
            $query->where('subject', $subject);
        }

        if($search !== '') {
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('subject', 'like', '%'.$search.'%')
                    ->orWhere('message', 'like', '%'.$search.'%');
            });
        }

        $messages = $query->orderByRaw("CASE WHEN status = 'unread' THEN 0 WHEN status = 'read' THEN 1 ELSE 2 END")
            ->orderBy('created_at', 'desc')
            ->orderBy('message_id', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('shared.contactMessagePage.contactMessagePage', [
            'role' => $role,
            'user' => $user,
            'messages' => $messages,
            'stats' => $stats,
            'subjects' => $subjects,
            'currentStatus' => $status,
            'currentSubject' => $subject,
            'search' => $search
        ]);
    }

    public function show($role, $id){
        $user = $this->getCurrentUser($role);

        if(!$user) {
            return redirect('/login');
        }

        $message = tbl_contact_message::with(['customer', 'handler'])->findOrFail($id);

        return view('shared.contactMessagePage.contactMessageDetailPage', [
            'role' => $role,
            'user' => $user,
            'message' => $message
        ]);
    }

    public function markRead($role, $id){
        $user = $this->getCurrentUser($role);

        if(!$user) {
            return redirect('/login');
        }

        tbl_contact_message::where('message_id', $id)
            ->where('status', 'unread')
            ->update([
                'status' => 'read',
                'read_at' => now(),
                'handled_by' => $user->user_id
            ]);

        return redirect('/'.$role.'/customerMessages/'.$id);
    }

    public function update(Request $request, $role, $id){
        $user = $this->getCurrentUser($role);

        if(!$user) {
            return redirect('/login');
        }

        $validated = $request->validate([
            'status' => 'required|in:read,resolved',
            'staff_notes' => 'nullable|string|max:5000',
            'version' => 'required|string'
        ]);

        return DB::transaction(function() use ($validated, $user, $role, $id) {
            $message = tbl_contact_message::where('message_id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            $version = hash('sha256', json_encode([
                $message->status,
                $message->staff_notes,
                $message->handled_by,
                $message->getRawOriginal('updated_at')
            ]));

            if(!hash_equals($version, $validated['version'])) {
                return redirect('/'.$role.'/customerMessages/'.$id)
                    ->with('error', 'This message was updated by another user. Please review the latest information.');
            }

            $message->status = $validated['status'];
            $message->staff_notes = $validated['staff_notes'] ?? null;
            $message->handled_by = $user->user_id;

            if(!$message->read_at) {
                $message->read_at = now();
            }

            if($message->status === 'resolved') {
                $message->resolved_at = $message->resolved_at ?? now();
            } else {
                $message->resolved_at = null;
            }

            $message->save();

            return redirect('/'.$role.'/customerMessages/'.$id)
                ->with('success', 'Message updated successfully.');
        });
    }
}