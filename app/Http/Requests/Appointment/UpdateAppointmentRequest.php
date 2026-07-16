<?php

namespace App\Http\Requests\Appointment;

use App\Http\Requests\BaseFormRequest;

class UpdateAppointmentRequest extends BaseFormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('appointment'));
    }

    public function rules(): array
    {
        return [
            'patient_id'       => 'required|exists:tbl_patients,id',
            'doctor_id'        => 'required|exists:tbl_doctors,id',
            'appointment_date' => 'required|date',
            'appointment_time' => 'required|date_format:H:i',
            'type'             => 'required|in:op,emergency,consult,followup',
            'status'           => 'required|in:scheduled,completed,cancelled,no_show',
            'notes'            => 'nullable|string|max:1000',
        ];
    }
}
