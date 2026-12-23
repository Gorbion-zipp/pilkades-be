<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\DocumentSetting;
use App\Models\Election;
use App\Models\ElectionRound;
use App\Models\Region;
use App\Models\Voter;
use App\Models\VoterBallot;
use App\Services\ElectionResultService;
use App\Services\SpreadsheetService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __construct(
        private readonly SpreadsheetService $spreadsheet,
        private readonly ElectionResultService $resultService
    ) {}

    public function exportElection(Request $request, string $electionId): StreamedResponse|JsonResponse
    {
        $election = Election::find($electionId);
        if (! $election) {
            return response()->json(['message' => 'Data pemilihan tidak ditemukan.'], 404);
        }

        $roundId = $request->query('round_id');
        $round = $roundId
            ? ElectionRound::where('election_id', (string) $election->_id)->where('_id', $roundId)->first()
            : ElectionRound::where('election_id', (string) $election->_id)->orderBy('round_number', 'desc')->first();

        if (! $round) {
            return response()->json(['message' => 'Data putaran pemilihan tidak ditemukan.'], 404);
        }

        $evaluation = $this->resultService->evaluateRound($election, $round);
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $slug = preg_replace('/[^a-z0-9]+/i', '-', strtolower((string) $election->name));
        $fileName = "hasil-{$slug}-putaran-{$round->round_number}.{$format}";

        if ($election->election_mode === Election::MODE_MULTI_SEAT) {
            $headers = ['No Urut', 'Nama Caleg', 'Partai Pengusung', 'Perolehan Suara', 'Persentase (%)', 'Kursi Partai', 'Status Terpilih'];
            $partySeats = [];
            foreach ($evaluation['party_results'] ?? [] as $p) {
                $partySeats[$p['party_name']] = $p['seats_won'];
            }

            $rows = array_map(function (array $c) use ($partySeats) {
                $party = $c['party_name'] ?? 'Independen';

                return [
                    (string) $c['candidate_number'],
                    (string) $c['name'],
                    (string) $party,
                    (int) $c['votes'],
                    (string) $c['percentage'],
                    (int) ($partySeats[$party] ?? 0),
                    ! empty($c['is_elected']) ? 'Terpilih' : 'Tidak Terpilih',
                ];
            }, $evaluation['candidates'] ?? []);
        } else {
            $threshold = (float) ($evaluation['threshold_percent'] ?? 50);
            $headers = ['No Urut', 'Nama Calon', 'Nama Wakil', 'Perolehan Suara', 'Persentase (%)', 'Ambang Batas (%)', 'Status'];

            $rows = array_map(function (array $c) use ($threshold) {
                $status = ! empty($c['is_winner'])
                    ? 'Pemenang'
                    : (! empty($c['meets_threshold']) ? 'Memenuhi Ambang Batas' : 'Belum Memenuhi');

                return [
                    (string) $c['candidate_number'],
                    (string) $c['name'],
                    (string) ($c['vice_name'] ?? '-'),
                    (int) $c['votes'],
                    (string) $c['percentage'],
                    (string) $threshold,
                    $status,
                ];
            }, $evaluation['candidates'] ?? []);
        }

        if ($format === 'csv') {
            return $this->spreadsheet->downloadCsv($fileName, $headers, $rows);
        }

        return $this->spreadsheet->downloadXlsx($fileName, $headers, $rows, [0]);
    }

    public function exportVoters(Request $request): StreamedResponse
    {
        $query = Voter::orderBy('name');
        if ($kabId = $request->query('kabupaten_id')) {
            $query->where('kabupaten_id', $kabId);
        }

        $voters = $query->get();
        $regionMap = Region::all()->keyBy(fn (Region $r) => (string) $r->_id)->all();

        $electionId = $request->query('election_id');
        $votedVoterIds = [];
        if ($electionId) {
            $votedVoterIds = VoterBallot::where('election_id', $electionId)
                ->pluck('voter_id')
                ->map(fn ($id) => (string) $id)
                ->all();
        }

        $electionMap = Election::all()->keyBy(fn (Election $e) => (string) $e->_id)->all();
        $candidateMap = Candidate::all()->keyBy(fn (Candidate $c) => (string) $c->_id)->all();
        $ballotsByVoter = [];
        foreach (VoterBallot::orderBy('voted_at', 'desc')->get() as $ballot) {
            if ($electionId && (string) $ballot->election_id !== (string) $electionId) {
                continue;
            }
            $el = $electionMap[(string) $ballot->election_id] ?? null;
            $cand = $ballot->candidate_id ? ($candidateMap[(string) $ballot->candidate_id] ?? null) : null;
            $label = ($el?->name ?? 'Pemilihan').': ';
            $label .= $cand
                ? ('No. '.$cand->candidate_number.' '.$cand->name.($cand->vice_name ? ' & '.$cand->vice_name : ''))
                : 'Tercatat memilih';
            $ballotsByVoter[(string) $ballot->voter_id][] = $label;
        }

        $headers = ['NIK', 'Nama', 'Tanggal Lahir', 'Kabupaten', 'Kecamatan', 'Kelurahan/Desa', 'Banjar', 'Status Memilih', 'Pilihan / Riwayat Memilih'];
        $rows = $voters->map(function (Voter $v) use ($regionMap, $electionId, $votedVoterIds, $ballotsByVoter) {
            $api = $v->toApi($regionMap);
            $hasVoted = $electionId
                ? in_array((string) $v->_id, $votedVoterIds, true)
                : (bool) $v->has_voted;
            $choices = $ballotsByVoter[(string) $v->_id] ?? [];

            return [
                (string) $api['nik'],
                (string) $api['name'],
                (string) ($api['birth_date'] ?? ''),
                (string) ($api['kabupaten_name'] ?? ''),
                (string) ($api['kecamatan_name'] ?? ''),
                (string) ($api['kelurahan_name'] ?? ''),
                (string) ($api['banjar_name'] ?? ''),
                $hasVoted ? 'Sudah Memilih' : 'Belum Memilih',
                implode(' | ', $choices),
            ];
        })->all();

        $format = strtolower((string) $request->query('format', 'xlsx'));
        $date = now()->format('Y-m-d');
        $fileName = "laporan-dpt-{$date}.{$format}";

        if ($format === 'csv') {
            return $this->spreadsheet->downloadCsv($fileName, $headers, $rows);
        }

        return $this->spreadsheet->downloadXlsx($fileName, $headers, $rows, [0, 2]);
    }

    public function exportElectionPdf(Request $request, string $electionId): Response|JsonResponse
    {
        $election = Election::find($electionId);
        if (! $election) {
            return response()->json(['message' => 'Data pemilihan tidak ditemukan.'], 404);
        }

        $roundId = $request->query('round_id');
        $round = $roundId
            ? ElectionRound::where('election_id', (string) $election->_id)->where('_id', $roundId)->first()
            : ElectionRound::where('election_id', (string) $election->_id)->orderBy('round_number', 'desc')->first();

        if (! $round) {
            return response()->json(['message' => 'Data putaran pemilihan tidak ditemukan.'], 404);
        }

        $evaluation = $this->resultService->evaluateRound($election, $round);
        $region = $election->region_id ? Region::find((string) $election->region_id) : null;
        $regionLabel = $election->dapil_name ?: ($region?->name ?? 'Wilayah Bali');

        $setting = DocumentSetting::current();

        $regionMap = Region::all()->keyBy(fn (Region $r) => (string) $r->_id)->all();
        $candidateMap = Candidate::where('election_id', (string) $election->_id)
            ->get()
            ->keyBy(fn (Candidate $c) => (string) $c->_id)
            ->all();
        $rawBallots = VoterBallot::where('election_round_id', (string) $round->_id)
            ->orderBy('voted_at', 'asc')
            ->get();
        $voterIds = $rawBallots->pluck('voter_id')->filter()->map(fn ($id) => (string) $id)->unique()->values()->all();
        $voterMap = $voterIds !== []
            ? Voter::whereIn('_id', $voterIds)->get()->keyBy(fn (Voter $v) => (string) $v->_id)->all()
            : [];

        $voterRecords = $rawBallots->map(function (VoterBallot $b) use ($voterMap, $candidateMap, $regionMap) {
            $voter = $voterMap[(string) $b->voter_id] ?? null;
            $cand = $b->candidate_id ? ($candidateMap[(string) $b->candidate_id] ?? null) : null;
            $banjar = $voter && $voter->banjar_id ? ($regionMap[(string) $voter->banjar_id]->name ?? null) : null;
            $kel = $voter && $voter->kelurahan_id ? ($regionMap[(string) $voter->kelurahan_id]->name ?? null) : null;
            $votedTime = '-';
            if ($b->voted_at) {
                try {
                    $votedTime = \Illuminate\Support\Carbon::parse($b->voted_at)->setTimezone('Asia/Makassar')->format('d/m/Y H:i');
                } catch (\Throwable) {
                    $votedTime = (string) $b->voted_at;
                }
            }

            return [
                'nik' => $voter?->nik ?? '-',
                'name' => $voter?->name ?? 'Pemilih',
                'domisili' => implode(', ', array_filter([$banjar, $kel])) ?: '-',
                'voted_at' => $votedTime,
                'choice' => $cand
                    ? 'No. '.$cand->candidate_number.' - '.$cand->name.($cand->vice_name ? ' & '.$cand->vice_name : '')
                    : 'Tercatat memilih',
            ];
        })->values()->all();

        $kop = [
            'title' => trim((string) $request->query('kop_title', $setting->kop_title ?? 'PANITIA PEMILIHAN DIGITAL WILAYAH BALI')),
            'subtitle' => trim((string) $request->query('kop_subtitle', $setting->kop_subtitle ?? strtoupper($regionLabel))),
            'address' => trim((string) $request->query('kop_address', $setting->kop_address ?? 'Sekretariat Panitia Pemilihan Digital • Provinsi Bali')),
            'signer_name' => trim((string) $request->query('signer_name', $setting->signer_name ?? 'Ketua Panitia Pemilihan')),
            'signer_role' => trim((string) $request->query('signer_role', $setting->signer_role ?? 'Ketua Panitia Pemilihan')),
            'sign_location' => trim((string) $request->query('sign_location', $setting->sign_location ?? 'Bali')),
            'stamp_text' => trim((string) $request->query('stamp_text', $setting->stamp_text ?? 'PANITIA PILKADES')),
            'kop_image' => $this->imageToDataUri($setting->kop_image_path),
            'template_image' => $this->imageToDataUri($setting->template_image_path),
            'stamp_image' => $this->imageToDataUri($setting->stamp_image_path),
            'signature_image' => $this->imageToDataUri($setting->signature_image_path),
        ];

        $slug = preg_replace('/[^a-z0-9]+/i', '-', strtolower((string) $election->name));
        $fileName = "berita-acara-{$slug}-putaran-{$round->round_number}.pdf";

        $pdf = Pdf::loadView('exports.election-result-pdf', [
            'election' => $election,
            'round' => $round,
            'evaluation' => $evaluation,
            'positionLabel' => Election::positionLabel((string) $election->position_type),
            'regionLabel' => $regionLabel,
            'voterRecords' => $voterRecords,
            'kop' => $kop,
            'docNumber' => sprintf('BA/%s/P%d/%s', now()->format('Y'), $round->round_number, strtoupper(substr((string) $election->_id, -4))),
            'printedAt' => now()->translatedFormat('d F Y'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download($fileName);
    }

    private function imageToDataUri(?string $relativePath): ?string
    {
        if (! $relativePath) {
            return null;
        }

        $fullPath = public_path(ltrim($relativePath, '/'));
        if (! is_file($fullPath)) {
            return null;
        }

        $mime = mime_content_type($fullPath) ?: 'image/png';
        $data = base64_encode((string) file_get_contents($fullPath));

        return "data:{$mime};base64,{$data}";
    }
}
