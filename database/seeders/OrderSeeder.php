<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Gig;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $clients = User::where('role', 'client')->get();
        $gigs = Gig::with('packages', 'user')->get();

        $statuses = ['placed', 'in_progress', 'delivered', 'completed', 'cancelled'];
        $orderData = [];

        foreach ($gigs->take(10) as $gIdx => $gig) {
            $client = $clients[$gIdx % $clients->count()];
            $package = $gig->packages->random();
            $status = $statuses[$gIdx % count($statuses)];

            $price = $package->final_price;
            $dueDate = now()->addDays($package->delivery_days);

            $deliveryMessage = null;
            $deliveryFiles = null;
            if (in_array($status, ['delivered', 'completed'])) {
                $deliveryMessage = 'Here is your completed work! Please review the deliverables and let me know if you need any revisions.';
                $deliveryFiles = ['delivery_v1.zip'];
            }

            Order::create([
                'gig_id' => $gig->id,
                'client_id' => $client->id,
                'business_id' => $gig->user_id,
                'package_id' => $package->id,
                'status' => $status,
                'price' => $price,
                'due_date' => $dueDate,
                'delivery_message' => $deliveryMessage,
                'delivery_files' => $deliveryFiles,
                'created_at' => now()->subDays(rand(1, 60)),
            ]);
        }

        // Extra completed orders for review eligibility
        foreach ($gigs->take(5) as $gig) {
            $client = $clients->random();
            $package = $gig->packages->first();

            // Skip if this client already has an order for this gig
            if (Order::where('gig_id', $gig->id)->where('client_id', $client->id)->exists()) {
                continue;
            }

            Order::create([
                'gig_id' => $gig->id,
                'client_id' => $client->id,
                'business_id' => $gig->user_id,
                'package_id' => $package->id,
                'status' => 'completed',
                'price' => $package->final_price,
                'due_date' => now()->subDays(5),
                'delivery_message' => 'Project completed successfully!',
                'delivery_files' => ['final_deliverable.zip'],
                'created_at' => now()->subDays(rand(30, 90)),
            ]);
        }
    }
}
