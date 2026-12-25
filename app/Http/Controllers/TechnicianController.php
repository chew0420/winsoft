<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\tbl_service_request;
use App\Models\tbl_user;

class TechnicianController extends Controller
{
    public function updateStatus(Request $request, $id){
        abort_unless(
            filter_var(
                $id,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1
                    ]
                ]
            ) !== false,
            404
        );

        if(!session()->has('LoggedTechnician')) {
            return redirect('/login');
        }

        $technician = tbl_user::where('user_id', session('LoggedUserId'))
            ->where('email', session('LoggedTechnician'))
            ->where('role', 'technician')
            ->where('status', 'active')
            ->first();

        if(!$technician) {
            return redirect('/login');
        }

        $validated = $request->validate([

            'status' => [
                'bail',
                'required',
                'string',
                'in:confirmed,in-progress,completed'
            ],

            'technician_notes' => [
                'bail',
                'required',
                'string',
                'max:2000',
                'regex:/[^\s\p{Z}\p{C}]/u',
                'not_regex:/\x00/'
            ],

            'quotation' => [
                'bail',
                'nullable',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:99999999.99'
            ],

            'final_price' => [
                'exclude_unless:status,completed',
                'bail',
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:99999999.99'
            ]

        ]);

        return DB::transaction(function() use ($validated, $technician, $id) {
            $job = tbl_service_request::where('request_id', $id)
                ->where('technician_id', $technician->user_id)
                ->lockForUpdate()
                ->first();

            if(!$job) {
                return redirect()->back()->with('error', 'Job not found or access denied.');
            }

            $allowedTransitions = [
                'pending' => ['confirmed'],
                'confirmed' => ['confirmed', 'in-progress'],
                'in-progress' => ['in-progress', 'completed']
            ];

            $status = $validated['status'];

            if(!in_array($status, $allowedTransitions[$job->status] ?? [])) {
                return redirect()->back()->with('error', 'Invalid job status transition.');
            }

            $currentDate = now()->format('d/m/Y H:i');
            $statusText = ucwords(str_replace('-', ' ', $status));
            $newNote = '['.$currentDate.'] '.$statusText.': '.$validated['technician_notes'];

            $combinedNotes = $job->technician_notes
                ? $job->technician_notes."\n".$newNote
                : $newNote;

            if (strlen($combinedNotes) > 65535) {

                throw \Illuminate\Validation\ValidationException::withMessages([
                    'technician_notes' =>
                        'The repair note history has reached its storage limit. Please contact the administrator.'
                ]);

            }

            $job->technician_notes = $combinedNotes;

            $job->status = $status;

            if(isset($validated['quotation'])) {
                $job->quotation = $validated['quotation'];
            }

            if($status === 'completed') {
                $job->final_price = $validated['final_price'];
                $job->completed_date = now();
            }

            $job->save();

            return redirect()->back()->with('success', 'Job updated successfully!');
        });
    }

    public function jobHistory(){
        if(!session()->has('LoggedTechnician')) {
            return redirect('/login');
        }

        $technician = tbl_user::where('user_id', session('LoggedUserId'))
            ->where('email', session('LoggedTechnician'))
            ->where('role', 'technician')
            ->where('status', 'active')
            ->first();

        if(!$technician) {
            return redirect('/login');
        }

        $query = tbl_service_request::where('technician_id', $technician->user_id)
            ->where('status', 'completed');

        $stats = [
            'total_completed' => (clone $query)->count(),
            'monthly_completed' => (clone $query)
                ->whereYear('completed_date', now()->year)
                ->whereMonth('completed_date', now()->month)
                ->count(),
            'total_service_value' => (clone $query)->sum('final_price')
        ];

        $jobHistories = $query->with('user')
            ->orderBy('completed_date', 'desc')
            ->orderBy('request_id', 'desc')
            ->get();

        return view('technician.jobHistoryPage.jobHistoryPage', [
            'technician' => $technician,
            'jobHistories' => $jobHistories,
            'stats' => $stats
        ]);
    }
}