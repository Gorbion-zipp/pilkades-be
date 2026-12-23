<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\Election;
use App\Models\ElectionPeriod;
use App\Models\ElectionRound;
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

        $allCandidatesMap = Candidate::all()->keyBy(fn (Candidate $c) => (string) $c->_id)->all();
        $roundMap = ElectionRound::all()->keyBy(fn (ElectionRound $r) => (string) $r->_id)->all();
        $ballotsByVoter = [];
        foreach (VoterBallot::orderBy('voted_at', 'desc')->get() as $ballot) {
            $el = $electionMap[(string) $ballot->election_id] ?? null;
            $rnd = $roundMap[(string) $ballot->election_round_id] ?? null;
            $cand = $ballot->candidate_id ? ($allCandidatesMap[(string) $ballot->candidate_id] ?? null) : null;
            $ballotsByVoter[(string) $ballot->voter_id][] = [
                'election_name' => $el?->name ?? 'Pemilihan',
                'position_label' => $el ? Election::positionLabel((string) $el->position_type) : '-',
                'round_number' => $rnd ? (int) $rnd->round_number : 1,
                'candidate_number' => $cand?->candidate_number,
                'candidate_name' => $cand
                    ? ($cand->name.($cand->vice_name ? ' & '.$cand->vice_name : ''))
                    : null,
                'voted_at' => $ballot->voted_at,
            ];
        }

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
            'voters' => $voters->map(function (Voter $voter) use ($regionMap, $ballotsByVoter) {
                $data = $voter->toApi($regionMap);
                $data['ballots'] = $ballotsByVoter[(string) $voter->_id] ?? [];

                return $data;
            })->all(),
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
