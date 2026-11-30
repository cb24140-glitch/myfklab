<?php

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Verifies the migrated MySQL schema against the APPROVED ERD + Data Dictionary
 * (as recorded in docs/DATABASE_SCHEMA.md). Any drift — an extra, missing or changed
 * column, key, default or constraint — fails this test.
 *
 * Runs only against the dedicated testing database (see phpunit.xml and Tests\TestCase).
 */
class ApprovedSchemaTest extends TestCase
{
    use RefreshDatabase;

    /** Laravel's migration log is the only approved infrastructure table. */
    private const INFRASTRUCTURE_TABLES = ['migrations'];

    /**
     * table => [columns => [[name, column_type, nullable, default]], pk, unique[], fk[col => 'Table.col']]
     * default: null = no default; strings are compared without quotes.
     */
    public static function approvedSchema(): array
    {
        $enumUser = "enum('Student','Lab Technical Staff','System Administrator')";
        $enumPAR = "enum('Pending','Approved','Rejected')";

        return [
            'User' => [
                'columns' => [
                    ['user_id', 'int(11)', false, null],
                    ['university_id', 'varchar(20)', false, null],
                    ['full_name', 'varchar(150)', false, null],
                    ['email', 'varchar(150)', false, null],
                    ['password', 'varchar(255)', false, null],
                    ['role', $enumUser, false, null],
                    ['phone_number', 'varchar(20)', true, null],
                    ['academic_program', 'varchar(100)', true, null],
                    ['study_level', 'varchar(30)', true, null],
                    ['emergency_contact_name', 'varchar(150)', true, null],
                    ['emergency_contact_phone', 'varchar(20)', true, null],
                    ['account_status', $enumPAR, false, null],
                    ['profile_image', 'varchar(255)', true, null],
                    ['verified_by', 'int(11)', true, null],
                    ['verified_at', 'datetime', true, null],
                    ['created_at', 'datetime', false, null],
                    ['updated_at', 'datetime', true, null],
                    ['deleted_at', 'datetime', true, null],
                ],
                'pk' => 'user_id',
                'unique' => ['university_id', 'email'],
                'fk' => ['verified_by' => 'User.user_id'],
            ],
            'BorrowingVerifications' => [
                'columns' => [
                    ['verification_id', 'int(11)', false, null],
                    ['user_id', 'int(11)', false, null],
                    ['student_id_document', 'varchar(255)', false, null],
                    ['course_enrollment_document', 'varchar(255)', false, null],
                    ['verification_status', $enumPAR, false, null],
                    ['reviewed_by', 'int(11)', true, null],
                    ['review_remarks', 'text', true, null],
                    ['submitted_at', 'datetime', false, null],
                    ['reviewed_at', 'datetime', true, null],
                ],
                'pk' => 'verification_id',
                'unique' => [],
                'fk' => ['user_id' => 'User.user_id', 'reviewed_by' => 'User.user_id'],
            ],
            'Equipment' => [
                'columns' => [
                    ['equipment_id', 'int(11)', false, null],
                    ['equipment_name', 'varchar(100)', false, null],
                    ['equipment_specifications', 'text', false, null],
                    ['equipment_owner', 'varchar(100)', false, null],
                    ['venue_id', 'int(11)', false, null],
                    ['deleted_at', 'datetime', true, null],
                    ['equipment_availability_status', 'varchar(30)', false, null],
                    ['equipment_QrCode', 'varchar(255)', false, null],
                    ['registered_by', 'int(11)', false, null],
                ],
                'pk' => 'equipment_id',
                'unique' => ['equipment_QrCode'],
                'fk' => ['venue_id' => 'LabVenue.venue_id', 'registered_by' => 'User.user_id'],
            ],
            'LabVenue' => [
                'columns' => [
                    ['venue_id', 'int(11)', false, null],
                    ['venue_name', 'varchar(100)', false, null],
                    ['venue_type', 'varchar(50)', false, null],
                    ['venue_location', 'varchar(100)', false, null],
                    ['venue_capacity', 'int(11)', false, null],
                    ['venue_status', "enum('Open','Temporarily Closed','Maintenance')", false, 'Open'],
                    ['venue_description', 'varchar(255)', true, null],
                ],
                'pk' => 'venue_id',
                'unique' => ['venue_name'],
                'fk' => [],
            ],
            'LabSpace' => [
                'columns' => [
                    ['space_id', 'int(11)', false, null],
                    ['space_number', 'varchar(20)', false, null],
                    ['space_type', 'varchar(50)', false, null],
                    ['space_status', "enum('Available','Occupied','Closed')", false, 'Available'],
                    ['venue_id', 'int(11)', false, null],
                ],
                'pk' => 'space_id',
                'unique' => [],
                'fk' => ['venue_id' => 'LabVenue.venue_id'],
            ],
            'SlotBooking' => [
                'columns' => [
                    ['booking_id', 'int(11)', false, null],
                    ['booking_date', 'date', false, null],
                    ['start_time', 'time', false, null],
                    ['end_time', 'time', false, null],
                    ['booking_status', "enum('Pending','Confirmed','Checked-In','Completed','Cancelled')", false, 'Pending'],
                    ['qr_code', 'varchar(255)', false, null],
                    ['checkedin_at', 'datetime', true, null],
                    ['checkedout_at', 'datetime', true, null],
                    ['purpose', 'varchar(255)', true, null],
                    ['user_id', 'int(11)', false, null],
                    ['space_id', 'int(11)', false, null],
                ],
                'pk' => 'booking_id',
                'unique' => [],
                'fk' => ['user_id' => 'User.user_id', 'space_id' => 'LabSpace.space_id'],
            ],
            'BorrowingRequest' => [
                'columns' => [
                    ['request_id', 'int(11)', false, null],
                    ['request_date', 'date', false, null],
                    ['pickup_at', 'datetime', true, null],
                    ['expected_return_at', 'date', false, null],
                    ['request_status', "enum('Pending','Approved','Rejected','Borrowed','Returned','Overdue')", false, 'Pending'],
                    ['qr_code', 'varchar(255)', false, null],
                    ['user_id', 'int(11)', false, null],
                    ['issued_by', 'int(11)', true, null],
                    ['equipment_id', 'int(11)', false, null],
                ],
                'pk' => 'request_id',
                'unique' => [],
                'fk' => ['user_id' => 'User.user_id', 'issued_by' => 'User.user_id', 'equipment_id' => 'Equipment.equipment_id'],
            ],
            'EquipmentReturn' => [
                'columns' => [
                    ['return_id', 'int(11)', false, null],
                    ['returned_at', 'datetime', false, null],
                    ['equipment_condition', "enum('Good','Minor Damage','Severe Damage','Missing')", false, null],
                    ['return_note', 'varchar(255)', true, null],
                    ['violation_flagged', 'tinyint(1)', true, '0'],
                    ['request_id', 'int(11)', false, null],
                    ['returned_to', 'int(11)', false, null],
                ],
                'pk' => 'return_id',
                'unique' => ['request_id'],
                'fk' => ['request_id' => 'BorrowingRequest.request_id', 'returned_to' => 'User.user_id'],
            ],
            'PenaltyRules' => [
                'columns' => [
                    ['rule_id', 'int(11)', false, null],
                    ['violation_type', 'varchar(50)', false, null],
                    ['description', 'text', true, null],
                    ['default_penalty_points', 'int(11)', false, '0'],
                    ['default_fine_amount', 'decimal(10,2)', false, '0.00'],
                    ['suspension_days', 'int(11)', false, '0'],
                ],
                'pk' => 'rule_id',
                'unique' => ['violation_type'],
                'fk' => [],
            ],
            'Penalties' => [
                'columns' => [
                    ['penalty_id', 'int(11)', false, null],
                    ['user_id', 'int(11)', false, null],
                    ['rule_id', 'int(11)', false, null],
                    ['booking_id', 'int(11)', true, null],
                    ['request_id', 'int(11)', true, null],
                    ['points_assigned', 'int(11)', false, '0'],
                    ['fine_amount', 'decimal(10,2)', false, '0.00'],
                    ['restriction_until', 'datetime', true, null],
                    ['penalty_status', "enum('active','cleared','waived')", false, 'active'],
                    ['issued_by', 'int(11)', true, null],
                    ['issued_at', 'timestamp', false, 'current_timestamp()'],
                    ['resolved_by', 'int(11)', true, null],
                    ['resolved_at', 'datetime', true, null],
                    ['qr_code', 'varchar(255)', true, null],
                    ['payment_due_date', 'date', true, null],
                ],
                'pk' => 'penalty_id',
                'unique' => [],
                'fk' => [
                    'user_id' => 'User.user_id', 'rule_id' => 'PenaltyRules.rule_id',
                    'booking_id' => 'SlotBooking.booking_id', 'request_id' => 'BorrowingRequest.request_id',
                    'issued_by' => 'User.user_id', 'resolved_by' => 'User.user_id',
                ],
            ],
        ];
    }

    private function db(): string
    {
        return DB::connection()->getDatabaseName();
    }

    private static function normaliseDefault($value): ?string
    {
        if ($value === null || strtoupper((string) $value) === 'NULL') {
            return null;
        }
        $value = (string) $value;
        if (strtolower($value) === 'current_timestamp' || strtolower($value) === 'current_timestamp()') {
            return 'current_timestamp()';
        }

        return trim($value, "'");
    }

    public function test_exactly_the_ten_approved_tables_exist(): void
    {
        $actual = collect(DB::select('SELECT TABLE_NAME AS t FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?', [$this->db()]))
            ->pluck('t')->map(fn ($t) => strtolower($t))->sort()->values()->all();

        $expected = collect(array_keys(self::approvedSchema()))->merge(self::INFRASTRUCTURE_TABLES)
            ->map(fn ($t) => strtolower($t))->sort()->values()->all();

        $this->assertSame($expected, $actual, 'Table set differs from the approved schema.');
    }

    public function test_every_table_uses_innodb(): void
    {
        $engines = collect(DB::select('SELECT TABLE_NAME AS t, ENGINE AS e FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?', [$this->db()]))
            ->reject(fn ($r) => strtolower($r->t) === 'migrations');

        foreach ($engines as $row) {
            $this->assertSame('InnoDB', $row->e, "Table {$row->t} must be InnoDB (foreign keys).");
        }
    }

    public function test_columns_match_approved_names_order_types_nullability_and_defaults(): void
    {
        foreach (self::approvedSchema() as $table => $spec) {
            $rows = DB::select(
                'SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION',
                [$this->db(), $table]
            );

            $actual = array_map(fn ($r) => [
                $r->COLUMN_NAME, $r->COLUMN_TYPE, $r->IS_NULLABLE === 'YES', self::normaliseDefault($r->COLUMN_DEFAULT),
            ], $rows);

            $this->assertSame($spec['columns'], $actual, "Columns of {$table} differ from the approved schema.");

            $auto = collect($rows)->filter(fn ($r) => str_contains($r->EXTRA, 'auto_increment'))->pluck('COLUMN_NAME')->all();
            $this->assertSame([$spec['pk']], $auto, "{$table}: only the primary key may be AUTO_INCREMENT.");
            $this->assertStringNotContainsString('on update', strtolower(implode(' ', array_column($rows, 'EXTRA'))),
                "{$table}: no column may auto-update.");
        }
    }

    public function test_primary_and_unique_keys_match(): void
    {
        foreach (self::approvedSchema() as $table => $spec) {
            $keys = collect(DB::select(
                'SELECT tc.CONSTRAINT_TYPE AS type, kcu.COLUMN_NAME AS col
                   FROM information_schema.TABLE_CONSTRAINTS tc
                   JOIN information_schema.KEY_COLUMN_USAGE kcu
                     ON kcu.CONSTRAINT_SCHEMA = tc.CONSTRAINT_SCHEMA AND kcu.TABLE_NAME = tc.TABLE_NAME
                    AND kcu.CONSTRAINT_NAME = tc.CONSTRAINT_NAME
                  WHERE tc.TABLE_SCHEMA = ? AND tc.TABLE_NAME = ? AND tc.CONSTRAINT_TYPE IN ("PRIMARY KEY", "UNIQUE")',
                [$this->db(), $table]
            ));

            $this->assertSame([$spec['pk']], $keys->where('type', 'PRIMARY KEY')->pluck('col')->values()->all(), "{$table}: primary key");

            $unique = $keys->where('type', 'UNIQUE')->pluck('col')->sort()->values()->all();
            $this->assertSame(collect($spec['unique'])->sort()->values()->all(), $unique, "{$table}: unique constraints");
        }
    }

    public function test_foreign_keys_match(): void
    {
        foreach (self::approvedSchema() as $table => $spec) {
            $actual = collect(DB::select(
                'SELECT COLUMN_NAME AS col, REFERENCED_TABLE_NAME AS rt, REFERENCED_COLUMN_NAME AS rc
                   FROM information_schema.KEY_COLUMN_USAGE
                  WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
                [$this->db(), $table]
            ))->mapWithKeys(fn ($r) => [$r->col => strtolower($r->rt.'.'.$r->rc)])->sortKeys()->all();

            $expected = collect($spec['fk'])->map(fn ($v) => strtolower($v))->sortKeys()->all();

            $this->assertSame($expected, $actual, "{$table}: foreign keys differ from the approved schema.");
        }
    }
}
