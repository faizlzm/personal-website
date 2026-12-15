<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\{Profile, ProfileStat, SiteSetting, Section, ProjectCategory, TechnologyCategory, Project, Technology, Experience, Education, Achievement, Affiliation};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PortfolioBaselineSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            // IDs are explicit; do not overwrite owner edits on repeated runs.
            if (!SiteSetting::find(1)) SiteSetting::forceCreate(['id'=>1,'site_name'=>'Faiz Portfolio']);
            if (!Profile::find(1)) Profile::forceCreate(['id' => 1,
                'full_name' => 'Ahmad Faiz Ali Azmi', 'professional_title' => 'Software & Data',
                'hero_eyebrow' => 'Ahmad Faiz Ali Azmi / Software & Data',
                'hero_headline' => 'Built with logic.', 'hero_editorial' => 'Designed with purpose.',
                'hero_description' => 'I build web and mobile experiences and explore how data can turn everyday challenges into meaningful digital solutions.',
                'primary_cta' => 'Explore my work', 'secondary_cta' => 'View CV',
                'about_heading' => 'Curiosity meets real-world problems.',
                'biography' => "An Informatics Engineering graduate from Brawijaya University with experience in software development, teaching assistance, and creative collaboration. I'm exploring data analytics and practical software solutions.",
                'contact_heading' => "Let's build something meaningful.",
                'contact_description' => "Have an idea, a project, or an opportunity to collaborate?",
            ]);
            foreach ([['Academic GPA','3.72 / 4.00'],['Development','Web & Mobile'],['Learning focus','Data Analytics']] as $i=>[$label,$value]) {
                ProfileStat::firstOrCreate(['profile_id'=>1,'label'=>$label], ['value'=>$value,'sort_order'=>$i]);
            }
            foreach (['home','about','affiliations','experience','projects','skills','education','achievements','certifications','contact'] as $i => $key) {
                Section::firstOrCreate(['key' => $key], ['sort_order' => $i, 'nav_visible' => $key !== 'affiliations']);
            }
            foreach (['Web Development', 'Mobile Development', 'Data Analytics'] as $name) {
                ProjectCategory::withTrashed()->firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
            }
            foreach ([
                ['SETARA','mobile-development','Mobile application project.'],
                ['MGM Laboratories Inventory','web-development','Laboratory inventory website.'],
                ['MalangBliss','web-development','Tourism and hotel information website.'],
                ['CampSpace / Calmspace','mobile-development','Project name to be confirmed.'],
            ] as $i => [$title,$category,$description]) {
                Project::withTrashed()->firstOrCreate(['slug'=>Str::slug($title)], [
                    'title'=>$title,'category_id'=>ProjectCategory::withTrashed()->where('slug',$category)->firstOrFail()->id,
                    'short_description'=>$description,'sort_order'=>$i,
                ]);
            }
            foreach (['Web'=>['PHP','Laravel','JavaScript','HTML & CSS'],'Mobile'=>['Kotlin','Android Studio'],'Data'=>['Python','Pandas','SQL','Streamlit'],'Tools'=>['Git','Figma']] as $category=>$names) {
                $parent=TechnologyCategory::withTrashed()->firstOrCreate(['slug'=>Str::slug($category)], ['name'=>$category]);
                foreach ($names as $i=>$name) Technology::withTrashed()->firstOrCreate(['name'=>$name], ['category_id'=>$parent->id,'sort_order'=>$i]);
            }
            foreach (['Diskominfo Kabupaten Malang','FILKOM Universitas Brawijaya','HMDTIF FILKOM UB'] as $i=>$name) {
                Affiliation::withTrashed()->firstOrCreate(['name'=>$name], ['sort_order'=>$i]);
            }
            foreach ([
                ['Fullstack Developer Intern','Diskominfo Kabupaten Malang','June – September 2025','2025-06-01','2025-09-01','Fullstack development internship.'],
                ['Laboratory Teaching Assistant','FILKOM Universitas Brawijaya','February – July 2024','2024-02-01','2024-07-01','Web programming laboratory teaching assistance.'],
                ['Information & Communication Staff','HMDTIF FILKOM UB','February – December 2024','2024-02-01','2024-12-01','Organizational information and communication experience.'],
            ] as $i=>[$position,$organization,$period,$start,$end,$description]) {
                Experience::withTrashed()->firstOrCreate(['position'=>$position,'organization'=>$organization,'start_on'=>$start], [
                    'period_label'=>$period,'end_on'=>$end,'start_precision'=>'month','end_precision'=>'month','description'=>$description,'sort_order'=>$i,
                ]);
            }
            Education::withTrashed()->firstOrCreate(['institution'=>'Universitas Brawijaya','degree'=>'Bachelor of Informatics Engineering'], [
                'start_on'=>'2022-01-01','end_on'=>'2026-01-01','start_precision'=>'year','end_precision'=>'year','period_label'=>'2022–2026','gpa'=>3.72,'gpa_scale'=>4,
            ]);
            foreach ([['Capstone Project Showcase','Academic achievement'],['4C National Competition','Photography category']] as $i=>[$title,$description]) {
                Achievement::withTrashed()->firstOrCreate(['title'=>$title], ['award'=>'First place','description'=>$description,'sort_order'=>$i]);
            }
            // No certifications, CV, fake evidence or credentials are seeded.
            // Run this seeder only for the initial setup; changing identifying fields can create new draft rows on rerun.
        });
    }
}
