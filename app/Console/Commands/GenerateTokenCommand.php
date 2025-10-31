<?php

namespace App\Console\Commands;

use App\Models\AccessToken;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class GenerateTokenCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'generate:token {user_id} {expires=never}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate an access token for a user';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $userId = $this->argument('user_id');
        $expires = $this->argument('expires');

        // Find the user
        $user = User::find($userId);
        if (!$user) {
            $this->error("User with ID {$userId} not found.");
            return 1;
        }

        // Generate secure token
        $token = Str::random(64);

        // Handle expiration
        $expireDate = null;
        if ($expires !== 'never') {
            try {
                $expireDate = \Carbon\Carbon::parse($expires);
            } catch (\Exception $e) {
                $this->error("Invalid expiration date format. Use 'never' or a valid datetime string.");
                return 1;
            }
        }

        // Create access token
        $accessToken = AccessToken::create([
            'user_id' => $userId,
            'token' => $token,
            'expire' => $expireDate,
        ]);

        // Display results
        $this->info("Access token generated successfully!");
        $this->info("User ID: {$userId}");
        $this->info("User Email: {$user->email}");
        $this->info("Token: {$token}");
        $this->info("Expires: " . ($expireDate ? $expireDate->toDateTimeString() : 'Never'));
        $this->info("Use this token in Authorization header: Bearer {$token}");

        return 0;
    }
}
