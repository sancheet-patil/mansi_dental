<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\patient_work;
use App\Models\work_item;

class WorkController extends Controller
{
    private const RULES = [
        'work_item'       => 'required|string|max:255',
        'price'           => 'required|numeric|min:0',
        'warranty_period' => 'required|integer|min:0|max:50',
    ];

    private const NAMES = ['work_item' => 'work item name', 'warranty_period' => 'warranty period (years)'];

    public function index()
    {
        $WorkItem = work_item::all();
        return view('Frontend.work_item', compact('WorkItem'));
    }

    public function save(Request $request)
    {
        $data = $request->validate(self::RULES, [], self::NAMES);

        $WorkItem = new work_item();
        $WorkItem->work_item = $data['work_item'];
        $WorkItem->price = $data['price'];
        $WorkItem->warranty_period = $data['warranty_period'];
        $WorkItem->save();

        return back()->with('Succes', 'Successfully Added');
    }

    public function update(Request $request)
    {
        $data = $request->validate(['work_item_id' => 'required|exists:work_item,id'] + self::RULES, [], self::NAMES);

        $WorkItem = work_item::findOrFail($data['work_item_id']);
        $WorkItem->work_item = $data['work_item'];
        $WorkItem->price = $data['price'];
        $WorkItem->warranty_period = $data['warranty_period'];
        $WorkItem->save();

        return back()->with('Succes', 'Successfully Edited');
    }

    public function delete(Request $request)
    {
        $request->validate(['work_item_id' => 'required|exists:work_item,id']);
        $WorkItem = work_item::findOrFail($request->work_item_id);

        $used = patient_work::where('work_id', $WorkItem->id)->count();
        if ($used > 0) {
            return back()->with('error', "Cannot delete \"{$WorkItem->work_item}\": it is used by {$used} patient record(s).");
        }

        $WorkItem->delete();
        return back()->with('Succes', 'Successfully Deleted');
    }
}
