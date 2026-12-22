<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\Election;
use App\Models\ElectionPeriod;
use App\Models\Region;
use App\Models\Vote;
use App\Models\Voter;
use App\Models\VoterBallot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $totalDpt = Voter::count();
        $totalVoted = Voter::where('has_voted', true)->count();

        $voters = Voter::orderBy('created_at', 'desc')->get();

        $regionMap = Region::all()->keyBy(fn (Region $r) => (string) $r->_id)->all();
        $periods = ElectionPeriod::orderBy('year', 'desc')->orderBy('created_at', 'desc')->get();
        $periodMap = $periods->keyBy(fn (ElectionPeriod $p) => (string) $p->_id)->all();
        $elections = Election::orderBy('created_at', 'desc')->get();
        $electionMap = $elections->keyBy(fn (Election $e) => (string) $e->_id)->all();

        $candidateQuery = Candidate::orderBy('candidate_number');
        if ($electionId = $request->query('election_id')) {
            $candidateQuery->where('election_id', $electionId);
        } else {
            $filteredElectionIds = null;
            if ($periodId = $request->query('period_id')) {
                $filteredElectionIds = $elections
                    ->filter(fn (Election $e) => (string) $e->period_id === (string) $periodId)
                    ->map(fn (Election $e) => (string) $e->_id)
                    ->values()
                    ->all();
            }
            if ($positionType = $request->query('position_type')) {
                $byPosition = $elections
                    ->filter(fn (Election $e) => (string) $e->position_type === (string) $positionType)
                    ->map(fn (Election $e) => (string) $e->_id)
                    ->values()
                    ->all();
                $filteredElectionIds = $filteredElectionIds !== null
                    ? array_values(array_intersect($filteredElectionIds, $byPosition))
                    : $byPosition;
            }
            if ($filteredElectionIds !== null) {
                $candidateQuery->whereIn('election_id', $filteredElectionIds);
            }
        }
        $candidates = $candidateQuery->get();

        $activePeriod = ElectionPeriod::activePeriod();

        return response()->json([
            'stats' => [
                'total_dpt' => $totalDpt,
                'total_voted' => $totalVoted,
                'total_unvoted' => max(0, $totalDpt - $totalVoted),
                'total_candidates' => $candidates->count(),
            ],
            'active_period' => $activePeriod?->toApi(),
            'periods' => $periods->map(fn (ElectionPeriod $p) => $p->toApi())->all(),
            'elections' => $elections->map(function (Election $e) use ($regionMap, $periodMap) {
                $data = $e->toApi($regionMap);
                $period = $periodMap[(string) $e->period_id] ?? null;
                $data['period_name'] = $period?->name;
                $data['period_year'] = $period?->year;

                return $data;
            })->all(),
            'voters' => $voters->map(fn (Voter $voter) => $voter->toApi($regionMap))->all(),
            'candidates' => $candidates
                ->map(function (Candidate $candidate) use ($electionMap, $regionMap, $periodMap) {
                    $election = $candidate->election_id ? ($electionMap[(string) $candidate->election_id] ?? null) : null;
                    $electionInfo = null;
                    if ($election) {
                        $region = $regionMap[(string) $election->region_id] ?? null;
                        $period = $periodMap[(string) $election->period_id] ?? null;
                        $electionInfo = [
                            'id' => (string) $election->_id,
                            'name' => $election->name,
                            'position_type' => $election->position_type,
                            'position_label' => Election::positionLabel((string) $election->position_type),
                            'region_name' => $region?->name,
                            'dapil_name' => $election->dapil_name,
                            'period_id' => (string) $election->period_id,
                            'period_name' => $period?->name,
                            'period_year' => $period?->year,
                        ];
                    }

                    return $candidate->toApi(
                        Vote::where('candidate_id', (string) $candidate->_id)->count(),
                        $electionInfo
                    );
                })
                ->all(),
        ]);
    }

    /**
     * Hapus semua suara dan kembalikan status seluruh DPT ke belum memilih.
     */
    public function resetElection(): JsonResponse
    {
        Vote::truncate();
        VoterBallot::truncate();
        Voter::query()->update(['has_voted' => false]);

        return response()->json(['message' => 'Data hasil pemilihan berhasil direset total.']);
    }
}
