<?php

namespace App\Http\Requests;

use App\Models\Note;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:2', 'max:255'],
            'content' => ['required', 'string', 'min:2', 'max:5000'],
            'category' => ['required', 'string', Rule::in(array_keys(Note::categoryOptions()))],
            'color' => ['required', 'string', Rule::in(array_keys(Note::colorOptions()))],
            'priority' => ['required', 'string', Rule::in(array_keys(Note::priorityOptions()))],
            'is_pinned' => ['sometimes', 'boolean'],
            'is_done' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Укажите заголовок заметки.',
            'title.min' => 'Заголовок должен быть не короче 2 символов.',
            'content.required' => 'Введите текст заметки.',
            'content.min' => 'Текст заметки должен быть не короче 2 символов.',
        ];
    }
}