<?php

namespace App\Http\Requests;

use App\Enums\ReportReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReportRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && ! $this->user()->isSuspended();
    }

    /**
     * Normalize input before validation.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->details)) {
            $details = trim($this->details);

            $this->merge(['details' => $details === '' ? null : $details]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxDetails = (int) config('nulisco.reports.details_max_chars', 500);

        return [
            'target_type' => ['required', 'string', Rule::in(['post', 'user'])],
            'target_id' => ['required', 'integer'],
            'reason' => ['required', Rule::enum(ReportReason::class)],
            'details' => ['nullable', 'string', 'max:'.$maxDetails],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'target_type.required' => 'Jenis target laporan wajib diisi.',
            'target_type.in' => 'Jenis target laporan tidak valid.',
            'target_id.required' => 'Target laporan wajib diisi.',
            'target_id.integer' => 'Target laporan tidak valid.',
            'reason.required' => 'Alasan laporan wajib dipilih.',
            'reason.enum' => 'Alasan laporan tidak valid.',
            'details.max' => 'Catatan maksimal :max karakter.',
        ];
    }
}
