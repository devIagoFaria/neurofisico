<?php

namespace App\Support;

use App\Models\User;
use Filament\Forms\Components\TextInput;
use Illuminate\Validation\ValidationException;

class PatientContact
{
    public static function digits(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $value);

        if (
            strlen($digits) === 13 &&
            str_starts_with($digits, '55')
        ) {
            $digits = substr($digits, 2);
        }

        return preg_match(
            '/^[1-9][0-9]9[0-9]{8}$/D',
            $digits
        ) ? $digits : null;
    }

    public static function field(): TextInput
    {
        return TextInput::make('contact')
            ->label('Telefone')
            ->tel()
            ->mask('(99) 99999-9999')
            ->placeholder('(21) 99999-9999')
            ->requiredWithout('email')
            ->live(onBlur: true)
            ->formatStateUsing(function ($state) {
                $d = self::digits($state);

                return $d
                    ? '(' . substr($d, 0, 2) . ') '
                        . substr($d, 2, 5) . '-'
                        . substr($d, 7)
                    : $state;
            })
            ->rules([
                'regex:/^\([1-9][0-9]\) 9[0-9]{4}-[0-9]{4}$/D',

                fn (?User $record) =>
                    function ($attribute, $value, $fail) use ($record) {

                        $d = self::digits($value);

                        if (
                            $d &&
                            User::where('patient_login_phone', '55' . $d)
                                ->when(
                                    $record,
                                    fn ($q) => $q->where(
                                        'id',
                                        '!=',
                                        $record->id
                                    )
                                )
                                ->exists()
                        ) {
                            $fail(
                                'Este telefone já está cadastrado em outro paciente.'
                            );
                        }
                    }
            ])
            ->validationMessages([
                'regex' => 'Informe o celular no formato (00) 00000-0000.'
            ]);
    }

    public static function normalize(array $data): array
    {
        $data['email'] = filled($data['email'] ?? null)
            ? strtolower(trim($data['email']))
            : null;

        $raw = $data['contact'] ?? null;

        $data['contact'] = self::digits($raw);

        if (filled($raw) && !$data['contact']) {
            throw ValidationException::withMessages([
                'data.contact' => 'Telefone inválido.'
            ]);
        }

        if (!$data['email'] && !$data['contact']) {
            throw ValidationException::withMessages([
                'data.email' => 'Informe e-mail ou telefone.'
            ]);
        }

        $data['region_code'] = $data['contact'] ? '55' : null;

        return $data;
    }
}
