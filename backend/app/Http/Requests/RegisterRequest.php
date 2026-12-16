<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use OpenApi\Annotations as OA;

/**
 * @OA\Schema(
 *      title="Register Request",
 *      description="Datos para registrar un nuevo usuario",
 *      type="object",
 *      required={"name", "email", "password", "password_confirmation"}
 * )
 */
class RegisterRequest extends FormRequest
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
        return [
            'tipo' => ['nullable', 'in:CANDIDATO,EMPRESA'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', 'unique:usuarios'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'apellidos' => ['exclude_if:tipo,EMPRESA', 'required', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'fecha_nacimiento' => ['exclude_if:tipo,EMPRESA', 'required', 'date'],
            'descripcion' => ['nullable', 'required_if:tipo,EMPRESA', 'string'],
            'sector' => ['nullable', 'required_if:tipo,EMPRESA', 'string', 'max:100'],
            'tamano_empresa' => ['nullable', 'required_if:tipo,EMPRESA', 'in:1-10,11-50,51-200,201-500,+500'],
            'web' => ['nullable', 'url', 'max:255'],
            'ubicacion' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'El nombre es obligatorio.',
            'name.string' => 'El nombre debe ser texto.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'El formato del correo no es válido.',
            'email.unique' => 'Este correo ya está registrado.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'descripcion.required_if' => 'La descripción de la empresa es obligatoria.',
            'sector.required_if' => 'El sector es obligatorio.',
            'tamano_empresa.required_if' => 'El tamaño de la empresa es obligatorio.',
            'apellidos.required' => 'Los apellidos son obligatorios.',
            'telefono.max' => 'El teléfono es demasiado largo.',
            'fecha_nacimiento.required' => 'La fecha de nacimiento es obligatoria.',
            'fecha_nacimiento.date' => 'La fecha de nacimiento no es válida.',
            'ubicacion.required' => 'La ubicación es obligatoria.',
        ];
    }
}
