<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/*
| The `universities` table is the platform's tenant table. The name is kept for
| backward compatibility (every tenant-owned table already references
| `university_id`); in the product and UI a row is an "institution", which may
| be a university, polytechnic, college of education, secondary or primary school.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('universities', function (Blueprint $table) {
            $table->string('type', 40)->default('university')->after('code');
            $table->string('slug')->nullable()->after('type');
            $table->string('tagline')->nullable()->after('description');
            $table->string('brand_color', 7)->nullable()->after('logo');
            $table->string('parent_access_policy', 30)->default('student_consent')->after('status');
            $table->boolean('public_profile_enabled')->default(false)->after('parent_access_policy');
        });

        DB::table('universities')->orderBy('id')->get(['id', 'name', 'code'])->each(function ($row) {
            $base = Str::slug($row->code ?: $row->name) ?: 'institution';
            $slug = $base;
            $i = 2;
            while (DB::table('universities')->where('slug', $slug)->where('id', '!=', $row->id)->exists()) {
                $slug = $base . '-' . $i++;
            }
            DB::table('universities')->where('id', $row->id)->update(['slug' => $slug]);
        });

        Schema::table('universities', function (Blueprint $table) {
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('universities', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['type', 'slug', 'tagline', 'brand_color', 'parent_access_policy', 'public_profile_enabled']);
        });
    }
};
