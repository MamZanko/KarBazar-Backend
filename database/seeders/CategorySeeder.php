<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Web Development',   'icon' => 'CodeBracketIcon',        'description' => 'Websites, web apps, and frontend/backend development'],
            ['name' => 'Mobile Apps',        'icon' => 'DevicePhoneMobileIcon',  'description' => 'iOS, Android, and cross-platform mobile applications'],
            ['name' => 'Graphic Design',     'icon' => 'PaintBrushIcon',         'description' => 'Logos, branding, illustrations, and visual design'],
            ['name' => 'Digital Marketing',  'icon' => 'MegaphoneIcon',          'description' => 'Social media, PPC, email marketing, and ads'],
            ['name' => 'Writing',            'icon' => 'PencilSquareIcon',       'description' => 'Content writing, copywriting, and technical writing'],
            ['name' => 'Video Editing',      'icon' => 'FilmIcon',              'description' => 'Video production, editing, and motion graphics'],
            ['name' => 'Photography',        'icon' => 'CameraIcon',            'description' => 'Product, portrait, and event photography'],
            ['name' => 'SEO',               'icon' => 'MagnifyingGlassIcon',    'description' => 'Search engine optimization and website audits'],
            ['name' => 'Data Analysis',      'icon' => 'ChartBarIcon',          'description' => 'Data visualization, analytics, and business intelligence'],
            ['name' => 'Translation',        'icon' => 'LanguageIcon',          'description' => 'Document and website translation services'],
            ['name' => 'Consulting',         'icon' => 'ChatBubbleLeftRightIcon','description' => 'Business, tech, and strategy consulting'],
            ['name' => 'IT Support',         'icon' => 'WrenchScrewdriverIcon', 'description' => 'Technical support, server management, and DevOps'],
        ];

        foreach ($categories as $i => $cat) {
            Category::updateOrCreate(
                ['slug' => Str::slug($cat['name'])],
                array_merge($cat, [
                    'slug' => Str::slug($cat['name']),
                    'display_order' => $i + 1,
                    'is_active' => true,
                ])
            );
        }
    }
}
