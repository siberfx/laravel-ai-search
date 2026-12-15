<?php

declare(strict_types=1);

namespace Siberfx\AiSearch\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Validates the optional ?page= parameter of the sitemap endpoint.
 * Invalid input returns 404 (not a redirect or JSON error) because the
 * response is XML consumed by crawlers.
 */
final class SitemapRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ];
    }

    public function page(): ?int
    {
        return $this->filled('page') ? (int) $this->input('page') : null;
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response('Not found.', 404)->header('Content-Type', 'text/plain; charset=UTF-8'));
    }
}
