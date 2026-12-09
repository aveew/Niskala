<?php

namespace App\Http\Requests\Admin;

use App\Services\DisasterApiService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDisasterEventRequest extends FormRequest
{
    /**
     * Determine if the authenticated admin is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nama_bencana' => ['required', 'string', 'max:255'],
            'lokasi' => ['required', 'string', 'max:255'],
            'sumber_api' => [
                'required',
                'string',
                Rule::in([
                    DisasterApiService::SOURCE_MANUAL,
                    DisasterApiService::SOURCE_PETABENCANA,
                    DisasterApiService::SOURCE_GDACS,
                ]),
            ],
            'koordinat_lat' => ['required', 'numeric', 'between:-90,90'],
            'koordinat_lng' => ['required', 'numeric', 'between:-180,180'],
            'waktu_kejadian' => ['required', 'date'],
        ];
    }
}
