<?php

declare(strict_types=1);

// Subset used by the contract DTOs. Missing keys fall back to lang/en (APP_FALLBACK_LOCALE).
return [
    'required' => 'Este campo es obligatorio.',
    'string' => 'Debe ser texto.',
    'email' => 'Escribe un email válido.',
    'enum' => 'El valor seleccionado no es válido.',
    'in' => 'El valor seleccionado no es válido.',
    'integer' => 'Debe ser un número entero.',
    'uuid' => 'Debe ser un UUID válido.',
    'regex' => 'El formato no es válido.',
    'min' => [
        'numeric' => 'Debe ser al menos :min.',
        'string' => 'Debe tener al menos :min caracteres.',
        'array' => 'Debe tener al menos :min elementos.',
    ],
    'max' => [
        'numeric' => 'No puede ser mayor que :max.',
        'string' => 'No puede tener más de :max caracteres.',
        'array' => 'No puede tener más de :max elementos.',
    ],
    'attributes' => [
        'name' => 'nombre',
        'locale' => 'idioma',
        'confirmation' => 'confirmación',
    ],
];
