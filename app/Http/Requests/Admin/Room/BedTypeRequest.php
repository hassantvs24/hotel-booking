<?php

namespace App\Http\Requests\Admin\Room;

use Illuminate\Foundation\Http\FormRequest;

class BedTypeRequest extends FormRequest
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
        $modelId = $this->bed_type ?: null;

        // A name has to be new among the types you can see: the shared ones and, for an owner, their own. The admin's names
        // only have to differ from the other shared ones. Two owners can both have a "Queen".
        $user = $this->user();

        $uniqueName = \Illuminate\Validation\Rule::unique('bed_types', 'name')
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
            'name'      => ['required', 'string', 'max:255', $uniqueName],
            'capacity'  => 'required|integer',
            'total_bed'  => 'required|integer',
            'bed_size'  => 'required|integer',
        ];
    }
    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required'     => 'name is required',
            'name.string'       => 'name must be a string',
            'capacity.required' => 'capacity is required',
            'capacity.integer'  => 'capacity must be a number',
            'total_bed.required' => 'Total bed is required',
            'total_bed.integer' => 'capacity must be a number',
            'bed_size.required' => 'Bed size is required',
            'bed_size.integer'  => 'capacity must be a number',
        ];
    }
}
