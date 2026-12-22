<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        try {
            DB::connection('mongodb')
                ->getMongoDB()
                ->selectCollection('candidates')
                ->dropIndex('candidate_number_1');
        } catch (\Throwable) {
            // Index lama mungkin sudah tidak ada atau belum dibuat.
        }

        Schema::connection('mongodb')->table('candidates', function (Blueprint $collection) {
            $collection->unique(['election_id', 'candidate_number'], 'candidates_election_number_unique');
        });
    }

    public function down(): void
    {
        try {
            DB::connection('mongodb')
                ->getMongoDB()
                ->selectCollection('candidates')
                ->dropIndex('candidates_election_number_unique');
        } catch (\Throwable) {
            // Abaikan jika index tidak ada.
        }
    }
};
