<?php

namespace App\Http\Requests\Admin\Room;

use Illuminate\Foundation\Http\FormRequest;

class RoomTypeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize() : bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules() : array
    {
        $modelId = $this->room_type ?: null;

        // A name has to be new among the types you can see: the shared ones and, for an owner, their own. The admin's names
        // only have to differ from the other shared ones. Two owners can both have a "Deluxe".
        $user = $this->user();

        $uniqueName = \Illuminate\Validation\Rule::unique('room_types', 'name')
            ->where(fn ($q) => $q->where(function ($w) use ($user) {
                $w->whereNull('owner_user_id');

                if ($user && !$user->is_admin) {
                    $w->orWhere('owner_user_id', $user->id);
                }
            }));

        if ($this->method() === 'PUT' && $modelId !== null) {
            $uniqueName->ignore($modelId);
        }

        return [
            'name'  => ['required', 'string', 'max:255', $uniqueName],
            'notes' => 'nullable|string',
            'icon'  => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */

    public function messages() : array
    {
        return [
            'name.required' => 'The name field is required.',
            'name.string'   => 'The name field must be a string.',
            'name.max'      => 'The name field must not exceed 255 characters.',
            'name.unique'   => 'The name field must be unique.',
            'notes.string'  => 'The notes field must be a string.',
        ];
    }
}
