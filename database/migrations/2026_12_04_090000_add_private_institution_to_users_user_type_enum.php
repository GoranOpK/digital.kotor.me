<?php

use App\Support\UserType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! $this->hasUserTypeColumn()) {
            return;
        }

        DB::statement('ALTER TABLE `users` MODIFY COLUMN `user_type` '.$this->enumSql($this->withPrivateInstitution()).' NULL');
    }

    public function down(): void
    {
        if (! $this->hasUserTypeColumn()) {
            return;
        }

        $blockingCount = (int) DB::table('users')
            ->where('user_type', UserType::PRIVATE_INSTITUTION)
            ->count();

        if ($blockingCount > 0) {
            throw new RuntimeException(
                "Cannot roll back users.user_type enum: {$blockingCount} Privatna ustanova row(s) exist. Rollback must not delete or convert them."
            );
        }

        DB::statement('ALTER TABLE `users` MODIFY COLUMN `user_type` '.$this->enumSql($this->previousValues()).' NULL');
    }

    /**
     * Existing ENUM members in the order already stored. PU is appended.
     *
     * @return list<string>
     */
    private function previousValues(): array
    {
        return [
            UserType::PHYSICAL_PERSON,
            UserType::ENTREPRENEUR,
            UserType::LIMITED_LIABILITY_COMPANY,
            UserType::JOINT_STOCK_COMPANY,
            UserType::GENERAL_PARTNERSHIP,
            UserType::LIMITED_PARTNERSHIP,
            UserType::NGO_ASSOCIATION,
            UserType::SPORTS_ORGANIZATION,
            UserType::LEGACY_FOREIGN_BRANCH,
            UserType::LEGACY_ASSOCIATION_BUNDLE,
            UserType::LEGACY_INSTITUTION_BUNDLE,
            UserType::LEGACY_OTHER_ORGANIZATIONS,
        ];
    }

    /**
     * @return list<string>
     */
    private function withPrivateInstitution(): array
    {
        return [...$this->previousValues(), UserType::PRIVATE_INSTITUTION];
    }

    /**
     * @param  list<string>  $values
     */
    private function enumSql(array $values): string
    {
        $quoted = array_map(
            fn (string $value): string => "'".str_replace("'", "''", $value)."'",
            $values
        );

        return 'ENUM('.implode(',', $quoted).')';
    }

    private function hasUserTypeColumn(): bool
    {
        return Schema::hasTable('users') && Schema::hasColumn('users', 'user_type');
    }
};
