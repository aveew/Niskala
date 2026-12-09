<?php

namespace App\Http\Requests\Admin;

use App\Models\Campaign;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCampaignRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'target_amount' => ['required', 'numeric', 'min:100000', 'max:999999999999.99'],
            'status' => ['required', 'string', Rule::in([Campaign::STATUS_ACTIVE, Campaign::STATUS_CLOSED, Campaign::STATUS_DRAFT])],
        ];
    }
}
