<?php

namespace App\Http\Controllers;

use App\Services\Academic\AcademicRecords;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use RuntimeException;

/** Staff upload the registrar's roster; student and alumni details are checked against it (C# AcademicRecordsController). */
class AcademicRecordsController extends Controller
{
    public function __construct(private AcademicRecords $records) {}

    public function index()
    {
        $summary = $this->records->summary();
        $summary['last_upload'] = $summary['last_upload'] ? Carbon::parse($summary['last_upload'], 'UTC') : null;

        return view('staff.academic-records', ['summary' => $summary, 'errors_list' => (array) session('RosterErrors', [])]);
    }

    public function upload(Request $request)
    {
        $file = $request->file('file');
        if (! $file || ! $file->isValid() || $file->getSize() === 0 || $file->getSize() > 5 * 1024 * 1024 || strtolower($file->getClientOriginalExtension()) !== 'csv') {
            return redirect('/staff/academic-records')->with('Error', "Choose the registrar's .csv file (up to 5 MB).");
        }
        try {
            $r = $this->records->importCsv($file->getRealPath());
        } catch (RuntimeException $e) {
            return redirect('/staff/academic-records')->with('Error', $e->getMessage());
        }

        return redirect('/staff/academic-records')
            ->with('Success', "Roster imported: {$r['added']} added, {$r['updated']} updated, {$r['skipped']} skipped. {$r['synced']} profiles were updated to the registrar's details.")
            ->with('RosterErrors', $r['errors']);
    }

    public function template()
    {
        return response("Student ID,First name,Last name,Program,Year level,Graduation date,GWA,Status\n22-QC12345,Juan,Dela Cruz,BSIT,Graduating,2026-06-15,1.75,Enrolled\n", 200, [
            'Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="academic-records-template.csv"',
        ]);
    }
}
