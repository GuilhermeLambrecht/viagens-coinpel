<?php

namespace App\Http\Requests;

use App\Enums\LicenseCategory;
use App\Enums\State;
use App\Http\Requests\Concerns\LowercasesEmail;
use App\Http\Requests\Concerns\RemovesPunctuation;
use App\Http\Requests\Concerns\ValidatesPhoto;
use App\Models\Driver;
use App\Rules\Cpf;
use App\Rules\Phone;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DriverRequest extends FormRequest
{
    use LowercasesEmail, RemovesPunctuation, ValidatesPhoto;

    protected function prepareForValidation(): void
    {
        $this->removePunctuation('cpf', 'zip_code', 'phone');
        $this->lowercaseEmail();
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $uniqueDriver = fn () => Rule::unique(Driver::class)->ignore($this->route('driver'));

        return [
            'name' => ['required', 'string', 'max:255'],
            'birth_date' => ['bail', 'required', 'date_format:Y-m-d', 'after:1900-01-01', 'before_or_equal:-18 years'],
            'registration_number' => ['required', 'string', 'max:20', $uniqueDriver()],
            'cpf' => ['bail', 'required', new Cpf, $uniqueDriver()],
            'rg' => ['required', 'string', 'max:20'],

            'zip_code' => ['bail', 'required', 'string', 'digits:8'],
            'street' => ['required', 'string', 'max:255'],
            'street_number' => ['required', 'string', 'max:10'],
            'city' => ['required', 'string', 'max:255'],
            'state' => ['required', Rule::enum(State::class)],

            'email' => ['required', 'string', 'email', 'max:255', $uniqueDriver()],
            'phone' => ['bail', 'required', new Phone],

            'has_license' => ['required', 'boolean'],
            'license_category' => ['exclude_unless:has_license,1', 'required', Rule::enum(LicenseCategory::class)],
            'license_number' => ['exclude_unless:has_license,1', 'bail', 'required', 'string', 'digits:11', $uniqueDriver()],
            'license_expiry' => ['exclude_unless:has_license,1', 'bail', 'required', 'date_format:m/y', $this->licenseIsNotExpired(...)],

            'photo' => ['nullable', ...$this->photoRules()],
        ];
    }

    /**
     * @return list<callable>
     */
    public function after(): array
    {
        return [$this->checkAgeForBus(...)];
    }

    /**
     * O Código de Trânsito só dá as categorias D e E a partir dos 21 anos (artigo 145).
     */
    private function checkAgeForBus(Validator $validator): void
    {
        $data = $validator->valid();

        if (! isset($data['birth_date'], $data['license_category'])) {
            return;
        }

        if (LicenseCategory::from($data['license_category'])->allowsBus() && Carbon::parse($data['birth_date'])->age < 21) {
            $validator->errors()->add('license_category', 'Para a categoria D ou E, o motorista precisa ter pelo menos 21 anos.');
        }
    }

    /**
     * Uma CNH que venceu depois do cadastro não impede de editar os outros dados do motorista.
     */
    private function licenseIsNotExpired(string $attribute, string $value, Closure $fail): void
    {
        $isUnchanged = $value === $this->route('driver')?->license_expires_at?->format('m/y');

        if (! $isUnchanged && $this->endOfMonth($value)->isPast()) {
            $fail('Esta CNH está vencida.');
        }
    }

    /**
     * Dados no formato da tabela. Sem CNH, os três campos dela ficam vazios.
     *
     * @return array<string, mixed>
     */
    public function driverData(): array
    {
        $data = $this->validated();

        return [
            ...Arr::except($data, ['has_license', 'license_expiry', 'photo']),
            'license_number' => $data['license_number'] ?? null,
            'license_category' => $data['license_category'] ?? null,
            'license_expires_at' => isset($data['license_expiry']) ? $this->endOfMonth($data['license_expiry']) : null,
        ];
    }

    /**
     * A validade é informada como mês e ano, e vale até o último dia do mês.
     */
    private function endOfMonth(string $monthAndYear): Carbon
    {
        return Carbon::createFromFormat('!m/y', $monthAndYear)->endOfMonth();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'birth_date.date_format' => 'Informe uma data de nascimento válida.',
            'birth_date.after' => 'Informe uma data de nascimento válida.',
            'birth_date.before_or_equal' => 'O motorista precisa ter pelo menos 18 anos.',
            'zip_code.digits' => 'Informe um CEP com 8 números.',
            'license_number.digits' => 'Informe os 11 números da CNH.',
            'license_expiry.date_format' => 'Informe o mês e o ano, como 08/30.',
            ...$this->photoMessages(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nome completo',
            'birth_date' => 'data de nascimento',
            'registration_number' => 'matrícula',
            'cpf' => 'CPF',
            'rg' => 'RG',
            'zip_code' => 'CEP',
            'street' => 'logradouro',
            'street_number' => 'número',
            'city' => 'cidade',
            'state' => 'estado',
            'phone' => 'telefone',
            'has_license' => 'CNH',
            'license_category' => 'categoria',
            'license_number' => 'número da CNH',
            'license_expiry' => 'validade',
        ];
    }
}
