<?php
namespace App\Http\Requests;

use App\Models\Message;
use Illuminate\Foundation\Http\FormRequest;

class SendMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', [Message::class, $this->route('user')]);
    }

    public function rules(): array
    {
        return ['message' => ['required', 'string', 'max:2000']];
    }
}
