<?php

namespace App\Http\Requests\Appointment;

use App\Http\Requests\BaseFormRequest;

class StoreAppointmentRequest extends BaseFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        // Patients may only book for their own patient record.
        if ($user->hasRole('patient')) {
            $own = \App\Models\Patient::where('user_id', $user->id)->value('id');

            return $own && (int) $this->input('patient_id') === (int) $own;
        }

        // Doctors book for their patients; staff need the explicit permission.
        return $user->hasRole('doctor') || $user->can('create appointments');
    }

    public function rules(): array
    {
        return [
            'patient_id'       => 'required|exists:tbl_patients,id',
            'doctor_id'        => 'required|exists:tbl_doctors,id',
            'appointment_date' => 'required|date|after_or_equal:today',
            'appointment_time' => 'required|date_format:H:i',
            'type'             => 'required|in:op,emergency,consult,followup',
            'status'           => 'required|in:scheduled,completed,cancelled,no_show',
            'notes'            => 'nullable|string|max:1000',
        ];
    }
}
