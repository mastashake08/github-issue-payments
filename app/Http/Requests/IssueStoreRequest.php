<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IssueStoreRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'github_issue_number' => ['required', 'string'],
            'github_repo_owner' => ['required', 'string'],
            'github_repo_name' => ['required', 'string'],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string'],
            'state' => ['nullable', 'string', 'in:open,closed'],
            'bounty_amount_cents' => ['nullable', 'integer', 'min:0'],
            'github_user_login' => ['nullable', 'string'],
            'github_url' => ['required', 'url'],
            'labels' => ['nullable', 'array'],
            'github_created_at' => ['nullable', 'date'],
            'github_updated_at' => ['nullable', 'date'],
        ];
    }
}
