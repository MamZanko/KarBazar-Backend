<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$users = App\Models\User::select('id','name','email','role')->get();
echo "Total Users: " . $users->count() . PHP_EOL;
echo str_repeat('-', 80) . PHP_EOL;
foreach ($users as $u) {
    echo sprintf("%-4s | %-10s | %-30s | %s", $u->id, $u->role, $u->email, $u->name) . PHP_EOL;
}

// Check tables
echo PHP_EOL . "--- Tables ---" . PHP_EOL;
$tables = ['users', 'businesses', 'gigs', 'messages', 'conversations', 'contacts', 'reviews', 'categories'];
foreach ($tables as $t) {
    try {
        $count = \Illuminate\Support\Facades\DB::table($t)->count();
        echo "$t: $count rows" . PHP_EOL;
    } catch (\Exception $e) {
        echo "$t: TABLE MISSING" . PHP_EOL;
    }
}
