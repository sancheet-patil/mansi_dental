@extends('layouts.layout')
@section('frontend')
<div class="row">
    <div class="col-sm-12">
        <div class="page-title-box">
            <h4 class="page-title">New Work For Patient</h4>
        </div>
    </div>
</div>

@if ($doctors->isEmpty() || $workItems->isEmpty() || $shades->isEmpty())
    <div class="alert alert-warning">
        Before adding a patient, please create at least one
        @if ($doctors->isEmpty()) <a href="{{ route('doctor.list') }}">doctor</a>@endif
        @if ($workItems->isEmpty()) <a href="{{ route('work_item.list') }}">work item</a>@endif
        @if ($shades->isEmpty()) <a href="{{ route('tooth_shade.list') }}">shade</a>@endif.
    </div>
@endif

<div class="card">
    <div class="card-body bootstrap-select-1">
        <form action="{{ route('patient.save') }}" method="post">
            @csrf
            <div class="form-row">
                <div class="form-group col-md-8">
                    <label for="patient_name">Patient name</label>
                    <input id="patient_name" type="text" class="form-control @error('patient_name') is-invalid @enderror"
                           name="patient_name" value="{{ old('patient_name') }}" required maxlength="255">
                    @error('patient_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-group col-md-4">
                    <label for="age">Age</label>
                    <input id="age" type="number" min="0" max="150" class="form-control @error('age') is-invalid @enderror"
                           name="age" value="{{ old('age') }}" required>
                    @error('age')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="form-group">
                <label>Referred doctor</label>
                <select class="select2 form-control" name="doctor_id" required data-placeholder="Select referred doctor">
                    <option value="">Select referred doctor</option>
                    @foreach ($doctors as $doctor)
                        <option value="{{ $doctor->id }}" @if(old('doctor_id') == $doctor->id) selected @endif>{{ $doctor->full_name }} — {{ $doctor->ClinicName }}</option>
                    @endforeach
                </select>
                @error('doctor_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label>Tooth numbers</label>
                <select class="select2 select2-multiple" name="tooth_number[]" multiple="multiple" required data-placeholder="Select tooth numbers">
                    @foreach ([1, 2, 3, 4] as $quadrant)
                        <optgroup label="Quadrant {{ $quadrant }}">
                            @foreach (range(1, 8) as $tooth)
                                @php $code = $quadrant * 10 + $tooth; @endphp
                                <option value="{{ $code }}" @if(in_array($code, (array) old('tooth_number', []))) selected @endif>{{ $code }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                @error('tooth_number')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>

            <div class="form-row">
                <div class="form-group col-md-4">
                    <label>Work item</label>
                    <select class="select2 form-control" name="work_item_id" required>
                        <option value="">Select work item</option>
                        @foreach ($workItems as $item)
                            <option value="{{ $item->id }}" @if(old('work_item_id') == $item->id) selected @endif>{{ $item->work_item }} ({{ $item->warranty_period }} yr warranty)</option>
                        @endforeach
                    </select>
                    @error('work_item_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="form-group col-md-4">
                    <label>Abutments</label>
                    <select class="select2 form-control" name="abutments">
                        <option value="NONE">None</option>
                        <option value="Joint" @if(old('abutments') === 'Joint') selected @endif>Joint</option>
                        <option value="Separate" @if(old('abutments') === 'Separate') selected @endif>Separate</option>
                    </select>
                </div>
                <div class="form-group col-md-4">
                    <label>Shade</label>
                    <select class="select2 form-control" name="shade_id" required>
                        <option value="">Select shade</option>
                        @foreach ($shades as $item)
                            <option value="{{ $item->id }}" @if(old('shade_id') == $item->id) selected @endif>{{ $item->shade_code }}</option>
                        @endforeach
                    </select>
                    @error('shade_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
            </div>

            <button type="submit" class="btn btn-primary"><i class="fa fa-qrcode mr-1"></i> Save &amp; Download QR Code</button>
            <a href="{{ route('patient.list') }}" class="btn btn-light ml-2">Go to patient list</a>
        </form>
    </div>
</div>
@endsection
