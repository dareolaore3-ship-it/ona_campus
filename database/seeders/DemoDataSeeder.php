<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

final class DemoDataSeeder extends Seeder
{
    use \Database\Seeders\Concerns\RefusesProduction;

    public function seed(string $password): array
    {
        if ($password === '') throw new RuntimeException('A demo password is required.');
        foreach (['roles','users','universities','departments','courses','students','parents','parent_child_links','enrollments'] as $table) {
            if (! DB::getSchemaBuilder()->hasTable($table)) throw new RuntimeException("Required table is missing: {$table}.");
        }
        return DB::transaction(function () use ($password): array {
            $now = now();
            $university = DB::table('universities')->whereNull('deleted_at')->orderBy('id')->first();
            if (! $university) {
                $id = DB::table('universities')->insertGetId(['name'=>'Demo Institution (synthetic data)','code'=>'DEMO-INST','slug'=>'demo-institution','type'=>'university','description'=>'Synthetic demonstration institution','city'=>null,'state'=>null,'country'=>'Nigeria','status'=>'active','created_at'=>$now,'updated_at'=>$now]);
                $university = DB::table('universities')->where('id',$id)->first();
            }
            $department = DB::table('departments')->where('university_id',$university->id)->orderBy('id')->first();
            if (! $department) {
                $id = DB::table('departments')->insertGetId(['university_id'=>$university->id,'name'=>'Computer Science','code'=>'CS-DEMO','description'=>'Local defense demonstration department','is_active'=>true,'created_at'=>$now,'updated_at'=>$now]);
                $department = DB::table('departments')->where('id',$id)->first();
            }
            $studentRole = $this->role('student', 'Student', ['dashboard.view','courses.view','courses.enroll','attendance.view','results.view','payments.view','community.participate'], $now);
            $parentRole = $this->role('parent', 'Parent', ['dashboard.view','children.view','attendance.view','results.view','payments.view','messages.send','community.participate'], $now);
            $hash = Hash::make($password); $students = []; $parents = [];
            foreach ([1,2] as $n) {
                $students[$n] = $this->user("demo.student{$n}@edusyn.com", "Demo Student {$n}", $studentRole, $university->id, $hash, $now);
                $parents[$n] = $this->user("demo.parent{$n}@edusyn.com", "Demo Parent {$n}", $parentRole, $university->id, $hash, $now);
            }
            foreach ([1,2] as $n) {
                $student = DB::table('students')->where('user_id', $students[$n])->first();
                if (! $student) {
                    $id = DB::table('students')->insertGetId(['user_id'=>$students[$n],'university_id'=>$university->id,'department_id'=>$department->id,'student_id'=>"DEMO-STU-00{$n}",'year'=>'1','semester'=>'1','enrollment_status'=>'active','enrollment_date'=>$now->toDateString(),'created_at'=>$now,'updated_at'=>$now]);
                    $student = DB::table('students')->where('id',$id)->first();
                }
                $students[$n] = $student->id;
                $parent = DB::table('parents')->where('user_id', $parents[$n])->first();
                if (! $parent) {
                    $id = DB::table('parents')->insertGetId(['user_id'=>$parents[$n],'parent_id'=>"DEMO-PAR-00{$n}",'relationship'=>'guardian','created_at'=>$now,'updated_at'=>$now]);
                    $parent = DB::table('parents')->where('id',$id)->first();
                }
                $parents[$n] = $parent->id;
            }
            $course = DB::table('courses')->where('university_id',$university->id)->where('code','DEMO-COURSE-101')->first();
            if (! $course) {
                $id = DB::table('courses')->insertGetId(['university_id'=>$university->id,'department_id'=>$department->id,'code'=>'DEMO-COURSE-101','name'=>'Demo Introduction to Computing','credits'=>3,'year'=>'1','semester'=>'1','type'=>'core','hours_per_week'=>3,'status'=>'active','academic_year'=>now()->year.'-'.(now()->year+1),'created_at'=>$now,'updated_at'=>$now]);
                $course = DB::table('courses')->where('id',$id)->first();
            }
            foreach ([1,2] as $n) {
                DB::table('enrollments')->updateOrInsert(['student_id'=>$students[$n],'course_id'=>$course->id,'semester'=>$course->semester,'academic_year'=>$course->academic_year],['status'=>'enrolled','enrollment_date'=>$now->toDateString(),'updated_at'=>$now,'created_at'=>$now]);
                DB::table('parent_child_links')->updateOrInsert(['parent_id'=>$parents[$n],'student_id'=>$students[$n]],['status'=>'approved','requested_at'=>$now,'approved_at'=>$now, 'verified_at' => $now,'rejected_at'=>null,'updated_at'=>$now,'created_at'=>$now]);
            }
            return ['students'=>2,'parents'=>2,'courses'=>1,'enrollments'=>2,'approved_parent_links'=>2];
        });
    }

    private function role(string $slug, string $name, array $permissions, $now): int
    {
        $role = DB::table('roles')->where('slug',$slug)->first();
        if ($role) { if (! $role->is_active) throw new RuntimeException("Required role is inactive: {$slug}."); return $role->id; }
        return DB::table('roles')->insertGetId(['name'=>$name,'slug'=>$slug,'description'=>'Application role','permissions'=>json_encode($permissions),'is_active'=>true,'created_at'=>$now,'updated_at'=>$now]);
    }

    private function user(string $email, string $name, int $roleId, int $universityId, string $hash, $now): int
    {
        $user = DB::table('users')->where('email',$email)->first();
        if ($user) return $user->id;
        return DB::table('users')->insertGetId(['role_id'=>$roleId,'university_id'=>$universityId,'name'=>$name,'email'=>$email,'password'=>$hash,'is_active'=>true,'created_at'=>$now,'updated_at'=>$now]);
    }
}
