@extends('layouts.layout')
@section('css')
<link href="{{asset('plugins/datatables/dataTables.bootstrap4.min.css')}}" rel="stylesheet" type="text/css" />
<link href="{{asset('plugins/datatables/buttons.bootstrap4.min.css')}}" rel="stylesheet" type="text/css" />
@stop
@section('frontend')
<div class="row">
    <div class="col-sm-12">
        <div class="page-title-box">
            <div class="float-right">
                <a href="{{ route('patient.addView') }}" class="btn btn-primary waves-effect waves-light">Add New Patient</a>
            </div>
            <h4 class="page-title">Patients</h4>
        </div>
    </div>
</div>

@if (session('Succes'))
    <div class="alert alert-success">{{ session('Succes') }}</div>
@endif

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <form method="get" action="{{ route('patient.list') }}" class="form-row align-items-end mb-3">
                    <div class="col-md-4 mb-2">
                        <label class="mb-1">Referred doctor</label>
                        <select name="doctor_id" class="form-control">
                            <option value="">All doctors</option>
                            @foreach ($doctors as $doctor)
                                <option value="{{ $doctor->id }}" @if(request('doctor_id') == $doctor->id) selected @endif>{{ $doctor->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="mb-1">Warranty</label>
                        <select name="warranty" class="form-control">
                            <option value="">Any</option>
                            <option value="active" @if(request('warranty') === 'active') selected @endif>Active</option>
                            <option value="expiring" @if(request('warranty') === 'expiring') selected @endif>Expiring in 30 days</option>
                            <option value="expired" @if(request('warranty') === 'expired') selected @endif>Expired</option>
                        </select>
                    </div>
                    <div class="col-md-auto mb-2">
                        <button type="submit" class="btn btn-primary">Filter</button>
                        @if (request()->hasAny(['doctor_id', 'warranty']))
                            <a href="{{ route('patient.list') }}" class="btn btn-light">Clear</a>
                        @endif
                    </div>
                </form>

                <table id="datatable-buttons" class="table table-striped table-bordered dt-responsive nowrap" style="border-collapse: collapse; border-spacing: 0; width: 100%;">
                    <thead>
                    <tr>
                        <th>Patient Code</th>
                        <th>Patient Name</th>
                        <th>Referred Doctor</th>
                        <th>Work</th>
                        <th>Teeth</th>
                        <th>Date</th>
                        <th>Warranty Expiry</th>
                        <th class="text-right">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($patient as $patients)
                        @php
                            $expiry = $patients->warranty_expiry_date;
                            $expired = $expiry && $expiry->isPast();
                            $expiringSoon = $expiry && !$expired && $expiry->lte(today()->addDays(30));
                        @endphp
                        <tr>
                            <td>{{ $patients->work_code }}</td>
                            <td>{{ $patients->patient_name }}</td>
                            <td>{{ optional($patients->doctor)->full_name ?? '—' }}</td>
                            <td>{{ optional($patients->work)->work_item ?? '—' }}</td>
                            <td>{{ $patients->tooth_Number }}</td>
                            <td data-order="{{ $patients->created_at }}">{{ optional($patients->created_at)->format('d-m-Y') }}</td>
                            <td data-order="{{ optional($expiry)->format('Y-m-d') }}">
                                {{ optional($expiry)->format('d-m-Y') ?? '—' }}
                                @if ($expired)
                                    <span class="badge badge-soft-danger ml-1">Expired</span>
                                @elseif ($expiringSoon)
                                    <span class="badge badge-soft-warning ml-1">Expiring soon</span>
                                @endif
                            </td>
                            <td class="text-right">
                                <a href="{{ route('patient.qrcode', $patients->id) }}" class="btn btn-secondary btn-sm" title="Download QR code"><i class="fa fa-qrcode"></i></a>
                                <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#edit{{ $patients->id }}" title="Edit"><i class="fa fa-edit"></i></button>
                                <button class="btn btn-danger btn-sm" data-toggle="modal" data-target="#delete{{ $patients->id }}" title="Delete"><i class="fa fa-trash"></i></button>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Modals live outside the table so DataTables doesn't treat them as rows. --}}
@foreach ($patient as $patients)
<div class="modal fade" id="delete{{ $patients->id }}" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Delete Patient</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <form action="{{ route('patient.delete') }}" method="post">
                @csrf
                <input type="hidden" name="patient_id" value="{{ $patients->id }}">
                <div class="modal-body">
                    Are you sure you want to delete <strong>{{ $patients->patient_name }}</strong> ({{ $patients->work_code }})? This cannot be undone.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="edit{{ $patients->id }}" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Details</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <form action="{{ route('patient.update') }}" method="post">
                @csrf
                <input type="hidden" name="patient_id" value="{{ $patients->id }}">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Name</label>
                        <input type="text" class="form-control" value="{{ $patients->patient_name }}" name="patient_name" required>
                    </div>
                    <div class="form-group">
                        <label>Referred doctor</label>
                        <select class="form-control" name="doctor_id" required>
                            @foreach ($doctors as $doctor)
                                <option value="{{ $doctor->id }}" @if($doctor->id == $patients->doctor_id) selected @endif>{{ $doctor->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tooth numbers <small class="text-muted">(comma separated, e.g. 11,12,21)</small></label>
                        <input type="text" class="form-control" value="{{ $patients->tooth_Number }}" name="tooth_number" required>
                    </div>
                    <div class="form-group">
                        <label>Work item</label>
                        <select class="form-control" name="work_item_id" required>
                            @foreach ($workItems as $item)
                                <option value="{{ $item->id }}" @if($item->id == $patients->work_id) selected @endif>{{ $item->work_item }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Shade</label>
                        <select class="form-control" name="shade_id" required>
                            @foreach ($shades as $item)
                                <option value="{{ $item->id }}" @if($item->id == $patients->shade) selected @endif>{{ $item->shade_code }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach
@endsection
@section('script')
<script src="{{asset('plugins/datatables/jquery.dataTables.min.js')}}"></script>
<script src="{{asset('plugins/datatables/dataTables.bootstrap4.min.js')}}"></script>
@endsection
