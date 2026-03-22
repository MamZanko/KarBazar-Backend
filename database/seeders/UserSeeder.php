<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\UserSkill;
use App\Models\UserLanguage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Create Spatie roles
        Role::findOrCreate('admin', 'web');
        Role::findOrCreate('business', 'web');
        Role::findOrCreate('client', 'web');

        // ── Admin ──────────────────────────────────────────
        $admin = User::updateOrCreate(
            ['email' => 'admin@karbazar.com'],
            [
                'name' => 'KarBazar Admin',
                'username' => 'admin',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'avatar_url' => 'https://ui-avatars.com/api/?name=Admin&background=2563EB&color=fff&size=400',
                'theme_preference' => 'light',
            ]
        );
        $admin->assignRole('admin');

        // ── Business Accounts (5) ──────────────────────────
        $businesses = [
            [
                'name' => 'Sarah Mitchell',
                'username' => 'sarahmitchell',
                'email' => 'sarah@techflow.io',
                'type_of_business' => 'Web Development Agency',
                'bio' => 'Full-stack developer with 8 years of experience building scalable web applications. Specializing in React, Node.js, and cloud architecture. I\'ve helped over 200 businesses establish their online presence with high-performance, responsive websites that convert visitors into customers.',
                'location' => 'San Francisco, CA',
                'phone' => '+1 415-555-0101',
                'website' => 'https://techflow.io',
                'response_time' => 'Within 1 hour',
                'avg_pricing' => '$150 - $500',
                'top_rated' => true,
                'skills' => ['React', 'Node.js', 'TypeScript', 'AWS', 'PostgreSQL', 'Docker', 'GraphQL'],
                'languages' => ['English', 'Spanish'],
            ],
            [
                'name' => 'David Chen',
                'username' => 'davidchen',
                'email' => 'david@pixelforge.co',
                'type_of_business' => 'Design Studio',
                'bio' => 'Award-winning graphic designer and brand strategist. I create visual identities that tell stories and make lasting impressions. From startups to Fortune 500 companies, I bring brands to life through thoughtful design, illustration, and creative direction.',
                'location' => 'New York, NY',
                'phone' => '+1 212-555-0202',
                'website' => 'https://pixelforge.co',
                'response_time' => 'Within 2 hours',
                'avg_pricing' => '$100 - $400',
                'top_rated' => true,
                'skills' => ['Adobe Photoshop', 'Illustrator', 'Figma', 'Branding', 'UI/UX', 'Typography'],
                'languages' => ['English', 'Mandarin'],
            ],
            [
                'name' => 'Emily Rodriguez',
                'username' => 'emilyrod',
                'email' => 'emily@motionlab.studio',
                'type_of_business' => 'Video Production',
                'bio' => 'Professional video editor and motion graphics artist with a passion for storytelling. I transform raw footage into cinematic experiences using After Effects, Premiere Pro, and DaVinci Resolve. Over 500 projects completed for brands worldwide.',
                'location' => 'Los Angeles, CA',
                'phone' => '+1 310-555-0303',
                'website' => 'https://motionlab.studio',
                'response_time' => 'Within 3 hours',
                'avg_pricing' => '$200 - $800',
                'top_rated' => false,
                'skills' => ['After Effects', 'Premiere Pro', 'DaVinci Resolve', 'Cinema 4D', 'Motion Graphics'],
                'languages' => ['English', 'Portuguese'],
            ],
            [
                'name' => 'James Park',
                'username' => 'jamespark',
                'email' => 'james@dataviz.pro',
                'type_of_business' => 'Data Analytics',
                'bio' => 'Data scientist and analytics consultant helping businesses make data-driven decisions. Expert in Python, R, and modern BI tools. I turn complex datasets into clear, actionable insights through beautiful visualizations and comprehensive reports.',
                'location' => 'Chicago, IL',
                'phone' => '+1 312-555-0404',
                'website' => 'https://dataviz.pro',
                'response_time' => 'Within 4 hours',
                'avg_pricing' => '$120 - $350',
                'top_rated' => false,
                'skills' => ['Python', 'R', 'Tableau', 'Power BI', 'SQL', 'Machine Learning', 'Statistics'],
                'languages' => ['English', 'Korean'],
            ],
            [
                'name' => 'Olivia Thompson',
                'username' => 'oliviat',
                'email' => 'olivia@contentcraft.io',
                'type_of_business' => 'Content & SEO Agency',
                'bio' => 'SEO specialist and content strategist with a track record of ranking websites on page one of Google. I combine technical SEO audits with high-quality content creation to drive organic traffic growth. Published in major marketing publications.',
                'location' => 'Austin, TX',
                'phone' => '+1 512-555-0505',
                'website' => 'https://contentcraft.io',
                'response_time' => 'Within 2 hours',
                'avg_pricing' => '$80 - $300',
                'top_rated' => true,
                'skills' => ['SEO', 'Content Writing', 'Google Analytics', 'Ahrefs', 'WordPress', 'Copywriting'],
                'languages' => ['English', 'French'],
            ],
        ];

        foreach ($businesses as $i => $biz) {
            $skills = $biz['skills'];
            $langs = $biz['languages'];
            unset($biz['skills'], $biz['languages']);

            $user = User::updateOrCreate(
                ['email' => $biz['email']],
                array_merge($biz, [
                    'password' => Hash::make('password'),
                    'role' => 'business',
                    'availability' => true,
                    'avatar_url' => 'https://ui-avatars.com/api/?name=' . urlencode($biz['name']) . '&background=' . ['F97316','2563EB','10B981','8B5CF6','EC4899'][$i] . '&color=fff&size=400',
                    'cover_url' => 'https://images.unsplash.com/photo-' . ['1497366216548-37526070297c','1519389950473-47ba0277781c','1504384308090-c894fdcc538d','1460925895917-afdab827c52f','1432821596592-e2c18b78144f'][$i] . '?w=1200&h=400&fit=crop',
                ])
            );
            $user->assignRole('business');

            foreach ($skills as $skill) {
                UserSkill::firstOrCreate(['user_id' => $user->id, 'skill_name' => $skill]);
            }
            foreach ($langs as $lang) {
                UserLanguage::firstOrCreate(['user_id' => $user->id, 'language_name' => $lang]);
            }
        }

        // ── Client Accounts (10) ───────────────────────────
        $clients = [
            ['name' => 'Alex Johnson',     'username' => 'alexj',       'email' => 'alex@example.com'],
            ['name' => 'Maria Garcia',     'username' => 'mariag',      'email' => 'maria@example.com'],
            ['name' => 'Ryan Williams',    'username' => 'ryanw',       'email' => 'ryan@example.com'],
            ['name' => 'Lisa Anderson',    'username' => 'lisaa',       'email' => 'lisa@example.com'],
            ['name' => 'Tom Martinez',     'username' => 'tomm',        'email' => 'tom@example.com'],
            ['name' => 'Jessica Brown',    'username' => 'jessicab',    'email' => 'jessica@example.com'],
            ['name' => 'Kevin Davis',      'username' => 'kevind',      'email' => 'kevin@example.com'],
            ['name' => 'Emma Wilson',      'username' => 'emmaw',       'email' => 'emma@example.com'],
            ['name' => 'Chris Taylor',     'username' => 'christ',      'email' => 'chris@example.com'],
            ['name' => 'Sophia Lee',       'username' => 'sophial',     'email' => 'sophia@example.com'],
        ];

        foreach ($clients as $i => $client) {
            $user = User::updateOrCreate(
                ['email' => $client['email']],
                array_merge($client, [
                    'password' => Hash::make('password'),
                    'role' => 'client',
                    'avatar_url' => 'https://ui-avatars.com/api/?name=' . urlencode($client['name']) . '&background=6B7280&color=fff&size=400',
                ])
            );
            $user->assignRole('client');
        }
    }
}
