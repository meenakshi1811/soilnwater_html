<?php

namespace App\Http\Controllers\Institute;

use App\Http\Controllers\Controller;
use App\Models\Institute;
use App\Models\InstituteEnquiry;
use App\Support\ManagedInstitute;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class InstituteEnquiryController extends Controller
{
    /**
     * The Enquiries page, and its DataTable's rows (the same URL, asked by the table: this page is
     * under several portals' routes).
     */
    public function index(Request $request): View|JsonResponse
    {
        // (the owner's own, or the one an admin manages: an associate book seller's)
        $institute = ManagedInstitute::current();
        abort_unless($institute, 404);

        if ($request->ajax()) {
            return $this->data($request, $institute);
        }

        // (an admin looking does not mark them seen for the owner, except for an associate seller,
        // whose enquiries only the admin reads)
        if (! ManagedInstitute::fromAdmin() || $institute->is_associate) {
            $institute->enquiries()->where('status', 'new')->update(['status' => 'seen']);
        }

        return view('backend.institute.enquiries.index', compact('institute'));
    }

    /** The Enquiries DataTable: its search box looks in the name, subject, message, email and phone */
    private function data(Request $request, Institute $institute): JsonResponse
    {
        $search = trim((string) $request->input('search.value', ''));
        $query = InstituteEnquiry::query()
            ->where('institute_id', $institute->id)
            ->with(['user:id,name,email', 'material:id,title']);

        // (the variables by name, not compact(): an arrow function only takes in those it names)
        $cell = fn (string $column) => fn (InstituteEnquiry $enquiry): string => view('backend.institute.enquiries.partials.cell', ['column' => $column, 'enquiry' => $enquiry])->render();

        return DataTables::eloquent($query)
            ->filter(function ($query) use ($search): void {
                if ($search === '') {
                    return;
                }
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
                $query->where(fn ($q) => $q->where('name', 'like', $like)
                    ->orWhere('subject', 'like', $like)
                    ->orWhere('message', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like));
            })
            ->order(function ($query) use ($request): void {
                // (only "Date" sorts; otherwise the newest first)
                $query->orderBy('created_at', $request->filled('order.0.column') && $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc');
            })
            ->addColumn('date', fn (InstituteEnquiry $enquiry): string => $enquiry->created_at?->format('Y-m-d H:i') ?? '—')
            ->addColumn('status_badge', $cell('status'))
            ->addColumn('from', $cell('from'))
            ->addColumn('subject_cell', $cell('subject'))
            ->addColumn('message_cell', $cell('message'))
            ->addColumn('contact', $cell('contact'))
            ->rawColumns(['status_badge', 'from', 'subject_cell', 'message_cell', 'contact'])
            // (only what the table shows)
            ->only(['id', 'date', 'status_badge', 'from', 'subject_cell', 'message_cell', 'contact'])
            ->make(true);
    }
}
