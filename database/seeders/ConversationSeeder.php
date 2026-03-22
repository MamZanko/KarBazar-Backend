<?php

namespace Database\Seeders;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Seeder;

class ConversationSeeder extends Seeder
{
    public function run(): void
    {
        $clients = User::where('role', 'client')->take(5)->get();
        $businesses = User::where('role', 'business')->get();

        $greetings = [
            "Hi! I'm interested in your services. Can we discuss my project?",
            "Hello! I saw your gig and it looks exactly what I need.",
            "Hey there! I have a project that might be a good fit for your skills.",
        ];

        $responses = [
            "Thanks for reaching out! I'd love to hear more about your project. What are you looking for?",
            "Hi! Thanks for your interest. Could you share more details about what you need?",
            "Hello! I appreciate you contacting me. Let's discuss your requirements.",
        ];

        $followUps = [
            "I need a modern website for my business. Responsive design is a must.",
            "Looking for someone to help with branding — logo and color scheme mainly.",
            "I want to boost my website's SEO ranking. Currently on page 3 of Google.",
            "Need a promotional video edited for our product launch next month.",
            "Interested in getting data analysis done on our customer feedback data.",
        ];

        $businessReplies = [
            "That sounds great! I have experience with similar projects. Let me prepare a custom offer for you.",
            "Perfect, I can definitely help with that. Based on what you described, I'd recommend my standard package.",
            "I'd be happy to work on this! Let me review the details and get back to you with a timeline.",
        ];

        foreach ($clients as $cIdx => $client) {
            // Each client talks to 2 businesses
            $chatPartners = $businesses->shuffle()->take(2);

            foreach ($chatPartners as $bIdx => $business) {
                $conversation = Conversation::firstOrCreate(
                    [
                        'participant_1_id' => min($client->id, $business->id),
                        'participant_2_id' => max($client->id, $business->id),
                    ],
                    [
                        'last_message_at' => now()->subHours(rand(1, 72)),
                    ]
                );

                // Create message thread
                $baseTime = now()->subDays(rand(3, 14));

                Message::create([
                    'conversation_id' => $conversation->id,
                    'sender_id' => $client->id,
                    'body' => $greetings[$cIdx % count($greetings)],
                    'is_read' => true,
                    'read_at' => $baseTime->copy()->addMinutes(15),
                    'created_at' => $baseTime,
                ]);

                Message::create([
                    'conversation_id' => $conversation->id,
                    'sender_id' => $business->id,
                    'body' => $responses[$bIdx % count($responses)],
                    'is_read' => true,
                    'read_at' => $baseTime->copy()->addHours(1),
                    'created_at' => $baseTime->copy()->addMinutes(30),
                ]);

                Message::create([
                    'conversation_id' => $conversation->id,
                    'sender_id' => $client->id,
                    'body' => $followUps[($cIdx + $bIdx) % count($followUps)],
                    'is_read' => true,
                    'read_at' => $baseTime->copy()->addHours(3),
                    'created_at' => $baseTime->copy()->addHours(2),
                ]);

                Message::create([
                    'conversation_id' => $conversation->id,
                    'sender_id' => $business->id,
                    'body' => $businessReplies[$bIdx % count($businessReplies)],
                    'is_read' => $bIdx > 0, // Leave some unread
                    'read_at' => $bIdx > 0 ? $baseTime->copy()->addHours(5) : null,
                    'created_at' => $baseTime->copy()->addHours(4),
                ]);

                $conversation->update(['last_message_at' => $baseTime->copy()->addHours(4)]);
            }
        }
    }
}
