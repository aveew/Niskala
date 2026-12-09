<?php

namespace App\Http\Requests;

use App\Models\Campaign;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDonationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'campaign_id' => [
                'bail',
                'required',
                'integer',
                Rule::exists('campaigns', 'id')->where('status', Campaign::STATUS_ACTIVE),
            ],
            'donor_email' => ['required', 'string', 'email', 'max:255'],
            'amount' => ['required', 'numeric', 'min:10000'],
        ];
    }
}
