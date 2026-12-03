<?php

declare(strict_types=1);

namespace App\Modules\Events\Http\Requests;

use App\Core\Tenancy\Rules\SameTenant;
use App\Modules\Events\Models\EventCategory;
use App\Modules\Events\Models\EventConcept;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreConceptRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Catalogue administrable : réservé à settings.manage.
        return $this->user()?->can('settings.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', new SameTenant(EventCategory::class)],
            'description' => ['nullable', 'string', 'max:5000'],
            'duration_minutes' => ['nullable', 'integer', 'min:1'],
            'capacity_min' => ['nullable', 'integer', 'min:1'],
            'capacity_max' => ['nullable', 'integer', 'min:1', 'gte:capacity_min'],
            'base_cost' => ['nullable', 'numeric', 'min:0'],
            'suggested_price' => ['nullable', 'numeric', 'min:0'],
            'required_staff' => ['nullable', 'integer', 'min:0'],
            'requirements' => ['nullable', 'string', 'max:5000'],
            'conditions' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function validatedWithSlug(): array
    {
        $data = $this->validated();

        $routeConcept = $this->route('concept');

        // Slug stable : généré à la création, conservé ensuite.
        if (! $routeConcept instanceof EventConcept) {
            $data['slug'] = Str::slug($data['name']);
        }

        return $data;
    }
}
