<?php

namespace App\Http\Requests\Admin\Room;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RoomRequest extends FormRequest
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
        $modelId = $this->room ?: null;

        // Two hotels can both have a "Deluxe Room"; a name only has to be new within its own property
        $propertyId = $this->propertyIdForNameCheck($modelId);

        $uniqueName = \Illuminate\Validation\Rule::unique('rooms', 'name')
            ->where(fn ($q) => $propertyId ? $q->where('property_id', $propertyId) : $q)
            ->whereNull('deleted_at');

        if ($this->method() === 'PUT' && $modelId !== null) {
            $uniqueName->ignore($modelId);
        }

        $creating = $this->method() === 'POST';

        // "Deluxe" x 5 is saved as Deluxe 1 ... Deluxe 5, so the plain name does not have to be unused
        $nameRules = ['required', 'string', 'max:255'];
        if (!($creating && (int) $this->input('quantity', 1) > 1)) {
            $nameRules[] = $uniqueName;
        }

        return [
            'name'           => $nameRules,

            // a new room needs its main (cover) photo; on edit the old one stays unless a new one is sent
            'photo'          => [$creating ? 'required' : 'nullable', 'image', 'max:10240'],
            'gallery'        => 'nullable|array|max:20',
            'gallery.*'      => 'image|max:10240',
            'remove_gallery' => 'nullable|array',
            'gallery_order'  => 'nullable|array',
            'quantity'       => 'nullable|integer|min:1|max:20',
            'room_number'    => 'nullable|integer',   // no longer asked for
            'room_size'      => 'required|integer|min:1|max:10000',
            'guest_capacity' => 'required|integer|min:1|max:50',
            'total_balcony'  => 'nullable|integer|min:0',
            'total_window'   => 'nullable|integer|min:0',
            'extra_bed'       => 'nullable|integer|min:0|max:20',
            // the price of ONE extra bed for ONE night, before VAT and service charge. Blank = not sold online; 0 = free
            'extra_bed_price' => 'nullable|numeric|min:0|max:1000000',
            // a room is never free: 0 or less would let it be booked for nothing
            'base_price'     => 'required|integer|min:1|max:10000000',
            // the lowest price per night at which an offer is accepted without the owner answering it (blank = off). An offer is always
            // below the room's price and at least 1% of it, so only a price in between can ever be reached.
            'auto_accept_min_price' => ['nullable', 'numeric', function ($attribute, $value, $fail) {
                $base = (float) $this->input('base_price');

                if ($value === null || $value === '' || $base <= 0) {
                    return;
                }
                if ((float) $value >= $base) {
                    $fail('This price must be lower than the room price (BDT ' . number_format($base) . '): an offer from a guest is always below the room price.');
                } elseif ((float) $value < $base * 0.01) {
                    $fail('This price is too low: guests cannot offer less than 1% of the room price (BDT ' . number_format($base * 0.01, 2) . ').');
                }
            }],
            'notes'          => 'nullable|string',
            // an owner can pick the shared types and their own, not another owner's
            'bed_type_id'    => ['required', 'integer', $this->typeVisibleToUser('bed_types')],
            'room_type_id'   => ['required', 'integer', $this->typeVisibleToUser('room_types')],
            'property_id'    => 'nullable|integer|exists:properties,id',

            // blank = use the property's rate, else the platform's. Never lower than what the admin set.
            'vat_percent'            => ['nullable', 'numeric', 'min:' . app(\App\Services\Pricing\PriceService::class)->platformRates()['vat_percent'], 'max:100'],
            'service_charge_percent' => ['nullable', 'numeric', 'min:' . app(\App\Services\Pricing\PriceService::class)->platformRates()['service_charge_percent'], 'max:100'],

        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */

    /** The type must exist and be one this user may use: any for the admin; for an owner the shared ones and their own */
    private function typeVisibleToUser(string $table): \Illuminate\Validation\Rules\Exists
    {
        $user = $this->user();

        return \Illuminate\Validation\Rule::exists($table, 'id')->where(function ($q) use ($user) {
            if ($user && !$user->is_admin) {
                $q->where(function ($w) use ($user) {
                    $w->whereNull('owner_user_id')->orWhere('owner_user_id', $user->id);
                });
            }
        });
    }

    /** The property a room's name is checked against: its own on edit, else the owner's, else the one the admin picked */
    private function propertyIdForNameCheck($roomId): ?int
    {
        if ($roomId && ($room = \App\Models\Room::find($roomId))) {
            return $room->property_id;
        }

        $user = $this->user();

        return $user?->is_admin
            ? ($this->filled('property_id') ? (int) $this->input('property_id') : null)
            : $user?->associated_property?->id;
    }

    public function messages(): array
    {
        $rates = app(\App\Services\Pricing\PriceService::class)->platformRates();

        return [
            'vat_percent.min'            => "VAT cannot be lower than the platform rate ({$rates['vat_percent']}%).",
            'service_charge_percent.min' => "Service charge cannot be lower than the platform rate ({$rates['service_charge_percent']}%).",
            'name.unique'            => 'This property already has a room with this name.',
            'base_price.min'         => 'The price per night must be at least 1 taka.',
            'guest_capacity.min'     => 'Guest capacity must be at least 1.',
            'room_size.min'          => 'The room size must be at least 1.',
            'name.required'          => 'The name field is required.',
            'name.string'            => 'The name must be a string.',
            'name.max'               => 'The name may not be greater than 255 characters.',
            'photo.required'         => 'Please add a main photo for the room.',
            'photo.uploaded'         => 'The main photo could not be uploaded. Please use a photo of 10 MB or less.',
            'gallery.*.uploaded'     => 'An extra photo could not be uploaded. Please use photos of 10 MB or less.',
            'photo.image'           => 'The main photo must be an image (jpg, png, webp ...).',
            'photo.max'              => 'The main photo may not be larger than 10 MB.',
            'gallery.*.image'        => 'Every extra photo must be an image (jpg, png, webp ...).',
            'gallery.*.max'          => 'An extra photo may not be larger than 10 MB.',
            'gallery.max'            => 'You can add up to 20 extra photos.',
            'quantity.max'           => 'You can create up to 20 rooms at once.',
            'quantity.min'           => 'The number of rooms must be at least 1.',
            'room_number.integer'    => 'The room number must be an integer.',
            'room_size.integer'      => 'The room size must be an integer.',
            'guest_capacity.integer' => 'The guest capacity must be an integer.',
            'guest_capacity.required' => 'The guest capacity field is required.',
            'total_balcony.required' => 'The total balcony field is required.',
            'total_balcony.integer'  => 'The total balcony must be an integer.',
            'total_window.required'  => 'The total window field is required.',
            'base_price.required'    => 'The base price field is required.',
            'base_price.integer'     => 'The base price must be a number.',
            'notes.string'           => 'The notes must be a string.',
            'bed_type_id.integer'    => 'The bed type ID must be an integer.',
            'bed_type_id.required'          => 'The bed type field is required.',
            'bed_type_id.exists'     => 'The selected bed type ID is invalid.',
            'room_type_id.integer'   => 'The room type ID must be an integer.',
            'room_type_id.required'          => 'The room type field is required.',
            'room_type_id.exists'    => 'The selected room type ID is invalid.',
            'property_id.required'   => 'The property ID field is required.',
            'property_id.integer'    => 'The property ID must be an integer.',
            'property_id.exists'     => 'The selected property ID is invalid.',
        ];
    }
}
