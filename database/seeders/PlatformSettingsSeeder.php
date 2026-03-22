<?php

namespace Database\Seeders;

use App\Models\PlatformSetting;
use Illuminate\Database\Seeder;

class PlatformSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'max_gigs_per_month' => '4',
            'max_projects' => '4',
            'max_gig_images' => '5',
            'max_project_images' => '10',
            'max_project_video_size_mb' => '100',
            'maintenance_mode' => 'false',
            'registration_enabled' => 'true',
            'reviews_enabled' => 'true',
            'deals_enabled' => 'true',
            'sponsorships_enabled' => 'true',
            'max_review_length' => '500',
            'max_portfolio_items' => '4',
            'max_image_size_mb' => '5',
            'max_avatar_size_mb' => '5',
            'max_cover_size_mb' => '10',
            'allowed_image_formats' => 'jpg,jpeg,png,webp',
            'contact_email' => 'support@karbazar.com',
            'max_gig_title_length' => '80',
            'max_gig_desc_length' => '5000',
            'max_bio_words' => '300',
            'currency' => 'USD',
        ];

        foreach ($settings as $key => $value) {
            PlatformSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
