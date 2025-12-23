<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportIssueRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->hasGithubAccount();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'github_issue_number' => ['required', 'string'],
            'github_repo_owner' => ['required', 'string'],
            'github_repo_name' => ['required', 'string'],
            'bounty_amount_cents' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'bounty_amount_cents.min' => 'Bounty amount must be at least $0',
        ];
    }
}
