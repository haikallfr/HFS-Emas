<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys=OFF');

            DB::statement('
                CREATE TABLE hm_reports_new (
                    id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                    user_id INTEGER NOT NULL,
                    hm_input NUMERIC NOT NULL,
                    photo_path VARCHAR NOT NULL,
                    photo_hash VARCHAR(32) NOT NULL,
                    device_fingerprint VARCHAR NOT NULL,
                    time_opened DATETIME NOT NULL,
                    time_submitted DATETIME NOT NULL,
                    fraud_score INTEGER NOT NULL DEFAULT 0,
                    fraud_flags TEXT DEFAULT NULL,
                    created_at DATETIME DEFAULT NULL,
                    updated_at DATETIME DEFAULT NULL,
                    shift_type VARCHAR NOT NULL DEFAULT "open_shift",
                    FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
                )
            ');

            DB::statement('
                INSERT INTO hm_reports_new (
                    id, user_id, hm_input, photo_path, photo_hash, device_fingerprint,
                    time_opened, time_submitted, fraud_score, fraud_flags, created_at, updated_at, shift_type
                )
                SELECT
                    id, user_id, CAST(hm_input AS REAL), photo_path, photo_hash, device_fingerprint,
                    time_opened, time_submitted, fraud_score, fraud_flags, created_at, updated_at, shift_type
                FROM hm_reports
            ');

            DB::statement('DROP TABLE hm_reports');
            DB::statement('ALTER TABLE hm_reports_new RENAME TO hm_reports');
            DB::statement('CREATE INDEX hm_reports_photo_hash_index ON hm_reports (photo_hash)');
            DB::statement('CREATE INDEX hm_reports_device_fingerprint_index ON hm_reports (device_fingerprint)');
            DB::statement('CREATE INDEX hm_reports_time_submitted_index ON hm_reports (time_submitted)');
            DB::statement('CREATE INDEX hm_reports_user_id_time_submitted_index ON hm_reports (user_id, time_submitted)');
            DB::statement('PRAGMA foreign_keys=ON');

            return;
        }

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE hm_reports MODIFY hm_input DECIMAL(8,2) NOT NULL');

            return;
        }

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE hm_reports ALTER COLUMN hm_input TYPE NUMERIC(8,2) USING hm_input::numeric');
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys=OFF');

            DB::statement('
                CREATE TABLE hm_reports_old (
                    id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                    user_id INTEGER NOT NULL,
                    hm_input INTEGER NOT NULL,
                    photo_path VARCHAR NOT NULL,
                    photo_hash VARCHAR(32) NOT NULL,
                    device_fingerprint VARCHAR NOT NULL,
                    time_opened DATETIME NOT NULL,
                    time_submitted DATETIME NOT NULL,
                    fraud_score INTEGER NOT NULL DEFAULT 0,
                    fraud_flags TEXT DEFAULT NULL,
                    created_at DATETIME DEFAULT NULL,
                    updated_at DATETIME DEFAULT NULL,
                    shift_type VARCHAR NOT NULL DEFAULT "open_shift",
                    FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
                )
            ');

            DB::statement('
                INSERT INTO hm_reports_old (
                    id, user_id, hm_input, photo_path, photo_hash, device_fingerprint,
                    time_opened, time_submitted, fraud_score, fraud_flags, created_at, updated_at, shift_type
                )
                SELECT
                    id, user_id, CAST(hm_input AS INTEGER), photo_path, photo_hash, device_fingerprint,
                    time_opened, time_submitted, fraud_score, fraud_flags, created_at, updated_at, shift_type
                FROM hm_reports
            ');

            DB::statement('DROP TABLE hm_reports');
            DB::statement('ALTER TABLE hm_reports_old RENAME TO hm_reports');
            DB::statement('CREATE INDEX hm_reports_photo_hash_index ON hm_reports (photo_hash)');
            DB::statement('CREATE INDEX hm_reports_device_fingerprint_index ON hm_reports (device_fingerprint)');
            DB::statement('CREATE INDEX hm_reports_time_submitted_index ON hm_reports (time_submitted)');
            DB::statement('CREATE INDEX hm_reports_user_id_time_submitted_index ON hm_reports (user_id, time_submitted)');
            DB::statement('PRAGMA foreign_keys=ON');

            return;
        }

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE hm_reports MODIFY hm_input INTEGER NOT NULL');

            return;
        }

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE hm_reports ALTER COLUMN hm_input TYPE INTEGER USING ROUND(hm_input)');
        }
    }
};
