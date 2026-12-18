<?php

namespace App\Http\Requests;

use App\Enums\CardDesign;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCardRequest extends FormRequest
{
    public const MESSAGE_MAX_LENGTH = 500;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'recipient_name' => ['required', 'string', 'max:100'],
            'recipient_email' => ['required', 'email', 'max:255'],
            'design' => ['required', Rule::enum(CardDesign::class)],
            'message' => ['required', 'string', 'max:'.self::MESSAGE_MAX_LENGTH],
            'sender_name' => ['required', 'string', 'max:100'],
            'sender_email' => ['nullable', 'email', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'recipient_name' => "recipient's name",
            'recipient_email' => "recipient's email",
            'sender_name' => 'your name',
            'sender_email' => 'your email',
        ];
    }
}
