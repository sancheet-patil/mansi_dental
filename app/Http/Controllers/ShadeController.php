<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\patient_work;
use App\Models\tooth_shade;

class ShadeController extends Controller
{
    public function index()
    {
        $ToothShades = tooth_shade::all();
        return view('Frontend.tooth_shade', compact('ToothShades'));
    }

    public function save(Request $request)
    {
        $data = $request->validate(['shade_code' => 'required|string|max:50']);

        $ToothShade = new tooth_shade();
        $ToothShade->shade_code = $data['shade_code'];
        $ToothShade->save();

        return back()->with('Succes', 'Successfully Added');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'toothshade_id' => 'required|exists:tooth_shade,id',
            'shade_code'    => 'required|string|max:50',
        ]);

        $ToothShade = tooth_shade::findOrFail($data['toothshade_id']);
        $ToothShade->shade_code = $data['shade_code'];
        $ToothShade->save();

        return back()->with('Succes', 'Successfully Edited');
    }

    public function delete(Request $request)
    {
        $request->validate(['toothshade_id' => 'required|exists:tooth_shade,id']);
        $ToothShade = tooth_shade::findOrFail($request->toothshade_id);

        $used = patient_work::where('shade', $ToothShade->id)->count();
        if ($used > 0) {
            return back()->with('error', "Cannot delete shade \"{$ToothShade->shade_code}\": it is used by {$used} patient record(s).");
        }

        $ToothShade->delete();
        return back()->with('Succes', 'Successfully Deleted');
    }
}
