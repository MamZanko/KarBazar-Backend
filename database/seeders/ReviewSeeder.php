<?php

namespace Database\Seeders;

use App\Models\Review;
use App\Models\Gig;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $clients = User::where('role', 'client')->get();
        $gigs = Gig::all();

        $comments = [
            5 => [
                'Outstanding work! Delivered ahead of schedule with pixel-perfect implementation. Highly recommend!',
                'Absolutely incredible quality. This exceeded all my expectations. Will definitely order again!',
                'Professional, responsive, and talented. The end result was exactly what I envisioned.',
                'Best freelancer I have ever worked with. Exceptional attention to detail and communication.',
            ],
            4 => [
                'Great work overall. Minor revisions needed but the final product was excellent.',
                'Very professional and delivered on time. Good communication throughout the project.',
                'Solid quality work. Would recommend for anyone looking for reliable service.',
            ],
            3 => [
                'Decent work but took longer than expected. Communication could have been better.',
                'Average experience. The deliverable met basic requirements but nothing exceptional.',
            ],
            2 => [
                'Below expectations. Several revision rounds needed and still not fully satisfied.',
            ],
            1 => [
                'Very disappointed with the quality. Did not match the description at all.',
            ],
        ];

        $usedPairs = [];

        foreach ($gigs as $gig) {
            $reviewCount = rand(2, 5);
            $shuffledClients = $clients->shuffle();

            foreach ($shuffledClients->take($reviewCount) as $client) {
                // Skip if business reviewing own gig
                if ($client->id === $gig->user_id) continue;

                // Enforce unique constraint
                $pairKey = $gig->id . '-' . $client->id;
                if (in_array($pairKey, $usedPairs)) continue;
                $usedPairs[] = $pairKey;

                // Check if verified buyer
                $isVerified = Order::where('gig_id', $gig->id)
                    ->where('client_id', $client->id)
                    ->where('status', 'completed')
                    ->exists();

                $rating = $this->weightedRating();
                $commentPool = $comments[$rating] ?? $comments[3];

                Review::create([
                    'gig_id' => $gig->id,
                    'reviewer_id' => $client->id,
                    'rating' => $rating,
                    'comment' => $commentPool[array_rand($commentPool)],
                    'is_verified_buyer' => $isVerified,
                    'is_edited' => rand(0, 10) > 8,
                    'edited_at' => rand(0, 10) > 8 ? now()->subDays(rand(1, 10)) : null,
                    'is_reported' => rand(0, 20) > 18,
                    'created_at' => now()->subDays(rand(1, 120)),
                ]);
            }
        }
    }

    private function weightedRating(): int
    {
        $rand = rand(1, 100);
        if ($rand <= 40) return 5;
        if ($rand <= 70) return 4;
        if ($rand <= 85) return 3;
        if ($rand <= 95) return 2;
        return 1;
    }
}
