<?php

namespace Database\Seeders;

use App\Models\Experience;
use App\Models\User;
use Illuminate\Database\Seeder;

class ExperienceSeeder extends Seeder
{
    public function run(): void
    {
        $businesses = User::where('role', 'business')->get();

        $experienceData = [
            // Sarah Mitchell
            [
                ['position' => 'Senior Frontend Developer',  'company' => 'TechCorp Inc.',      'start_date' => '2022-03-01', 'end_date' => null,           'current' => true,  'description' => 'Leading frontend architecture for enterprise SaaS products. Managing a team of 5 developers.'],
                ['position' => 'Full Stack Developer',       'company' => 'StartupXYZ',         'start_date' => '2019-06-15', 'end_date' => '2022-02-28',   'current' => false, 'description' => 'Built and maintained multiple client projects using React and Node.js.'],
                ['position' => 'Junior Web Developer',       'company' => 'Digital Agency Co.', 'start_date' => '2017-01-10', 'end_date' => '2019-05-30',   'current' => false, 'description' => 'Started career building WordPress sites and gradually moved to modern JS frameworks.'],
            ],
            // David Chen
            [
                ['position' => 'Creative Director',          'company' => 'PixelForge Studio',   'start_date' => '2021-01-01', 'end_date' => null,           'current' => true,  'description' => 'Leading all creative projects and brand strategy for major clients.'],
                ['position' => 'Senior Designer',            'company' => 'BrandWorks Agency',   'start_date' => '2018-04-01', 'end_date' => '2020-12-31',   'current' => false, 'description' => 'Designed brand identities for 50+ startups and established businesses.'],
            ],
            // Emily Rodriguez
            [
                ['position' => 'Lead Video Editor',          'company' => 'MotionLab Studios',   'start_date' => '2020-06-01', 'end_date' => null,           'current' => true,  'description' => 'Managing video production pipeline for corporate and creative clients.'],
                ['position' => 'Motion Graphics Artist',     'company' => 'Freelance',           'start_date' => '2017-09-01', 'end_date' => '2020-05-31',   'current' => false, 'description' => 'Created animated content for social media, ads, and explainer videos.'],
            ],
            // James Park
            [
                ['position' => 'Data Science Consultant',    'company' => 'DataViz Pro',         'start_date' => '2021-08-01', 'end_date' => null,           'current' => true,  'description' => 'Providing data analytics and ML consulting to Fortune 500 companies.'],
                ['position' => 'Data Analyst',               'company' => 'Analytics Corp',      'start_date' => '2019-01-15', 'end_date' => '2021-07-31',   'current' => false, 'description' => 'Built automated reporting dashboards and predictive models.'],
            ],
            // Olivia Thompson
            [
                ['position' => 'SEO & Content Strategist',   'company' => 'ContentCraft Agency', 'start_date' => '2020-03-01', 'end_date' => null,           'current' => true,  'description' => 'Developing and executing content strategies that drive organic growth.'],
                ['position' => 'Content Writer',             'company' => 'MediaBuzz',           'start_date' => '2018-06-01', 'end_date' => '2020-02-28',   'current' => false, 'description' => 'Wrote SEO-optimized articles and blog posts for various industries.'],
            ],
        ];

        foreach ($businesses as $i => $business) {
            if (!isset($experienceData[$i])) continue;

            foreach ($experienceData[$i] as $exp) {
                Experience::updateOrCreate(
                    [
                        'user_id' => $business->id,
                        'position' => $exp['position'],
                        'company' => $exp['company'],
                    ],
                    $exp
                );
            }
        }
    }
}
