<?php

namespace Database\Seeders;

use App\Models\Gig;
use App\Models\GigPackage;
use App\Models\GigDiscount;
use App\Models\User;
use App\Models\Category;
use Illuminate\Database\Seeder;

class GigSeeder extends Seeder
{
    public function run(): void
    {
        $businesses = User::where('role', 'business')->get();
        $categories = Category::all();
        $monthYear = now()->format('Y-m');

        $gigData = [
            // Sarah Mitchell — Web Development
            [
                'title' => 'Professional React Website Development',
                'description' => "I will build a modern, responsive website using React.js and Next.js. My service includes:\n\n- Custom UI/UX implementation from your designs or wireframes\n- Responsive design that works on all devices\n- SEO optimization and performance tuning\n- Integration with APIs and third-party services\n- Clean, maintainable code with documentation\n\nI've delivered 200+ websites for clients worldwide. Let's bring your vision to life!",
                'category' => 'web-development',
                'images' => ['https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=800', 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?w=800'],
                'packages' => [
                    ['type' => 'basic',    'name' => 'Landing Page',     'price' => 149.00, 'delivery_days' => 5,  'description' => 'Single page responsive website', 'features' => ['1 page', 'Responsive design', 'Contact form', 'Basic SEO']],
                    ['type' => 'standard', 'name' => 'Business Website', 'price' => 349.00, 'delivery_days' => 10, 'description' => 'Multi-page business website',     'features' => ['Up to 5 pages', 'Responsive design', 'Contact form', 'SEO optimization', 'CMS integration']],
                    ['type' => 'premium',  'name' => 'Full Web App',     'price' => 799.00, 'delivery_days' => 21, 'description' => 'Full-stack web application',       'features' => ['Unlimited pages', 'Full-stack development', 'Database integration', 'Authentication', 'Admin panel', 'Deployment']],
                ],
                'discount' => ['package_type' => 'standard', 'percent' => 15, 'expires_days' => 14],
            ],
            [
                'title' => 'WordPress Theme Customization & Setup',
                'description' => "Transform your WordPress site with expert customization. I specialize in theme modifications, plugin configuration, and performance optimization.\n\n- Theme installation and customization\n- Plugin setup and configuration\n- Speed optimization\n- WooCommerce setup\n- Security hardening",
                'category' => 'web-development',
                'images' => ['https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=800'],
                'packages' => [
                    ['type' => 'basic',    'name' => 'Theme Setup',     'price' => 79.00,  'delivery_days' => 3,  'description' => 'Basic WordPress setup',       'features' => ['Theme installation', 'Basic customization', '5 pages setup']],
                    ['type' => 'standard', 'name' => 'Full Custom',     'price' => 199.00, 'delivery_days' => 7,  'description' => 'Full theme customization',    'features' => ['Custom design', '10 pages', 'Plugin setup', 'SEO basics']],
                    ['type' => 'premium',  'name' => 'E-Commerce',      'price' => 449.00, 'delivery_days' => 14, 'description' => 'WooCommerce store setup',     'features' => ['WooCommerce', 'Payment gateway', 'Product upload', '50 products', 'Training']],
                ],
            ],
            [
                'title' => 'API Development & Backend Services',
                'description' => "I build robust, scalable REST APIs and backend services using Node.js, Express, and PostgreSQL.\n\n- RESTful API design and implementation\n- Database architecture\n- Authentication & authorization\n- Third-party integrations\n- Comprehensive documentation",
                'category' => 'web-development',
                'images' => ['https://images.unsplash.com/photo-1555066931-4365d14bab8c?w=800'],
                'packages' => [
                    ['type' => 'basic',    'name' => 'Simple API',    'price' => 199.00, 'delivery_days' => 5,  'description' => 'Basic REST API',          'features' => ['Up to 10 endpoints', 'Basic auth', 'Documentation']],
                    ['type' => 'standard', 'name' => 'Full API',      'price' => 499.00, 'delivery_days' => 14, 'description' => 'Complete API solution',   'features' => ['Up to 30 endpoints', 'JWT auth', 'Rate limiting', 'Swagger docs']],
                    ['type' => 'premium',  'name' => 'Enterprise',     'price' => 999.00, 'delivery_days' => 30, 'description' => 'Enterprise-grade backend','features' => ['Unlimited endpoints', 'Microservices', 'CI/CD', 'Load testing', 'Monitoring']],
                ],
            ],

            // David Chen — Graphic Design
            [
                'title' => 'Modern Logo & Brand Identity Design',
                'description' => "I create distinctive logos and comprehensive brand identities that capture your brand's essence. Each design is original, vector-based, and ready for all applications.",
                'category' => 'graphic-design',
                'images' => ['https://images.unsplash.com/photo-1626785774573-4b799315345d?w=800', 'https://images.unsplash.com/photo-1558655146-9f40138edfeb?w=800'],
                'packages' => [
                    ['type' => 'basic',    'name' => 'Logo Only',       'price' => 99.00,  'delivery_days' => 3,  'description' => 'Professional logo design',     'features' => ['2 concepts', '3 revisions', 'Vector files', 'PNG/SVG']],
                    ['type' => 'standard', 'name' => 'Logo + Brand',    'price' => 249.00, 'delivery_days' => 7,  'description' => 'Logo with brand guidelines',   'features' => ['4 concepts', '5 revisions', 'Brand guide', 'All file formats', 'Social media kit']],
                    ['type' => 'premium',  'name' => 'Full Identity',   'price' => 549.00, 'delivery_days' => 14, 'description' => 'Complete brand identity',      'features' => ['6 concepts', 'Unlimited revisions', 'Full brand book', 'Stationery design', 'Merch mockups']],
                ],
                'discount' => ['package_type' => 'basic', 'percent' => 20, 'expires_days' => 7],
            ],
            [
                'title' => 'Social Media Graphics & Templates',
                'description' => "Eye-catching social media designs that boost engagement. I create custom templates for Instagram, Facebook, Twitter, and LinkedIn that maintain brand consistency.",
                'category' => 'graphic-design',
                'images' => ['https://images.unsplash.com/photo-1611162617213-7d7a39e9b1d7?w=800'],
                'packages' => [
                    ['type' => 'basic',    'name' => 'Starter Pack',    'price' => 49.00,  'delivery_days' => 2, 'description' => '5 social media posts',       'features' => ['5 designs', '1 platform', '2 revisions']],
                    ['type' => 'standard', 'name' => 'Growth Pack',     'price' => 129.00, 'delivery_days' => 5, 'description' => '15 social media posts',      'features' => ['15 designs', '3 platforms', 'Stories + Posts', 'Editable templates']],
                    ['type' => 'premium',  'name' => 'Pro Pack',        'price' => 299.00, 'delivery_days' => 7, 'description' => '30 posts + management',      'features' => ['30 designs', 'All platforms', 'Content calendar', 'Hashtag research']],
                ],
            ],
            [
                'title' => 'Custom Illustration & Character Design',
                'description' => "Hand-crafted digital illustrations for any purpose — from children's books to app mascots. Unique style that brings your ideas to life with personality and charm.",
                'category' => 'graphic-design',
                'images' => ['https://images.unsplash.com/photo-1618005182384-a83a8bd57fbe?w=800'],
                'packages' => [
                    ['type' => 'basic',    'name' => 'Single Illustration', 'price' => 79.00,  'delivery_days' => 4, 'description' => 'One custom illustration', 'features' => ['1 illustration', '2 revisions', 'High-res PNG']],
                    ['type' => 'standard', 'name' => 'Character Design',    'price' => 199.00, 'delivery_days' => 7, 'description' => 'Character with expressions', 'features' => ['1 character', '5 expressions', 'Vector files', 'Style guide']],
                    ['type' => 'premium',  'name' => 'Illustration Set',    'price' => 449.00, 'delivery_days' => 14,'description' => 'Full illustration package',   'features' => ['5 illustrations', 'Consistent style', 'Commercial license', 'Source files']],
                ],
            ],

            // Emily Rodriguez — Video
            [
                'title' => 'Professional Video Editing & Post-Production',
                'description' => "I transform raw footage into polished, professional videos. Specializing in corporate videos, YouTube content, and social media reels with smooth transitions and color grading.",
                'category' => 'video-editing',
                'images' => ['https://images.unsplash.com/photo-1574717024653-61fd2cf4d44d?w=800'],
                'packages' => [
                    ['type' => 'basic',    'name' => 'Quick Edit',     'price' => 99.00,  'delivery_days' => 3, 'description' => 'Basic video editing',        'features' => ['Up to 5 min', 'Cuts & transitions', 'Background music', 'Color correction']],
                    ['type' => 'standard', 'name' => 'Pro Edit',       'price' => 249.00, 'delivery_days' => 7, 'description' => 'Professional editing',       'features' => ['Up to 15 min', 'Advanced transitions', 'Sound design', 'Motion titles', 'Thumbnail']],
                    ['type' => 'premium',  'name' => 'Full Production','price' => 599.00, 'delivery_days' => 14,'description' => 'Complete post-production',   'features' => ['Up to 30 min', 'VFX & compositing', 'Color grading', 'Sound mixing', '4K delivery']],
                ],
                'discount' => ['package_type' => 'premium', 'percent' => 10, 'expires_days' => 30],
            ],
            [
                'title' => 'Motion Graphics & Animated Explainers',
                'description' => "Engaging animated videos that explain complex ideas simply. Perfect for product demos, onboarding, and marketing. Using After Effects and Cinema 4D.",
                'category' => 'video-editing',
                'images' => ['https://images.unsplash.com/photo-1550745165-9bc0b252726f?w=800'],
                'packages' => [
                    ['type' => 'basic',    'name' => 'Animated Intro',  'price' => 149.00, 'delivery_days' => 5, 'description' => 'Logo animation or intro',     'features' => ['10-15 sec', 'Logo reveal', 'Sound effects', 'HD delivery']],
                    ['type' => 'standard', 'name' => 'Explainer Video', 'price' => 399.00, 'delivery_days' => 10,'description' => '60-90 second explainer',       'features' => ['60-90 sec', 'Custom illustrations', 'Voiceover sync', 'Background music']],
                    ['type' => 'premium',  'name' => 'Full Animation',  'price' => 899.00, 'delivery_days' => 21,'description' => 'Premium animated video',       'features' => ['Up to 3 min', '3D elements', 'Character animation', 'Storyboard included']],
                ],
            ],
            [
                'title' => 'YouTube Channel Complete Setup & Branding',
                'description' => "Everything you need to launch or rebrand your YouTube channel. From channel art to video templates, intros, and thumbnails — I set you up for success.",
                'category' => 'video-editing',
                'images' => ['https://images.unsplash.com/photo-1611162616475-46b635cb6868?w=800'],
                'packages' => [
                    ['type' => 'basic',    'name' => 'Channel Art',     'price' => 59.00,  'delivery_days' => 2, 'description' => 'Banner and profile image',   'features' => ['Channel banner', 'Profile image', '2 revisions']],
                    ['type' => 'standard', 'name' => 'Starter Kit',     'price' => 149.00, 'delivery_days' => 5, 'description' => 'Full channel branding',      'features' => ['Banner + profile', 'Intro animation', '5 thumbnails', 'End screen']],
                    ['type' => 'premium',  'name' => 'Pro Kit',         'price' => 349.00, 'delivery_days' => 10,'description' => 'Complete YouTube package',    'features' => ['Full branding', 'Intro + outro', '10 thumbnails', 'Lower thirds', 'Video template']],
                ],
            ],

            // James Park — Data
            [
                'title' => 'Data Analysis & Visualization Dashboard',
                'description' => "I analyze your data and create insightful dashboards using Python, Tableau, or Power BI. Turn your raw data into actionable business intelligence.",
                'category' => 'data-analysis',
                'images' => ['https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=800'],
                'packages' => [
                    ['type' => 'basic',    'name' => 'Data Report',     'price' => 99.00,  'delivery_days' => 3, 'description' => 'Basic data analysis report',    'features' => ['1 dataset', 'Key insights', 'PDF report', '5 visualizations']],
                    ['type' => 'standard', 'name' => 'Dashboard',       'price' => 299.00, 'delivery_days' => 7, 'description' => 'Interactive dashboard',         'features' => ['3 datasets', 'Interactive dashboard', 'Filters', 'Auto-refresh']],
                    ['type' => 'premium',  'name' => 'Full Analytics',  'price' => 699.00, 'delivery_days' => 14,'description' => 'Complete analytics solution',   'features' => ['Unlimited data', 'Predictive models', 'Custom dashboard', 'Training session']],
                ],
                'discount' => ['package_type' => 'standard', 'percent' => 25, 'expires_days' => 10],
            ],
            [
                'title' => 'Excel/Google Sheets Automation & Macros',
                'description' => "Automate your spreadsheet workflows with custom macros, formulas, and scripts. Save hours of manual work with professional Excel and Google Sheets solutions.",
                'category' => 'data-analysis',
                'images' => ['https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?w=800'],
                'packages' => [
                    ['type' => 'basic',    'name' => 'Formula Fix',     'price' => 39.00,  'delivery_days' => 1, 'description' => 'Fix or create formulas',      'features' => ['Up to 5 formulas', 'Bug fixing', 'Documentation']],
                    ['type' => 'standard', 'name' => 'Automation',      'price' => 129.00, 'delivery_days' => 4, 'description' => 'VBA macro or Apps Script',    'features' => ['Custom macro', 'Data automation', 'Error handling', 'User guide']],
                    ['type' => 'premium',  'name' => 'Full System',     'price' => 349.00, 'delivery_days' => 7, 'description' => 'Complete automated system',   'features' => ['Multi-sheet system', 'Dashboard', 'Auto-reports', 'Email triggers']],
                ],
            ],
            [
                'title' => 'Machine Learning Model Development',
                'description' => "I build custom ML models for prediction, classification, and recommendation. Using Python, scikit-learn, and TensorFlow to solve real business problems with AI.",
                'category' => 'data-analysis',
                'images' => ['https://images.unsplash.com/photo-1677442136019-21780ecad995?w=800'],
                'packages' => [
                    ['type' => 'basic',    'name' => 'ML Prototype',   'price' => 199.00, 'delivery_days' => 5,  'description' => 'Basic ML model',            'features' => ['1 model', 'Data preprocessing', 'Accuracy report', 'Python notebook']],
                    ['type' => 'standard', 'name' => 'Production ML',  'price' => 499.00, 'delivery_days' => 14, 'description' => 'Production-ready model',    'features' => ['Optimized model', 'Feature engineering', 'API endpoint', 'Documentation']],
                    ['type' => 'premium',  'name' => 'ML Pipeline',    'price' => 999.00, 'delivery_days' => 30, 'description' => 'End-to-end ML pipeline',    'features' => ['Full pipeline', 'Auto-retraining', 'Monitoring', 'Deployment', 'Training']],
                ],
            ],

            // Olivia Thompson — SEO & Content
            [
                'title' => 'Complete SEO Audit & Optimization',
                'description' => "Comprehensive SEO analysis with actionable recommendations. I audit your website's technical SEO, on-page factors, and backlink profile to create a clear path to page-one rankings.",
                'category' => 'seo',
                'images' => ['https://images.unsplash.com/photo-1432888498266-38ffec3eaf0a?w=800'],
                'packages' => [
                    ['type' => 'basic',    'name' => 'Quick Audit',    'price' => 69.00,  'delivery_days' => 2, 'description' => 'Basic SEO audit',            'features' => ['Technical audit', 'Top 10 issues', 'Action plan', 'PDF report']],
                    ['type' => 'standard', 'name' => 'Full Audit',     'price' => 179.00, 'delivery_days' => 5, 'description' => 'Comprehensive SEO audit',    'features' => ['Full technical audit', 'Competitor analysis', 'Keyword research', 'Content gaps']],
                    ['type' => 'premium',  'name' => 'Audit + Fix',    'price' => 399.00, 'delivery_days' => 10,'description' => 'Audit with implementation',  'features' => ['Full audit', 'On-page fixes', 'Schema markup', 'Speed optimization', 'Monthly report']],
                ],
                'discount' => ['package_type' => 'premium', 'percent' => 20, 'expires_days' => 5],
            ],
            [
                'title' => 'Blog Content Writing & Strategy',
                'description' => "SEO-optimized blog posts that rank and convert. I research your niche, find high-value keywords, and craft engaging articles that establish authority and drive organic traffic.",
                'category' => 'writing',
                'images' => ['https://images.unsplash.com/photo-1455390582262-044cdead277a?w=800'],
                'packages' => [
                    ['type' => 'basic',    'name' => '1 Article',      'price' => 49.00,  'delivery_days' => 3, 'description' => '1000-word SEO article',       'features' => ['1 article', '1000 words', 'Keyword optimization', '1 revision']],
                    ['type' => 'standard', 'name' => '4 Articles',     'price' => 179.00, 'delivery_days' => 10,'description' => 'Monthly blog package',        'features' => ['4 articles', '1500 words each', 'SEO optimized', 'Internal linking', 'Images']],
                    ['type' => 'premium',  'name' => 'Content Plan',   'price' => 399.00, 'delivery_days' => 14,'description' => 'Full content strategy',       'features' => ['8 articles', '2000 words each', 'Content calendar', 'Topic clusters', 'Analytics']],
                ],
            ],
            [
                'title' => 'Google Ads & PPC Campaign Management',
                'description' => "I set up and optimize Google Ads campaigns that deliver real ROI. From keyword research to ad copy to bid management — I handle everything to maximize your ad spend.",
                'category' => 'digital-marketing',
                'images' => ['https://images.unsplash.com/photo-1553877522-43269d4ea984?w=800'],
                'packages' => [
                    ['type' => 'basic',    'name' => 'Campaign Setup',  'price' => 129.00, 'delivery_days' => 3, 'description' => 'Basic campaign setup',       'features' => ['1 campaign', 'Keyword research', 'Ad copy', 'Tracking setup']],
                    ['type' => 'standard', 'name' => 'Full Management', 'price' => 299.00, 'delivery_days' => 7, 'description' => '30-day campaign management', 'features' => ['3 campaigns', 'A/B testing', 'Bid optimization', 'Weekly reports']],
                    ['type' => 'premium',  'name' => 'Growth Plan',     'price' => 599.00, 'delivery_days' => 30,'description' => 'Complete growth strategy',   'features' => ['Unlimited campaigns', 'Landing pages', 'Remarketing', 'Analytics dashboard']],
                ],
            ],
        ];

        foreach ($businesses as $bIdx => $business) {
            $businessGigs = array_slice($gigData, $bIdx * 3, 3);

            foreach ($businessGigs as $gIdx => $data) {
                $category = $categories->firstWhere('slug', $data['category']);

                $gig = Gig::updateOrCreate(
                    ['user_id' => $business->id, 'title' => $data['title']],
                    [
                        'description' => $data['description'],
                        'category_id' => $category?->id,
                        'images' => $data['images'],
                        'status' => 'active',
                        'monthly_posts_count' => 1,
                        'month_year' => $monthYear,
                    ]
                );

                foreach ($data['packages'] as $pkg) {
                    $package = GigPackage::updateOrCreate(
                        ['gig_id' => $gig->id, 'type' => $pkg['type']],
                        [
                            'name' => $pkg['name'],
                            'price' => $pkg['price'],
                            'delivery_days' => $pkg['delivery_days'],
                            'description' => $pkg['description'],
                            'features' => $pkg['features'],
                        ]
                    );

                    // Apply discount if specified
                    if (isset($data['discount']) && $data['discount']['package_type'] === $pkg['type']) {
                        $disc = $data['discount'];
                        $discountedPrice = round($pkg['price'] - ($pkg['price'] * $disc['percent'] / 100), 2);
                        GigDiscount::updateOrCreate(
                            ['gig_package_id' => $package->id],
                            [
                                'discount_percent' => $disc['percent'],
                                'original_price' => $pkg['price'],
                                'discounted_price' => $discountedPrice,
                                'expires_at' => now()->addDays($disc['expires_days']),
                                'is_active' => true,
                            ]
                        );
                    }
                }
            }
        }
    }
}
