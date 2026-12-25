<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\doctors;
use App\Models\patient_work;
use App\Models\tooth_shade;
use App\Models\work_item;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Carbon\Carbon;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $query = patient_work::with(['doctor', 'work', 'toothShade'])->latest();

        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->doctor_id);
        }
        if ($request->input('warranty') === 'active') {
            $query->whereDate('warranty_expiry_date', '>=', today());
        } elseif ($request->input('warranty') === 'expiring') {
            $query->whereBetween('warranty_expiry_date', [today(), today()->addDays(30)]);
        } elseif ($request->input('warranty') === 'expired') {
            $query->whereDate('warranty_expiry_date', '<', today());
        }

        return view('Frontend.patient', [
            'patient'   => $query->get(),
            'doctors'   => doctors::orderBy('FirstName')->get(),
            'workItems' => work_item::orderBy('work_item')->get(),
            'shades'    => tooth_shade::orderBy('shade_code')->get(),
        ]);
    }

    public function addView()
    {
        return view('Frontend.new_patient', [
            'doctors'   => doctors::orderBy('FirstName')->get(),
            'workItems' => work_item::orderBy('work_item')->get(),
            'shades'    => tooth_shade::orderBy('shade_code')->get(),
        ]);
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'patient_name'   => 'required|string|max:255',
            'age'            => 'required|integer|min:0|max:150',
            'doctor_id'      => 'required|exists:doctors,id',
            'tooth_number'   => 'required|array|min:1',
            'tooth_number.*' => 'integer|between:11,48',
            'work_item_id'   => 'required|exists:work_item,id',
            'shade_id'       => 'required|exists:tooth_shade,id',
            'abutments'      => 'nullable|in:NONE,Joint,Separate',
        ], [], [
            'doctor_id'    => 'referred doctor',
            'work_item_id' => 'work item',
            'shade_id'     => 'shade',
        ]);

        $work = work_item::findOrFail($data['work_item_id']);

        $patient = new patient_work();
        $patient->patient_name = $data['patient_name'];
        $patient->age = $data['age'];
        $patient->doctor_id = $data['doctor_id'];
        $patient->tooth_Number = implode(',', $data['tooth_number']);
        $patient->work_id = $work->id;
        $patient->shade = $data['shade_id'];
        $patient->abutments = $data['abutments'] ?? null;
        $patient->work_code = $this->newWorkCode();
        $patient->warranty_expiry_date = Carbon::now()->addYears($work->warranty_period);
        $patient->save();

        return $this->downloadQr($patient, true);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'patient_id'   => 'required|exists:patient_work,id',
            'patient_name' => 'required|string|max:255',
            'doctor_id'    => 'required|exists:doctors,id',
            'tooth_number' => ['required', 'regex:/^\s*\d{2}(\s*,\s*\d{2})*\s*$/'],
            'work_item_id' => 'required|exists:work_item,id',
            'shade_id'     => 'required|exists:tooth_shade,id',
        ], [
            'tooth_number.regex' => 'Tooth numbers must be two-digit numbers separated by commas, e.g. 11,12,21.',
        ], [
            'doctor_id'    => 'referred doctor',
            'work_item_id' => 'work item',
            'shade_id'     => 'shade',
        ]);

        $patient = patient_work::findOrFail($data['patient_id']);
        $workChanged = (int) $patient->work_id !== (int) $data['work_item_id'];

        $patient->patient_name = $data['patient_name'];
        $patient->doctor_id = $data['doctor_id'];
        $patient->tooth_Number = preg_replace('/\s+/', '', $data['tooth_number']);
        $patient->work_id = $data['work_item_id'];
        $patient->shade = $data['shade_id'];
        if ($workChanged) {
            // Warranty runs from the original job date with the new work item's period.
            $years = work_item::find($data['work_item_id'])->warranty_period;
            $patient->warranty_expiry_date = Carbon::parse($patient->created_at)->addYears($years);
        }
        $patient->save();

        // QR content changed: drop cached image so the next download regenerates it.
        $this->forgetQr($patient);

        return back()->with('Succes', 'Successfully Updated!!!');
    }

    public function delete(Request $request)
    {
        $request->validate(['patient_id' => 'required|exists:patient_work,id']);

        $patient = patient_work::findOrFail($request->patient_id);
        $this->forgetQr($patient);
        $patient->delete();

        return back()->with('Succes', 'Successfully Deleted!!!');
    }

    public function qrcode($id)
    {
        return $this->downloadQr(patient_work::findOrFail($id));
    }

    /** Unique code like PR2026xxxxxx. */
    private function newWorkCode(): string
    {
        do {
            $code = 'PR'.date('Y').random_int(100000, 999999);
        } while (patient_work::where('work_code', $code)->exists());

        return $code;
    }

    private function qrFormat(): string
    {
        // PNG output needs the imagick extension; fall back to SVG (no extension required).
        return extension_loaded('imagick') ? 'png' : 'svg';
    }

    private function qrPath(patient_work $patient, string $format): string
    {
        return public_path('QrCode/'.$patient->work_code.'.'.$format);
    }

    private function forgetQr(patient_work $patient): void
    {
        foreach (['png', 'svg'] as $format) {
            $path = $this->qrPath($patient, $format);
            if (file_exists($path)) {
                @unlink($path);
            }
        }
    }

    /**
     * Build the patient's QR image (stored by unique work code) and send it as a download.
     * The image is regenerated when missing or when $regenerate is true.
     */
    private function downloadQr(patient_work $patient, bool $regenerate = false)
    {
        $format = $this->qrFormat();
        $mime = $format === 'png' ? 'image/png' : 'image/svg+xml';
        $path = $this->qrPath($patient, $format);

        if ($regenerate || !file_exists($path)) {
            $expiry = $patient->warranty_expiry_date ? Carbon::parse($patient->warranty_expiry_date)->format('d-m-Y') : '-';
            $content = " \n Patient Name : ".$patient->patient_name
                ." \n Tooth Number : ".$patient->tooth_Number
                ."\n Work : ".(optional($patient->work)->work_item ?? '-')
                ."\n Warranty Expiry:".$expiry;

            if (!is_dir(dirname($path))) {
                mkdir(dirname($path), 0755, true);
            }
            QrCode::size(250)->format($format)->generate($content, $path);
        }

        $downloadName = preg_replace('/[^A-Za-z0-9_\- ]/', '', $patient->patient_name) ?: $patient->work_code;
        return response()->download($path, $downloadName.'.'.$format, ['Content-Type' => $mime]);
    }
}
