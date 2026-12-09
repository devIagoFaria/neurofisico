<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Support\PatientContact;

return new class extends Migration {

    public function up(): void
    {
        $patients = DB::table('users')
            ->where(function ($q) {
                $q->where('type', 3)
                    ->orWhereIn(
                        'id',
                        DB::table('patients')->select('user_id')
                    );
            })
            ->get(['id', 'contact', 'region_code']);

        $phones = [];

        foreach ($patients as $patient) {
            $d = in_array(
                (string) $patient->region_code,
                ['', '55'],
                true
            ) ? PatientContact::digits($patient->contact) : null;

            if (!$d) {
                continue;
            }

            $key = '55' . $d;

            if (isset($phones[$key])) {
                throw new RuntimeException(
                    'Telefone duplicado nos pacientes IDs '
                    . $phones[$key] . ' e ' . $patient->id
                );
            }

            $phones[$key] = $patient->id;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('email', 191)->nullable()->change();

            $table->string('patient_login_phone', 13)
                ->nullable()
                ->unique();
        });

        foreach ($phones as $phone => $id) {
            DB::table('users')->where('id', $id)->update([
                'patient_login_phone' => (string) $phone,
                'contact' => substr((string) $phone, 2),
                'region_code' => '55'
            ]);
        }
    }

    public function down(): void
    {
        if (DB::table('users')->whereNull('email')->exists()) {
            throw new RuntimeException(
                'Existem usuários sem e-mail; rollback não é seguro.'
            );
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['patient_login_phone']);
            $table->dropColumn('patient_login_phone');
            $table->string('email', 191)->nullable(false)->change();
        });
    }
};
