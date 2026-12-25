<?php

namespace App\Http\Requests;

use App\Models\Message;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', [Message::class, $this->route('user')]);
    }

    public function rules(): array
    {
        $type = (string) $this->input('type', 'text');
        $isMedia = in_array($type, ['image', 'video', 'audio'], true);

        $mimes = match ($type) {
            'image' => 'jpg,jpeg,png,gif,webp',
            'video' => 'mp4,webm,mov,m4v,ogv',
            'audio' => 'webm,ogg,mp3,wav,m4a,mp4,aac,weba',
            default => null,
        };

        $rules = [
            'type' => ['nullable', Rule::in(['text', 'image', 'video', 'audio'])],
            'message' => [$isMedia ? 'nullable' : 'required', 'string', 'max:2000'],
        ];

        if ($isMedia && $mimes !== null) {
            $rules['attachment'] = ['required', 'file', 'max:20480', 'mimes:'.$mimes];
        } else {
            $rules['attachment'] = ['prohibited'];
        }

        return $rules;
    }
}
