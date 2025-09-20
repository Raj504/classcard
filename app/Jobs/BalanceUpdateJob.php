<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class BalanceUpdateJob implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public int $userId;
    public string $action; // created/updated/deleted
    public float $amount;

    /**
     * Create a new job instance.
     */
    public function __construct(int $userId, string $action, float $amount)
  {
        $this->userId = $userId;
        $this->action = $action;
        $this->amount = $amount;

        $this->onQueue('balance-user-' . ($userId % 10)); 
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Update balance in correct sequence
        \DB::transaction(function () {
            $user = \App\Models\User::lockForUpdate()->find($this->userId);

            if (! $user) {
                return;
            }

            if ($this->action === 'created') {
                $user->balance += $this->amount;
            } elseif ($this->action === 'updated') {
                $user->balance = $this->amount;
            } elseif ($this->action === 'deleted') {
                $user->balance -= $this->amount;
            }

            $user->save();
        });
    }
}
