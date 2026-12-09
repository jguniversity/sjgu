<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        // \App\Models\User::factory(10)->create();
        $this->call([
            AdminUserSeeder::class,
            RoleSeeder::class,
            UserRoleSeeder::class,
            DocStatusSeeder::class,
            WhUserGroupSeeder::class,
            WhUserUnitSeeder::class,
            WhManualTypeSeeder::class,
            AcademicCalendarSeeder::class
        ]);
    }
}
