<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\ProjectMedia;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        $businesses = User::where('role', 'business')->get();

        $projectData = [
            // Sarah Mitchell
            [
                ['title' => 'E-Commerce Platform Redesign', 'description' => 'Complete redesign and development of a multi-vendor e-commerce platform with real-time inventory management.', 'media_type' => 'images',
                 'media' => [
                    ['file_url' => 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=800', 'file_type' => 'image/jpeg'],
                    ['file_url' => 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?w=800', 'file_type' => 'image/jpeg'],
                 ]],
                ['title' => 'SaaS Dashboard Application', 'description' => 'Built a comprehensive analytics dashboard with real-time data visualization and team collaboration features.', 'media_type' => 'images',
                 'media' => [
                    ['file_url' => 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=800', 'file_type' => 'image/jpeg'],
                 ]],
            ],
            // David Chen
            [
                ['title' => 'TechStart Brand Identity', 'description' => 'Created a complete brand identity for a tech startup including logo, color palette, typography, and brand guidelines.', 'media_type' => 'images',
                 'media' => [
                    ['file_url' => 'https://images.unsplash.com/photo-1626785774573-4b799315345d?w=800', 'file_type' => 'image/jpeg'],
                    ['file_url' => 'https://images.unsplash.com/photo-1558655146-9f40138edfeb?w=800', 'file_type' => 'image/jpeg'],
                 ]],
                ['title' => 'Restaurant Menu & Packaging Design', 'description' => 'Designed an elegant menu system and takeout packaging for an upscale restaurant chain.', 'media_type' => 'images',
                 'media' => [
                    ['file_url' => 'https://images.unsplash.com/photo-1586717791821-3f44a563fa4c?w=800', 'file_type' => 'image/jpeg'],
                 ]],
            ],
            // Emily Rodriguez
            [
                ['title' => 'Product Launch Video Campaign', 'description' => 'Produced a series of promotional videos for a product launch including teasers, main video, and social cuts.', 'media_type' => 'images',
                 'media' => [
                    ['file_url' => 'https://images.unsplash.com/photo-1574717024653-61fd2cf4d44d?w=800', 'file_type' => 'image/jpeg'],
                 ]],
            ],
            // James Park
            [
                ['title' => 'Sales Analytics Dashboard', 'description' => 'Interactive Tableau dashboard providing real-time sales insights across 12 regions with predictive forecasting.', 'media_type' => 'images',
                 'media' => [
                    ['file_url' => 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=800', 'file_type' => 'image/jpeg'],
                    ['file_url' => 'https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?w=800', 'file_type' => 'image/jpeg'],
                 ]],
            ],
            // Olivia Thompson
            [
                ['title' => 'SEO Growth Case Study — HealthTech Startup', 'description' => 'Took a health tech startup from 200 to 15,000 monthly organic visitors in 8 months through strategic content and technical SEO.', 'media_type' => 'images',
                 'media' => [
                    ['file_url' => 'https://images.unsplash.com/photo-1432888498266-38ffec3eaf0a?w=800', 'file_type' => 'image/jpeg'],
                 ]],
                ['title' => 'Content Strategy — E-Learning Platform', 'description' => 'Developed and executed a content marketing strategy that generated 500+ backlinks and tripled organic signups.', 'media_type' => 'images',
                 'media' => [
                    ['file_url' => 'https://images.unsplash.com/photo-1455390582262-044cdead277a?w=800', 'file_type' => 'image/jpeg'],
                 ]],
            ],
        ];

        foreach ($businesses as $i => $business) {
            if (!isset($projectData[$i])) continue;

            foreach ($projectData[$i] as $order => $proj) {
                $project = Project::updateOrCreate(
                    ['user_id' => $business->id, 'title' => $proj['title']],
                    [
                        'description' => $proj['description'],
                        'media_type' => $proj['media_type'],
                        'display_order' => $order,
                    ]
                );

                foreach ($proj['media'] as $mIdx => $media) {
                    ProjectMedia::updateOrCreate(
                        ['project_id' => $project->id, 'file_url' => $media['file_url']],
                        [
                            'file_type' => $media['file_type'],
                            'file_size' => rand(200000, 2000000),
                            'sort_order' => $mIdx,
                        ]
                    );
                }
            }
        }
    }
}
