<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\doctors;
use App\Models\patient_work;
use App\Models\work_item;
use Carbon\Carbon;

class DoctorController extends Controller
{
    private const RULES = [
        'first_name'   => 'required|string|max:100',
        'last_name'    => 'required|string|max:100',
        'clinic_name'  => 'required|string|max:255',
        'address'      => 'required|string|max:1000',
        'phone_number' => 'required|digits_between:7,15',
    ];

    public function index()
    {
        $doctors = doctors::all();
        return view('Frontend.doctor', compact('doctors'));
    }

    public function save(Request $request)
    {
        $data = $request->validate(self::RULES + [
            'image' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:2048',
        ]);

        $doctor = new doctors();
        $doctor->FirstName = $data['first_name'];
        $doctor->LastName = $data['last_name'];
        $doctor->PhoneNumber = $data['phone_number'];
        $doctor->Address = $data['address'];
        $doctor->ClinicName = $data['clinic_name'];
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time().'_'.uniqid().'.'.$file->guessExtension();
            $file->move(public_path('ProfilePic'), $filename);
            $doctor->ProfilePic = 'ProfilePic/'.$filename;
        }
        $doctor->save();

        return back()->with('Succes', 'Successfully Added!!!');
    }

    public function update(Request $request)
    {
        $data = $request->validate(['doctor_id' => 'required|exists:doctors,id'] + self::RULES);

        $doctor = doctors::findOrFail($data['doctor_id']);
        $doctor->FirstName = $data['first_name'];
        $doctor->LastName = $data['last_name'];
        $doctor->PhoneNumber = $data['phone_number'];
        $doctor->Address = $data['address'];
        $doctor->ClinicName = $data['clinic_name'];
        $doctor->save();

        return back()->with('Succes', 'Successfully Edited!!!');
    }

    public function delete(Request $request)
    {
        $request->validate(['doctor_id' => 'required|exists:doctors,id']);
        $doctor = doctors::findOrFail($request->doctor_id);

        $used = $doctor->patients()->count();
        if ($used > 0) {
            return back()->with('error', "Cannot delete Dr. {$doctor->full_name}: {$used} patient record(s) are linked to this doctor.");
        }

        $doctor->delete();
        return back()->with('Succes', 'Successfully Deleted!!!');
    }

    public function invoice(Request $request)
    {
        $data = $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'dateFrom'  => 'required|date',
            'dateTo'    => 'required|date|after:dateFrom',
        ], [], ['dateFrom' => 'from date', 'dateTo' => 'to date']);

        $doctor = doctors::findOrFail($data['doctor_id']);
        $patient_work = patient_work::with('work')
            ->where('doctor_id', $doctor->id)
            ->whereBetween('created_at', [Carbon::parse($data['dateFrom']), Carbon::parse($data['dateTo'])])
            ->get();

        if ($patient_work->isEmpty()) {
            return back()->with('error', "No work found for Dr. {$doctor->full_name} in the selected date range.");
        }

        $invoice = \ConsoleTVs\Invoices\Classes\Invoice::make();
        foreach ($patient_work as $patient) {
            $work = $patient->work;
            if (!$work) {
                continue;
            }
            $quantity = count(explode(',', $patient->tooth_Number));
            // 5th addItem() argument is an image URL; passing the patient name there made dompdf
            // try to download "/<patient name>" and hang. Show the patient in the item name instead.
            $invoice->addItem($work->work_item.' — '.$patient->patient_name, $work->price, $quantity, $patient->work_code);
        }
        $invoice->number($doctor->id);
        $invoice->with_pagination(true);
        $invoice->duplicate_header(true);
        $invoice->due_date(Carbon::now()->addMonths(1));
        $invoice->notes('Bill to be paid hand to hand!!!!');
        $invoice->customer([
            'name'      => $doctor->ClinicName,
            'id'        => $doctor->id,
            'phone'     => $doctor->PhoneNumber,
            'location'  => $doctor->Address,
            'country'   => 'India',
        ]);

        return $invoice->download($doctor->FirstName);
    }
}
